<?php
/**
 * Orbance-Übersicht: Setup-Guide, Verbindung, Orbance-Links, URLs und Shortcodes.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
$plugin_instance   = orbance();
$connect_start_url = wp_nonce_url(
    admin_url('admin-post.php?action=orbance_connect_start'),
    'orbance_connect_start'
);
$disconnect_url = wp_nonce_url(
    admin_url('admin-post.php?action=orbance_disconnect'),
    'orbance_disconnect'
);

$api_base = rtrim($plugin_instance->get_api_base(), '/');
$org_id   = trim((string) $plugin_instance->get_setting('organization_id', ''));

$signup_url = $api_base . '/auth/sign-up?' . http_build_query(
    array(
        'redirect' => '/onboarding/organization',
        'from'     => 'wordpress',
    )
);
$help_public_url = 'https://orbance.com/help';
$orbance_home_url = 'https://orbance.com';

$org_base = ($connected && $org_id !== '')
    ? $api_base . '/organization/' . rawurlencode($org_id)
    : '';

$render_tiles = static function ($items, $ui) {
    echo '<div class="' . esc_attr($ui->cls('tiles')) . '">';
    foreach ($items as $item) {
        $external = !empty($item['external']);
        echo '<a class="' . esc_attr($ui->cls('tile')) . '" href="' . esc_url($item['url']) . '"';
        if ($external) {
            echo ' target="_blank" rel="noopener noreferrer"';
        }
        echo '>';
        echo '<span class="' . esc_attr($ui->cls('tile__icon')) . '" aria-hidden="true">';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded SVG from Orbance_Settings::admin_icon().
        echo Orbance_Settings::admin_icon($item['icon']);
        echo '</span>';
        if ($external) {
            echo '<span class="' . esc_attr($ui->cls('tile__external')) . '" aria-hidden="true" title="' . esc_attr__('Opens in a new tab', 'orbance') . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded SVG.
            echo Orbance_Settings::admin_icon('external');
            echo '</span>';
        }
        echo '<span class="' . esc_attr($ui->cls('tile__title')) . '">' . esc_html($item['title']) . '</span>';
        echo '<span class="' . esc_attr($ui->cls('tile__text')) . '">' . esc_html($item['text']) . '</span>';
        echo '</a>';
    }
    echo '</div>';
};
?>

<?php if (!$connected) : ?>
<div class="<?php echo esc_attr($ui->cls('card')); ?>">
    <?php $ui->heading(__('Setup guide', 'orbance'), __('Connect the plugin to Orbance. You can create a free account there if needed – events and bookings then run on your WordPress site.', 'orbance')); ?>
    <p>
        <a class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" href="<?php echo esc_url($connect_start_url); ?>">
            <?php esc_html_e('Connect with Orbance', 'orbance'); ?>
        </a>
    </p>
    <ol class="<?php echo esc_attr($ui->cls('setup-list')); ?>">
        <li>
            <strong><?php esc_html_e('Sign in or create an account', 'orbance'); ?></strong>
            <span class="<?php echo esc_attr($ui->cls('card__text')); ?>"> — <?php esc_html_e('if needed, directly in the Orbance window', 'orbance'); ?></span>
        </li>
        <li>
            <strong><?php esc_html_e('Organization', 'orbance'); ?></strong>
            <span class="<?php echo esc_attr($ui->cls('card__text')); ?>"> — <?php esc_html_e('set up once, then connect the plugin', 'orbance'); ?></span>
        </li>
        <li>
            <strong><?php esc_html_e('Event and menu', 'orbance'); ?></strong>
            <span class="<?php echo esc_attr($ui->cls('card__text')); ?>"> — <?php esc_html_e('Create an event, link /events; if you see a 404, save Permalinks', 'orbance'); ?></span>
        </li>
    </ol>
    <p class="<?php echo esc_attr($ui->cls('card__text')); ?>">
        <?php esc_html_e('Recommendation: enable two-factor authentication (2FA) for WordPress administrators.', 'orbance'); ?>
    </p>
</div>

<div class="<?php echo esc_attr($ui->cls('card', 'intro')); ?>">
    <?php $ui->heading(__('Open Orbance', 'orbance')); ?>
</div>
<?php
$render_tiles(
    array(
        array(
            'icon'     => 'user',
            'url'      => $signup_url,
            'title'    => __('Create account', 'orbance'),
            'text'     => __('Register for free and create an organization', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'globe',
            'url'      => $orbance_home_url,
            'title'    => __('More about Orbance', 'orbance'),
            'text'     => __('Website, features and pricing', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'help',
            'url'      => $help_public_url,
            'title'    => __('Help', 'orbance'),
            'text'     => __('Documentation and guides', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'settings',
            'url'      => $settings_url,
            'title'    => __('Plugin settings', 'orbance'),
            'text'     => __('Colors, booking form, date format', 'orbance'),
            'external' => false,
        ),
        array(
            'icon'     => 'privacy',
            'url'      => $privacy_url,
            'title'    => __('Privacy', 'orbance'),
            'text'     => __('Text snippet for your privacy policy', 'orbance'),
            'external' => false,
        ),
    ),
    $ui
);
?>
<?php else : ?>
<div class="<?php echo esc_attr($ui->cls('card')); ?>">
    <?php $ui->heading(__('Connection', 'orbance')); ?>

    <div class="<?php echo esc_attr($ui->cls('stack')); ?>">
        <div class="<?php echo esc_attr($ui->cls('row')); ?>">
            <?php
            $ui->badge(
                'ok',
                sprintf(
                    /* translators: %s: Provider-Name */
                    __('Connected to %s.', 'orbance'),
                    $settings['provider_name'] !== '' ? $settings['provider_name'] : $settings['provider_short_name']
                )
            );
            if ($plugin_instance->is_dev_mode_active()) {
                $ui->badge('warn', __('Development mode active', 'orbance'));
            }
            ?>
        </div>

        <?php
        $shop_url    = $plugin_instance->get_shop_base_url();
        $stored_shop = $plugin_instance->get_connected_shop_base_url();
        ?>
        <div class="<?php echo esc_attr($ui->cls('notice', 'info shop')); ?>">
            <div class="<?php echo esc_attr($ui->cls('notice__body')); ?>">
                <?php if ($shop_url !== '') : ?>
                    <p class="<?php echo esc_attr($ui->cls('notice__title')); ?>"><?php esc_html_e('Shop', 'orbance'); ?></p>
                    <p class="<?php echo esc_attr($ui->cls('notice__text')); ?>">
                        <a href="<?php echo esc_url($shop_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($shop_url); ?></a>
                    </p>
                    <?php if ($stored_shop !== '' && $stored_shop !== $shop_url) : ?>
                        <p class="<?php echo esc_attr($ui->cls('card__text')); ?>">
                            <?php
                            esc_html_e('Your own shop address:', 'orbance');
                            echo ' ';
                            echo esc_html($stored_shop);
                            ?>
                        </p>
                    <?php endif; ?>
                <?php else : ?>
                    <p class="<?php echo esc_attr($ui->cls('notice__title')); ?>"><?php esc_html_e('Shop', 'orbance'); ?></p>
                <?php endif; ?>
            </div>
            <div class="<?php echo esc_attr($ui->cls('notice__actions')); ?>">
                <a class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" href="<?php echo esc_url($disconnect_url); ?>"><?php esc_html_e('Disconnect', 'orbance'); ?></a>
                <?php if ($plugin_instance->is_dev_mode_active() && !$show_dev_panel) : ?>
                    <a class="<?php echo esc_attr($ui->cls('btn', 'secondary')); ?>" href="<?php echo esc_url($leave_dev_mode_url); ?>">
                        <?php esc_html_e('Leave development mode', 'orbance'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <h3 class="<?php echo esc_attr($ui->cls('card__section')); ?>"><?php esc_html_e('Next steps', 'orbance'); ?></h3>
            <div class="<?php echo esc_attr($ui->cls('steps')); ?>">
                <?php if ($org_base !== '') : ?>
                    <a class="<?php echo esc_attr($ui->cls('step')); ?>" href="<?php echo esc_url($org_base . '/events/new'); ?>" target="_blank" rel="noopener noreferrer">
                    <span class="<?php echo esc_attr($ui->cls('tile__external')); ?>" aria-hidden="true" title="<?php esc_attr_e('Opens in a new tab', 'orbance'); ?>">
                        <?php echo Orbance_Settings::admin_icon('external'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded SVG. ?>
                    </span>
                <?php else : ?>
                    <div class="<?php echo esc_attr($ui->cls('step')); ?>">
                <?php endif; ?>
                    <span class="<?php echo esc_attr($ui->cls('step__num')); ?>">1</span>
                    <span class="<?php echo esc_attr($ui->cls('step__title')); ?>"><?php esc_html_e('Create event', 'orbance'); ?></span>
                    <span class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('Create and publish it in Orbance.', 'orbance'); ?></span>
                <?php echo $org_base !== '' ? '</a>' : '</div>'; ?>

                <a class="<?php echo esc_attr($ui->cls('step')); ?>" href="<?php echo esc_url(admin_url('nav-menus.php')); ?>">
                    <span class="<?php echo esc_attr($ui->cls('step__num')); ?>">2</span>
                    <span class="<?php echo esc_attr($ui->cls('step__title')); ?>"><?php esc_html_e('Add to menu', 'orbance'); ?></span>
                    <span class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('Link /events in your WordPress menu.', 'orbance'); ?></span>
                </a>

                <a class="<?php echo esc_attr($ui->cls('step')); ?>" href="#orbance-shortcode">
                    <span class="<?php echo esc_attr($ui->cls('step__num')); ?>">3</span>
                    <span class="<?php echo esc_attr($ui->cls('step__title')); ?>"><?php esc_html_e('Shortcode', 'orbance'); ?></span>
                    <span class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('Put the booking form on any page.', 'orbance'); ?></span>
                </a>
            </div>
            <p class="<?php echo esc_attr($ui->cls('card__text')); ?>">
                <?php esc_html_e('On event pages you can jump to Orbance from the WordPress admin bar. Tip: turn on two-factor login for admins.', 'orbance'); ?>
            </p>
        </div>
    </div>
</div>

<?php if ($org_base !== '') : ?>
<div class="<?php echo esc_attr($ui->cls('card', 'intro')); ?>">
    <?php $ui->heading(__('Open Orbance', 'orbance')); ?>
</div>
<?php
$render_tiles(
    array(
        array(
            'icon'     => 'dashboard',
            'url'      => $org_base . '/dashboard',
            'title'    => __('Dashboard', 'orbance'),
            'text'     => __('Overview of your organization', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'list',
            'url'      => $org_base . '/setup',
            'title'    => __('Setup guide', 'orbance'),
            'text'     => __('Continue setup in Orbance', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'plus',
            'url'      => $org_base . '/events/new',
            'title'    => __('Create event', 'orbance'),
            'text'     => __('Create a new event', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'calendar',
            'url'      => $org_base . '/events',
            'title'    => __('All events', 'orbance'),
            'text'     => __('Event list in Orbance', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'help',
            'url'      => $org_base . '/help',
            'title'    => __('Help', 'orbance'),
            'text'     => __('Help articles for your organization', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'support',
            'url'      => $org_base . '/help/tickets',
            'title'    => __('Support', 'orbance'),
            'text'     => __('Support tickets', 'orbance'),
            'external' => true,
        ),
        array(
            'icon'     => 'settings',
            'url'      => $settings_url,
            'title'    => __('Plugin settings', 'orbance'),
            'text'     => __('Colors, booking form, date format', 'orbance'),
            'external' => false,
        ),
        array(
            'icon'     => 'privacy',
            'url'      => $privacy_url,
            'title'    => __('Privacy', 'orbance'),
            'text'     => __('Text snippet for your privacy policy', 'orbance'),
            'external' => false,
        ),
    ),
    $ui
);
?>
<?php endif; ?>

    <?php
    $example_event_slug  = is_array($example_event) && ! empty($example_event['slug'])
        ? $example_event['slug']
        : 'sommerfest-2026';
    $example_event_title = is_array($example_event) && ! empty($example_event['title'])
        ? $example_event['title']
        : '';
    $example_is_live     = is_array($example_event) && ! empty($example_event['slug']);
    $url_events          = home_url('/events');
    $url_event_detail    = home_url('/event/' . $example_event_slug);
    $url_event_booking   = home_url('/event/' . $example_event_slug . '/booking');
    ?>
    <div class="<?php echo esc_attr($ui->cls('card')); ?>">
        <?php $ui->heading(__('Pages and URLs', 'orbance'), __('After connecting, your events appear on your own website – in your design.', 'orbance')); ?>
        <div class="<?php echo esc_attr($ui->cls('stack')); ?>">
            <?php
            if ($example_is_live) {
                $ui->notice(
                    'success',
                    $example_event_title . ' (' . $example_event_slug . ')',
                    __('Example URLs are based on your next published event:', 'orbance')
                );
            } else {
                $ui->notice(
                    'warning',
                    __('No published event found yet — placeholder URLs are shown. Real examples appear once an event is published in Orbance.', 'orbance')
                );
            }

            $url_banners = array(
                array(
                    'title' => __('Events overview', 'orbance'),
                    'url'   => $url_events,
                    'text'  => __('All published events – good for the menu or as a start page.', 'orbance'),
                ),
                array(
                    'title' => __('Event detail page', 'orbance'),
                    'url'   => $url_event_detail,
                    'text'  => __('Description, dates, map and booking button for a single event.', 'orbance'),
                ),
                array(
                    'title' => __('Booking page', 'orbance'),
                    'url'   => $url_event_booking,
                    'text'  => __('The booking form – as a popup or on its own page (see Settings).', 'orbance'),
                ),
            );

            foreach ($url_banners as $banner) :
                ?>
                <div class="<?php echo esc_attr($ui->cls('notice', 'info')); ?>">
                    <p class="<?php echo esc_attr($ui->cls('notice__title')); ?>"><?php echo esc_html($banner['title']); ?></p>
                    <p class="<?php echo esc_attr($ui->cls('notice__text')); ?>">
                        <a href="<?php echo esc_url($banner['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($banner['url']); ?></a>
                    </p>
                    <p class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php echo esc_html($banner['text']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('Tip: add /events to your menu. Each event has its own page – you’ll find the link on the event in Orbance.', 'orbance'); ?></p>
        <p class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('If a page is missing: go to Settings → Permalinks and click Save once.', 'orbance'); ?></p>
    </div>

    <div id="orbance-shortcode" class="<?php echo esc_attr($ui->cls('card')); ?>">
        <?php $ui->heading(__('Shortcode', 'orbance'), __('Put the booking form on any page. Click a snippet to copy it.', 'orbance')); ?>
        <?php
        $shortcode_form    = '[orbance_booking slug="' . $example_event_slug . '"]';
        $shortcode_overlay = '[orbance_booking slug="' . $example_event_slug . '" mode="overlay"]';
        ?>
        <div class="<?php echo esc_attr($ui->cls('snippets')); ?>">
            <div class="<?php echo esc_attr($ui->cls('snippet')); ?>">
                <div class="<?php echo esc_attr($ui->cls('snippet__head')); ?>">
                    <p class="<?php echo esc_attr($ui->cls('snippet__title')); ?>"><?php esc_html_e('Form on the page', 'orbance'); ?></p>
                    <button type="button" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" data-wt-copy="<?php echo esc_attr($shortcode_form); ?>">
                        <?php esc_html_e('Copy', 'orbance'); ?>
                    </button>
                </div>
                <code class="<?php echo esc_attr($ui->cls('code')); ?>" data-wt-copy><?php echo esc_html($shortcode_form); ?></code>
                <p class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('Guests fill in the form right on this page.', 'orbance'); ?></p>
            </div>
            <div class="<?php echo esc_attr($ui->cls('snippet')); ?>">
                <div class="<?php echo esc_attr($ui->cls('snippet__head')); ?>">
                    <p class="<?php echo esc_attr($ui->cls('snippet__title')); ?>"><?php esc_html_e('As a popup', 'orbance'); ?></p>
                    <button type="button" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" data-wt-copy="<?php echo esc_attr($shortcode_overlay); ?>">
                        <?php esc_html_e('Copy', 'orbance'); ?>
                    </button>
                </div>
                <code class="<?php echo esc_attr($ui->cls('code')); ?>" data-wt-copy><?php echo esc_html($shortcode_overlay); ?></code>
                <p class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('A “Book now” button opens the form in a window.', 'orbance'); ?></p>
            </div>
        </div>
        <details class="<?php echo esc_attr($ui->cls('more')); ?>">
            <summary><?php esc_html_e('More options', 'orbance'); ?></summary>
            <ul class="<?php echo esc_attr($ui->cls('url-list')); ?>">
                <li><code>event</code> / <code>slug</code> — <?php esc_html_e('Event name in the URL (required)', 'orbance'); ?></li>
                <li><code>mode</code> — <?php esc_html_e('form = on the page, overlay = popup', 'orbance'); ?></li>
                <li><code>header</code> — <?php esc_html_e('Show the event image in the form (usually off)', 'orbance'); ?></li>
                <li><code>theme</code> — light, dark, system</li>
                <li><code>locale</code> — de, en</li>
                <li><code>session</code> — <?php esc_html_e('Preselected date', 'orbance'); ?></li>
                <li><code>class</code> — <?php esc_html_e('Additional CSS class', 'orbance'); ?></li>
            </ul>
        </details>
    </div>

    <div id="orbance-catalog-shortcode" class="<?php echo esc_attr($ui->cls('card')); ?>">
        <?php $ui->heading(__('Category catalog', 'orbance'), __('Show categories as cards and events as an accordion on any page.', 'orbance')); ?>
        <?php
        $shortcode_catalog       = '[orbance_catalog title="Courses by category" subtitle="Choose a category" events_title="Events"]';
        $shortcode_catalog_flags = '[orbance_catalog title="Courses by category" subtitle="Choose a category" events_title="Events" flags="1"]';
        ?>
        <div class="<?php echo esc_attr($ui->cls('snippets')); ?>">
            <div class="<?php echo esc_attr($ui->cls('snippet')); ?>">
                <div class="<?php echo esc_attr($ui->cls('snippet__head')); ?>">
                    <p class="<?php echo esc_attr($ui->cls('snippet__title')); ?>"><?php esc_html_e('Categories and events', 'orbance'); ?></p>
                    <button type="button" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" data-wt-copy="<?php echo esc_attr($shortcode_catalog); ?>">
                        <?php esc_html_e('Copy', 'orbance'); ?>
                    </button>
                </div>
                <code class="<?php echo esc_attr($ui->cls('code')); ?>" data-wt-copy><?php echo esc_html($shortcode_catalog); ?></code>
                <p class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('Three category cards per row. Click a card to filter events; click again to show all.', 'orbance'); ?></p>
            </div>
            <div class="<?php echo esc_attr($ui->cls('snippet')); ?>">
                <div class="<?php echo esc_attr($ui->cls('snippet__head')); ?>">
                    <p class="<?php echo esc_attr($ui->cls('snippet__title')); ?>"><?php esc_html_e('With language flags', 'orbance'); ?></p>
                    <button type="button" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" data-wt-copy="<?php echo esc_attr($shortcode_catalog_flags); ?>">
                        <?php esc_html_e('Copy', 'orbance'); ?>
                    </button>
                </div>
                <code class="<?php echo esc_attr($ui->cls('code')); ?>" data-wt-copy><?php echo esc_html($shortcode_catalog_flags); ?></code>
                <p class="<?php echo esc_attr($ui->cls('card__text')); ?>"><?php esc_html_e('Optional flags show the language of events in each category (off by default).', 'orbance'); ?></p>
            </div>
        </div>
        <details class="<?php echo esc_attr($ui->cls('more')); ?>">
            <summary><?php esc_html_e('More options', 'orbance'); ?></summary>
            <ul class="<?php echo esc_attr($ui->cls('url-list')); ?>">
                <li><code>title</code> — <?php esc_html_e('Heading above the cards (optional)', 'orbance'); ?></li>
                <li><code>subtitle</code> — <?php esc_html_e('Line under the heading (optional)', 'orbance'); ?></li>
                <li><code>events_title</code> — <?php esc_html_e('Heading above the event list (default: Events)', 'orbance'); ?></li>
                <li><code>flags</code> / <code>show_flags</code> — <?php esc_html_e('1 = show language flags on category cards', 'orbance'); ?></li>
                <li><code>class</code> — <?php esc_html_e('Additional CSS class', 'orbance'); ?></li>
            </ul>
        </details>
    </div>
<?php endif; ?>
