<?php
/**
 * Orbance-Einstellungen: Embed-, Event- und Entwickler-Optionen.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
$show_legacy_form_styles = !empty($connected) && $this->plugin->shop_has_v1_events();
?>

<form method="post" action="">
    <?php wp_nonce_field('orbance_settings_save'); ?>

    <div class="<?php echo esc_attr($ui->cls('card')); ?>">
        <?php $ui->heading(__('Event pages', 'orbance'), __('These colors apply to your event pages. Leave empty to use the colors from Orbance.', 'orbance')); ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="events_primary_color"><?php esc_html_e('Primary color', 'orbance'); ?></label></th>
                <td>
                    <div class="<?php echo esc_attr($ui->cls('color-field')); ?>">
                        <input type="color" id="events_primary_color_picker" value="<?php echo esc_attr($settings['events_primary_color'] !== '' ? $settings['events_primary_color'] : '#2563eb'); ?>" />
                        <input type="text" name="events_primary_color" id="events_primary_color" class="regular-text" placeholder="#2563eb" value="<?php echo esc_attr($settings['events_primary_color']); ?>" pattern="^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$" />
                        <button
                            type="button"
                            class="<?php echo esc_attr($ui->cls('btn', 'ghost')); ?>"
                            data-orbance-clear-color="events_primary_color"
                            data-orbance-clear-fallback="#2563eb"
                            <?php disabled($settings['events_primary_color'] === ''); ?>
                        ><?php esc_html_e('Remove', 'orbance'); ?></button>
                    </div>
                    <?php $ui->help(__('Buttons and highlights. Remove to use the Orbance colors.', 'orbance')); ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="events_secondary_color"><?php esc_html_e('Secondary color', 'orbance'); ?></label></th>
                <td>
                    <div class="<?php echo esc_attr($ui->cls('color-field')); ?>">
                        <input type="color" id="events_secondary_color_picker" value="<?php echo esc_attr($settings['events_secondary_color'] !== '' ? $settings['events_secondary_color'] : '#64748b'); ?>" />
                        <input type="text" name="events_secondary_color" id="events_secondary_color" class="regular-text" placeholder="#64748b" value="<?php echo esc_attr($settings['events_secondary_color']); ?>" pattern="^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$" />
                        <button
                            type="button"
                            class="<?php echo esc_attr($ui->cls('btn', 'ghost')); ?>"
                            data-orbance-clear-color="events_secondary_color"
                            data-orbance-clear-fallback="#64748b"
                            <?php disabled($settings['events_secondary_color'] === ''); ?>
                        ><?php esc_html_e('Remove', 'orbance'); ?></button>
                    </div>
                    <?php $ui->help(__('Optional, e.g. for frames. Remove to use the Orbance colors.', 'orbance')); ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="event_hero_height"><?php esc_html_e('Event header height', 'orbance'); ?></label></th>
                <td>
                    <select name="event_hero_height" id="event_hero_height" class="<?php echo esc_attr($ui->cls('select')); ?>">
                        <?php
                        $heights = array(
                            '220' => __('Compact (220 px)', 'orbance'),
                            '280' => __('Low (280 px)', 'orbance'),
                            '320' => __('Default (320 px)', 'orbance'),
                            '400' => __('Tall (400 px)', 'orbance'),
                            '480' => __('Very tall (480 px)', 'orbance'),
                        );
                        $current_height = isset($settings['event_hero_height']) ? $settings['event_hero_height'] : '320';
                        foreach ($heights as $value => $label) :
                            ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($current_height, $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php $ui->help(__('Banner height on the event page.', 'orbance')); ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="event_hero_align"><?php esc_html_e('Event header alignment', 'orbance'); ?></label></th>
                <td>
                    <select name="event_hero_align" id="event_hero_align" class="<?php echo esc_attr($ui->cls('select')); ?>">
                        <option value="left" <?php selected($settings['event_hero_align'], 'left'); ?>><?php esc_html_e('Left', 'orbance'); ?></option>
                        <option value="center" <?php selected($settings['event_hero_align'], 'center'); ?>><?php esc_html_e('Center', 'orbance'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="events_date_format"><?php esc_html_e('Date format', 'orbance'); ?></label></th>
                <td>
                    <select name="events_date_format" id="events_date_format" class="<?php echo esc_attr($ui->cls('select')); ?>">
                        <option value="de" <?php selected($settings['events_date_format'], 'de'); ?>><?php esc_html_e('German (11.06.2026, 16:00)', 'orbance'); ?></option>
                        <option value="wp" <?php selected($settings['events_date_format'], 'wp'); ?>><?php esc_html_e('WordPress settings', 'orbance'); ?></option>
                        <option value="iso" <?php selected($settings['events_date_format'], 'iso'); ?>><?php esc_html_e('ISO (2026-06-11 16:00)', 'orbance'); ?></option>
                        <option value="en" <?php selected($settings['events_date_format'], 'en'); ?>><?php esc_html_e('English (Jun 11, 2026, 4:00 PM)', 'orbance'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="catalog_text_source"><?php esc_html_e('Event text', 'orbance'); ?></label></th>
                <td>
                    <select name="catalog_text_source" id="catalog_text_source" class="<?php echo esc_attr($ui->cls('select')); ?>">
                        <option value="none" <?php selected($settings['catalog_text_source'], 'none'); ?>><?php esc_html_e('No preview text', 'orbance'); ?></option>
                        <option value="description" <?php selected($settings['catalog_text_source'], 'description'); ?>><?php esc_html_e('Description', 'orbance'); ?></option>
                        <option value="short_description" <?php selected($settings['catalog_text_source'], 'short_description'); ?>><?php esc_html_e('Short description, otherwise description', 'orbance'); ?></option>
                        <option value="short_description_only" <?php selected($settings['catalog_text_source'], 'short_description_only'); ?>><?php esc_html_e('Short description only', 'orbance'); ?></option>
                    </select>
                    <?php $ui->help(__('Shown on the event list, event pages, and in the category catalog. No preview text hides it. Short description only stays empty when none is set.', 'orbance')); ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="catalog_text_max_chars"><?php esc_html_e('Event text length', 'orbance'); ?></label></th>
                <td>
                    <input
                        type="number"
                        name="catalog_text_max_chars"
                        id="catalog_text_max_chars"
                        class="small-text"
                        min="0"
                        step="1"
                        value="<?php echo esc_attr((string) absint($settings['catalog_text_max_chars'])); ?>"
                    />
                    <?php $ui->help(__('Maximum characters on the event list, event pages, and in the catalog. 160 is the default. 0 does not shorten the text.', 'orbance')); ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Headline sizes', 'orbance'); ?></th>
                <td>
                    <button
                        type="button"
                        class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>"
                        data-orbance-dialog-open="orbance-font-sizes"
                    >
                        <?php esc_html_e('Set headline sizes', 'orbance'); ?>
                    </button>
                    <?php $ui->help(__('Font sizes for headings on /events and event pages. Fields show the plugin CSS defaults.', 'orbance')); ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="events_custom_css"><?php esc_html_e('Custom CSS', 'orbance'); ?></label></th>
                <td>
                    <textarea
                        name="events_custom_css"
                        id="events_custom_css"
                        class="<?php echo esc_attr($ui->cls('textarea')); ?> code"
                        rows="8"
                        cols="60"
                        spellcheck="false"
                    ><?php echo esc_textarea(isset($settings['events_custom_css']) ? $settings['events_custom_css'] : ''); ?></textarea>
                    <?php $ui->help(__('Applied on Orbance pages: event list, event details, booking and catalog.', 'orbance')); ?>
                </td>
            </tr>
            <?php if ($show_legacy_form_styles) : ?>
            <tr>
                <th scope="row"><?php esc_html_e('Legacy settings', 'orbance'); ?></th>
                <td>
                    <button
                        type="button"
                        class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>"
                        data-orbance-dialog-open="orbance-legacy-settings"
                    >
                        <?php esc_html_e('Set legacy settings', 'orbance'); ?>
                    </button>
                    <?php $ui->help(__('Colors and corner radius for the legacy (v1) booking form. Primary and secondary colors above still apply.', 'orbance')); ?>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="<?php echo esc_attr($ui->cls('card')); ?>">
        <?php $ui->heading(__('Booking form', 'orbance'), __('How the booking form opens on the event page. After payment, visitors return to your site.', 'orbance')); ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="booking_presentation"><?php esc_html_e('Presentation', 'orbance'); ?></label></th>
                <td>
                    <select name="booking_presentation" id="booking_presentation" class="<?php echo esc_attr($ui->cls('select')); ?>">
                        <option value="overlay" <?php selected($settings['booking_presentation'], 'overlay'); ?>>
                            <?php esc_html_e('Overlay (modal on the page)', 'orbance'); ?>
                        </option>
                        <option value="iframe" <?php selected($settings['booking_presentation'], 'iframe'); ?>>
                            <?php esc_html_e('Dedicated booking page', 'orbance'); ?>
                        </option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Booking page', 'orbance'); ?></th>
                <td>
                    <?php
                    $ui->toggle(
                        'booking_page_show_header',
                        (isset($settings['booking_page_show_header']) ? $settings['booking_page_show_header'] : '1') === '1',
                        __('Show event header (banner with title)', 'orbance'),
                        'booking_page_show_header'
                    );
                    $ui->help(__('Only for the separate booking page: show the event image above the form.', 'orbance'));
                    ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="embed_theme"><?php esc_html_e('Color scheme', 'orbance'); ?></label></th>
                <td>
                    <select name="embed_theme" id="embed_theme" class="<?php echo esc_attr($ui->cls('select')); ?>">
                        <option value="system" <?php selected($settings['embed_theme'], 'system'); ?>><?php esc_html_e('System', 'orbance'); ?></option>
                        <option value="light" <?php selected($settings['embed_theme'], 'light'); ?>><?php esc_html_e('Light', 'orbance'); ?></option>
                        <option value="dark" <?php selected($settings['embed_theme'], 'dark'); ?>><?php esc_html_e('Dark', 'orbance'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="embed_locale"><?php esc_html_e('Language', 'orbance'); ?></label></th>
                <td>
                    <select name="embed_locale" id="embed_locale" class="<?php echo esc_attr($ui->cls('select')); ?>">
                        <option value="" <?php selected($settings['embed_locale'], ''); ?>><?php esc_html_e('Automatic', 'orbance'); ?></option>
                        <option value="de" <?php selected($settings['embed_locale'], 'de'); ?>><?php esc_html_e('German', 'orbance'); ?></option>
                        <option value="en" <?php selected($settings['embed_locale'], 'en'); ?>><?php esc_html_e('English', 'orbance'); ?></option>
                    </select>
                </td>
            </tr>
        </table>
    </div>

    <?php if ($show_dev_panel) : ?>
    <div class="<?php echo esc_attr($ui->cls('card', 'dev')); ?>">
        <?php $ui->heading(__('Development', 'orbance'), __('Points the public API, iframes and Connect at local or staging URLs. For tests only – disable in production.', 'orbance')); ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e('Development mode', 'orbance'); ?></th>
                <td>
                    <?php
                    $ui->toggle(
                        'dev_mode',
                        $settings['dev_mode'] === '1',
                        __('Enable development mode', 'orbance'),
                        'dev_mode'
                    );
                    ?>
                </td>
            </tr>
            <tr class="<?php echo esc_attr($ui->cls('dev-row')); ?>">
                <th scope="row"><label for="dev_api_base"><?php esc_html_e('Orbance app (Connect/API)', 'orbance'); ?></label></th>
                <td>
                    <input
                        type="url"
                        name="dev_api_base"
                        id="dev_api_base"
                        class="<?php echo esc_attr($ui->cls('input')); ?> code"
                        placeholder="https://app.orbance.com"
                        value="<?php echo esc_attr($settings['dev_api_base']); ?>"
                    />
                    <p class="<?php echo esc_attr($ui->cls('field__help')); ?>">
                        <?php
                        printf(
                            /* translators: %s: example URL */
                            esc_html__('Connect and token exchange. Local example: %s', 'orbance'),
                            '<code>http://localhost:3005</code>'
                        );
                        ?>
                    </p>
                </td>
            </tr>
            <tr class="<?php echo esc_attr($ui->cls('dev-row')); ?>">
                <th scope="row"><label for="dev_shop_base"><?php esc_html_e('Ticket shop (iframe and API)', 'orbance'); ?></label></th>
                <td>
                    <input
                        type="url"
                        name="dev_shop_base"
                        id="dev_shop_base"
                        class="<?php echo esc_attr($ui->cls('input')); ?> code"
                        placeholder="https://provider.beta.shop.orbance.com"
                        value="<?php echo esc_attr($settings['dev_shop_base']); ?>"
                    />
                    <p class="<?php echo esc_attr($ui->cls('field__help')); ?>">
                        <?php
                        printf(
                            /* translators: %s: example URL */
                            esc_html__('Public API and booking iframe. Local example: %s', 'orbance'),
                            '<code>http://localhost:3003</code>'
                        );
                        ?>
                    </p>
                </td>
            </tr>
        </table>
        <?php
        $plugin_for_dev = orbance();
        if ($plugin_for_dev->is_shop_base_forced_by_config() || $plugin_for_dev->is_api_base_forced_by_config()) :
            ?>
            <p class="<?php echo esc_attr($ui->cls('card__text') . ' ' . $ui->cls('dev-config-hint')); ?>">
                <?php esc_html_e('Note: entries in wp-config.php (ORBANCE_API_BASE / ORBANCE_SHOP_BASE_FALLBACK) override these fields.', 'orbance'); ?>
            </p>
        <?php endif; ?>
        <?php if ($plugin_for_dev->is_dev_mode_active()) : ?>
            <p class="<?php echo esc_attr($ui->cls('card__text')); ?>">
                <?php esc_html_e('Currently used:', 'orbance'); ?>
                <br>
                <code><?php echo esc_html($plugin_for_dev->get_api_base()); ?></code>
                <?php esc_html_e('(App)', 'orbance'); ?>
                <br>
                <code><?php echo esc_html($plugin_for_dev->get_shop_base_url()); ?></code>
                <?php esc_html_e('(Shop)', 'orbance'); ?>
            </p>
        <?php endif; ?>

        <p class="<?php echo esc_attr($ui->cls('row', 'actions')); ?>">
            <a class="<?php echo esc_attr($ui->cls('btn', 'secondary')); ?>" href="<?php echo esc_url($leave_dev_mode_url); ?>">
                <?php esc_html_e('Leave development mode', 'orbance'); ?>
            </a>
        </p>
    </div>
    <?php endif; ?>

    <p class="<?php echo esc_attr($ui->cls('actions')); ?>">
        <button type="submit" name="orbance_settings_submit" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>"><?php esc_html_e('Save settings', 'orbance'); ?></button>
    </p>

    <dialog id="orbance-font-sizes" class="<?php echo esc_attr($ui->cls('dialog')); ?>">
        <div class="<?php echo esc_attr($ui->cls('dialog__panel')); ?>">
            <div class="<?php echo esc_attr($ui->cls('dialog__head')); ?>">
                <div>
                    <h3 class="<?php echo esc_attr($ui->cls('dialog__title')); ?>"><?php esc_html_e('Headline sizes', 'orbance'); ?></h3>
                    <p class="<?php echo esc_attr($ui->cls('dialog__text')); ?>"><?php esc_html_e('Pixel sizes from the plugin CSS (16px base). Title fields show the desktop size.', 'orbance'); ?></p>
                </div>
                <button type="button" class="<?php echo esc_attr($ui->cls('dialog__close')); ?>" data-orbance-dialog-close aria-label="<?php esc_attr_e('Close', 'orbance'); ?>">×</button>
            </div>
            <div class="<?php echo esc_attr($ui->cls('dialog__body')); ?>">
                <?php
                $ui->toggle(
                    'events_font_sizes_override',
                    (isset($settings['events_font_sizes_override']) ? $settings['events_font_sizes_override'] : '0') === '1',
                    __('Override other styles', 'orbance'),
                    'events_font_sizes_override'
                );
                $ui->help(__('When enabled, these sizes take precedence over theme and plugin CSS.', 'orbance'));

                $font_defaults = $this->plugin->get_headline_font_size_defaults();
                $font_groups   = array(
                    __('Events list', 'orbance') => array(
                        'events_fs_list_title' => __('Page title (H1)', 'orbance'),
                        'events_fs_list_card'  => __('Event card title (H2)', 'orbance'),
                    ),
                    __('Event page', 'orbance') => array(
                        'events_fs_detail_title'   => __('Event title (H1)', 'orbance'),
                        'events_fs_detail_section' => __('Section titles (H2)', 'orbance'),
                        'events_fs_detail_desc_h2' => __('Description headings (H2)', 'orbance'),
                        'events_fs_detail_desc_h3' => __('Description headings (H3)', 'orbance'),
                    ),
                );
                ?>
                <?php foreach ($font_groups as $group_label => $fields) : ?>
                    <fieldset class="<?php echo esc_attr($ui->cls('dialog__fieldset')); ?>">
                        <legend><?php echo esc_html($group_label); ?></legend>
                        <?php foreach ($fields as $field_name => $field_label) : ?>
                            <?php
                            $stored_size = isset($settings[$field_name]) ? (string) $settings[$field_name] : '';
                            $field_value = $stored_size !== ''
                                ? $stored_size
                                : (isset($font_defaults[$field_name]) ? (string) $font_defaults[$field_name] : '');
                            ?>
                            <label class="<?php echo esc_attr($ui->cls('dialog__field')); ?>" for="<?php echo esc_attr($field_name); ?>">
                                <span><?php echo esc_html($field_label); ?></span>
                                <span class="<?php echo esc_attr($ui->cls('dialog__size')); ?>">
                                    <input
                                        type="number"
                                        name="<?php echo esc_attr($field_name); ?>"
                                        id="<?php echo esc_attr($field_name); ?>"
                                        class="<?php echo esc_attr($ui->cls('input')); ?>"
                                        min="10"
                                        max="96"
                                        step="1"
                                        inputmode="numeric"
                                        placeholder="<?php echo esc_attr(isset($font_defaults[$field_name]) ? (string) $font_defaults[$field_name] : ''); ?>"
                                        value="<?php echo esc_attr($field_value); ?>"
                                    />
                                    <span>px</span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
            </div>
            <div class="<?php echo esc_attr($ui->cls('dialog__footer')); ?>">
                <button type="button" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" data-orbance-dialog-close>
                    <?php esc_html_e('Done', 'orbance'); ?>
                </button>
            </div>
        </div>
    </dialog>

    <?php if ($show_legacy_form_styles) : ?>
    <?php
    $legacy_defaults = $this->plugin->get_legacy_form_style_defaults();
    $legacy_color_fields = array(
        'legacy_form_card_bg'     => array(
            'label'    => __('Card background', 'orbance'),
            'fallback' => $legacy_defaults['legacy_form_card_bg'],
        ),
        'legacy_form_page_bg'     => array(
            'label'    => __('Page background', 'orbance'),
            'fallback' => $legacy_defaults['legacy_form_page_bg'],
        ),
        'legacy_form_text_color'  => array(
            'label'    => __('Text color', 'orbance'),
            'fallback' => $legacy_defaults['legacy_form_text_color'],
        ),
        'legacy_form_button_text' => array(
            'label'    => __('Button text', 'orbance'),
            'fallback' => $legacy_defaults['legacy_form_button_text'],
        ),
    );
    $legacy_radius_stored  = isset($settings['legacy_form_border_radius']) ? (string) $settings['legacy_form_border_radius'] : '';
    $legacy_radius_default = $legacy_defaults['legacy_form_border_radius'];
    $legacy_radius_value   = $legacy_radius_stored !== '' ? $legacy_radius_stored : $legacy_radius_default;
    ?>
    <dialog id="orbance-legacy-settings" class="<?php echo esc_attr($ui->cls('dialog')); ?>">
        <div class="<?php echo esc_attr($ui->cls('dialog__panel', 'wide')); ?>">
            <div class="<?php echo esc_attr($ui->cls('dialog__head')); ?>">
                <div>
                    <h3 class="<?php echo esc_attr($ui->cls('dialog__title')); ?>"><?php esc_html_e('Legacy settings', 'orbance'); ?></h3>
                    <p class="<?php echo esc_attr($ui->cls('dialog__text')); ?>"><?php esc_html_e('These values are passed to the v1 booking form as URL parameters. Empty fields keep the form defaults. Primary and secondary colors stay as set above.', 'orbance'); ?></p>
                </div>
                <button type="button" class="<?php echo esc_attr($ui->cls('dialog__close')); ?>" data-orbance-dialog-close aria-label="<?php esc_attr_e('Close', 'orbance'); ?>">×</button>
            </div>
            <div class="<?php echo esc_attr($ui->cls('dialog__body')); ?>">
                <input type="hidden" name="legacy_form_styles_present" value="1" />
                <fieldset class="<?php echo esc_attr($ui->cls('dialog__fieldset')); ?>">
                    <legend><?php esc_html_e('Form appearance', 'orbance'); ?></legend>
                    <?php foreach ($legacy_color_fields as $field_name => $field) : ?>
                        <?php
                        $stored_color = isset($settings[$field_name]) ? (string) $settings[$field_name] : '';
                        $fallback     = $field['fallback'];
                        ?>
                        <div class="<?php echo esc_attr($ui->cls('dialog__field', 'color')); ?>">
                            <span><?php echo esc_html($field['label']); ?></span>
                            <div class="<?php echo esc_attr($ui->cls('color-field')); ?>">
                                <input type="color" id="<?php echo esc_attr($field_name); ?>_picker" value="<?php echo esc_attr($stored_color !== '' ? $stored_color : $fallback); ?>" />
                                <input
                                    type="text"
                                    name="<?php echo esc_attr($field_name); ?>"
                                    id="<?php echo esc_attr($field_name); ?>"
                                    class="regular-text"
                                    placeholder="<?php echo esc_attr($fallback); ?>"
                                    value="<?php echo esc_attr($stored_color); ?>"
                                    pattern="^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$"
                                />
                                <button
                                    type="button"
                                    class="<?php echo esc_attr($ui->cls('btn', 'ghost')); ?>"
                                    data-orbance-clear-color="<?php echo esc_attr($field_name); ?>"
                                    data-orbance-clear-fallback="<?php echo esc_attr($fallback); ?>"
                                    <?php disabled($stored_color === ''); ?>
                                ><?php esc_html_e('Remove', 'orbance'); ?></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <label class="<?php echo esc_attr($ui->cls('dialog__field')); ?>" for="legacy_form_border_radius">
                        <span><?php esc_html_e('Corner radius', 'orbance'); ?></span>
                        <span class="<?php echo esc_attr($ui->cls('dialog__size')); ?>">
                            <input
                                type="number"
                                name="legacy_form_border_radius"
                                id="legacy_form_border_radius"
                                class="<?php echo esc_attr($ui->cls('input')); ?>"
                                min="0"
                                max="64"
                                step="1"
                                inputmode="numeric"
                                placeholder="<?php echo esc_attr($legacy_radius_default); ?>"
                                value="<?php echo esc_attr($legacy_radius_value); ?>"
                            />
                            <span>px</span>
                        </span>
                    </label>
                </fieldset>
            </div>
            <div class="<?php echo esc_attr($ui->cls('dialog__footer')); ?>">
                <button type="button" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" data-orbance-dialog-close>
                    <?php esc_html_e('Done', 'orbance'); ?>
                </button>
            </div>
        </div>
    </dialog>
    <?php endif; ?>
</form>
