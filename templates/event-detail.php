<?php
if (!defined('ABSPATH')) {
    exit;
}


/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
$router  = orbance()->router();
$context = $router->get_page_context();
$plugin  = orbance();

if (!$context || empty($context['event'])) {
    return;
}

$event       = $context['event'];
$display     = isset($context['display']) ? $context['display'] : $plugin->get_events_display_settings();
$primary     = isset($context['primary_color']) && $context['primary_color'] !== '' ? $context['primary_color'] : '#2563eb';
$secondary   = isset($context['secondary_color']) && $context['secondary_color'] !== '' ? $context['secondary_color'] : $primary;
$booking_url = isset($context['booking_url']) ? $context['booking_url'] : '#';
$booking_iframe_url = isset($context['booking_iframe_url']) ? $context['booking_iframe_url'] : '';
$booking_uses_overlay = !empty($context['booking_uses_overlay']);
$events_url  = isset($context['events_url']) ? $context['events_url'] : home_url('/events');

$hero_height = isset($display['hero_height']) ? (int) $display['hero_height'] : 320;
$hero_align  = isset($display['hero_align']) && $display['hero_align'] === 'center' ? 'center' : 'left';

$title       = isset($event['title']) ? $event['title'] : '';
$description_html = Orbance_Format::catalog_description_html($event, $plugin);
$banner      = !empty($event['detail_banner_url'])
    ? $event['detail_banner_url']
    : (isset($event['banner_url']) ? $event['banner_url'] : '');
$starts      = isset($event['starts_at']) ? $event['starts_at'] : '';
$ends        = isset($event['ends_at']) ? $event['ends_at'] : '';
$venue       = isset($event['venue']) ? $event['venue'] : null;
$sessions    = isset($event['sessions']) ? $event['sessions'] : array();
$tiers       = isset($event['pricing_tiers']) ? $event['pricing_tiers'] : array();
$show_availability = Orbance_Availability::payload_enabled($event);
$event_qty   = $show_availability ? Orbance_Availability::quantity_from($event) : null;

$map_lat = $venue && isset($venue['latitude']) ? $venue['latitude'] : null;
$map_lng = $venue && isset($venue['longitude']) ? $venue['longitude'] : null;
$map_id  = 'orbance-event-venue-map';

$venue_name = $venue && isset($venue['name']) ? $venue['name'] : '';
$venue_street = $venue && isset($venue['address_street']) ? $venue['address_street'] : '';
$venue_city_line = '';

if ($venue) {
    $venue_city_line = trim(
        (isset($venue['address_postal_code']) ? $venue['address_postal_code'] : '')
        . ' '
        . (isset($venue['address_city']) ? $venue['address_city'] : '')
    );
}

$hero_style = sprintf(
    '--orbance-primary: %s; --orbance-secondary: %s; --orbance-hero-min-height: %dpx;',
    esc_attr($primary),
    esc_attr($secondary),
    $hero_height
);

get_header();
?>
<main id="orbance-event" class="orbance-event-main" aria-label="<?php echo esc_attr($title); ?>">
    <section class="orbance-event-hero orbance-event-hero--align-<?php echo esc_attr($hero_align); ?>" style="<?php echo esc_attr($hero_style); ?>">
        <?php if ($banner) : ?>
            <img class="orbance-event-hero-img" src="<?php echo esc_url($banner); ?>" alt="" />
        <?php else : ?>
            <div class="orbance-event-hero-placeholder"></div>
        <?php endif; ?>
        <div class="orbance-event-hero-overlay"></div>
        <div class="orbance-event-hero-content">
            <div class="orbance-event-hero-inner orbance-event-hero-inner--<?php echo esc_attr($hero_align); ?>">
            <nav class="orbance-breadcrumb" aria-label="<?php esc_attr_e('Breadcrumb', 'orbance'); ?>">
                <a href="<?php echo esc_url($events_url); ?>"><?php esc_html_e('Events', 'orbance'); ?></a>
                <span aria-hidden="true"> / </span>
                <span aria-current="page"><?php echo esc_html($title); ?></span>
            </nav>
            <h1 class="orbance-event-title"><?php echo esc_html($title); ?></h1>
            <?php if ($starts) : ?>
                <p class="orbance-event-dates">
                    <?php echo esc_html(Orbance_Format::format_datetime_range($starts, $ends, $plugin)); ?>
                </p>
            <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="orbance-events-wrap orbance-event-body" style="--orbance-primary: <?php echo esc_attr($primary); ?>; --orbance-secondary: <?php echo esc_attr($secondary); ?>;">
        <div class="orbance-event-layout">
            <div class="orbance-event-main-col">
                <?php if ($description_html !== '') : ?>
                    <section class="orbance-event-section">
                        <h2><?php esc_html_e('Description', 'orbance'); ?></h2>
                        <div class="orbance-event-description">
                            <?php echo $description_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Orbance_Format::catalog_description_html(). ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($sessions)) : ?>
                    <section class="orbance-event-section">
                        <h2><?php esc_html_e('Dates', 'orbance'); ?></h2>
                        <ul class="orbance-sessions-list">
                            <?php foreach ($sessions as $session) : ?>
                                <?php
                                $session_start = isset($session['starts_at']) ? $session['starts_at'] : '';
                                $session_end   = isset($session['ends_at']) ? $session['ends_at'] : '';
                                ?>
                                <li>
                                    <strong><?php echo esc_html(isset($session['title']) ? $session['title'] : ''); ?></strong>
                                    <span><?php echo esc_html(Orbance_Format::format_datetime_range($session_start, $session_end, $plugin)); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>
            </div>

            <aside class="orbance-event-sidebar">
                <div class="orbance-booking-card">
                    <?php if (!empty($tiers) || $event_qty !== null) : ?>
                        <div class="orbance-booking-card-head">
                            <?php if (!empty($tiers)) : ?>
                                <h2><?php esc_html_e('Tickets', 'orbance'); ?></h2>
                            <?php endif; ?>
                            <?php echo Orbance_Availability::badge_html($event_qty); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper returns escaped HTML. ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($tiers)) : ?>
                        <ul class="orbance-tiers-list">
                            <?php foreach ($tiers as $tier) : ?>
                                <?php
                                $tier_qty  = $show_availability ? Orbance_Availability::quantity_from($tier) : null;
                                $tier_sold = $show_availability && Orbance_Availability::is_sold_out($tier);
                                ?>
                                <li class="<?php echo $tier_sold ? 'is-unavailable' : ''; ?>">
                                    <span class="orbance-tier-name"><?php echo esc_html(isset($tier['name']) ? $tier['name'] : ''); ?></span>
                                    <span class="orbance-tier-price"><?php echo esc_html(isset($tier['price']) ? $tier['price'] : ''); ?> €</span>
                                    <?php if ($tier_sold) : ?>
                                        <span class="orbance-tier-soldout"><?php esc_html_e('Sold out', 'orbance'); ?></span>
                                    <?php elseif ($tier_qty !== null) : ?>
                                        <span class="orbance-tier-remaining">
                                            <?php
                                            echo esc_html(
                                                sprintf(
                                                    /* translators: %d: remaining seats */
                                                    _n('%d seat left', '%d seats left', $tier_qty, 'orbance'),
                                                    $tier_qty
                                                )
                                            );
                                            ?>
                                        </span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($booking_uses_overlay && $booking_iframe_url !== '') : ?>
                        <a
                            href="<?php echo esc_url($booking_url); ?>"
                            class="orbance-btn orbance-btn-primary"
                            data-orbance-booking-open
                            data-iframe-url="<?php echo esc_url($booking_iframe_url); ?>"
                            data-booking-title="<?php echo esc_attr($title); ?>"
                            <?php if (!$plugin->event_uses_v2_booking($event)) : ?>data-form-version="v1"<?php endif; ?>
                            aria-haspopup="dialog"
                        >
                            <?php esc_html_e('Book now', 'orbance'); ?>
                        </a>
                    <?php else : ?>
                        <a
                            href="<?php echo esc_url($booking_url); ?>"
                            class="orbance-btn orbance-btn-primary"
                        >
                            <?php esc_html_e('Book now', 'orbance'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>

        <?php if ($venue && empty($venue['is_virtual'])) : ?>
            <section class="orbance-event-section orbance-event-venue-section">
                <h2><?php esc_html_e('Venue', 'orbance'); ?></h2>
                <div class="orbance-venue-card<?php echo ($map_lat && $map_lng) ? '' : ' orbance-venue-card--no-map'; ?>">
                    <?php if ($map_lat && $map_lng) : ?>
                        <div class="orbance-venue-card-map">
                            <div
                                id="<?php echo esc_attr($map_id); ?>"
                                class="orbance-map orbance-map--venue-inline"
                                role="region"
                                aria-label="<?php echo esc_attr(
                                    sprintf(
                                        /* translators: %s: venue or event name */
                                        __('Map: %s', 'orbance'),
                                        $venue_name !== '' ? $venue_name : $title
                                    )
                                ); ?>"
                                data-lat="<?php echo esc_attr($map_lat); ?>"
                                data-lng="<?php echo esc_attr($map_lng); ?>"
                                data-label="<?php echo esc_attr($venue_name !== '' ? $venue_name : $title); ?>"
                            ></div>
                        </div>
                    <?php endif; ?>
                    <div class="orbance-venue-card-info">
                        <?php if ($venue_name !== '') : ?>
                            <p class="orbance-venue-name"><?php echo esc_html($venue_name); ?></p>
                        <?php endif; ?>
                        <?php if ($venue_street !== '') : ?>
                            <p class="orbance-venue-address"><?php echo esc_html($venue_street); ?></p>
                        <?php endif; ?>
                        <?php if ($venue_city_line !== '') : ?>
                            <p class="orbance-venue-address"><?php echo esc_html($venue_city_line); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        <?php elseif ($venue && !empty($venue['virtual_url'])) : ?>
            <section class="orbance-event-section orbance-event-venue-section">
                <h2><?php esc_html_e('Online event', 'orbance'); ?></h2>
                <p>
                    <a
                        href="<?php echo esc_url($venue['virtual_url']); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <?php esc_html_e('Go to online room', 'orbance'); ?>
                        <span class="screen-reader-text">
                            <?php esc_html_e('(opens in a new tab)', 'orbance'); ?>
                        </span>
                    </a>
                </p>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php
get_footer();
