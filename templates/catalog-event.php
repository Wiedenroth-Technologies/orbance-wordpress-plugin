<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 *
 * @var array          $event
 * @var bool           $show_availability
 * @var Orbance_Plugin $plugin
 * @var Orbance_Api    $api
 */

$slug        = isset($event['slug']) ? $event['slug'] : '';
$event_title = isset($event['title']) ? $event['title'] : '';
$starts      = isset($event['starts_at']) ? $event['starts_at'] : '';
$ends        = isset($event['ends_at']) ? $event['ends_at'] : '';
$location    = Orbance_Shortcodes::event_location($event);
$description_html = Orbance_Format::catalog_description_html($event, $plugin);
$event_qty   = $show_availability ? Orbance_Availability::quantity_from($event) : null;
$tiers       = isset($event['pricing_tiers']) && is_array($event['pricing_tiers'])
    ? $event['pricing_tiers']
    : array();
$start_label = Orbance_Format::format_date_compact($starts, $plugin);
$end_label   = '';
$start_ts    = $starts !== '' ? Orbance_Format::parse_api_datetime($starts) : false;
$end_ts      = $ends !== '' ? Orbance_Format::parse_api_datetime($ends) : false;
$split_dates = $start_ts && $end_ts && wp_date('Y-m-d', $start_ts) !== wp_date('Y-m-d', $end_ts);

if ($split_dates) {
    $end_label = Orbance_Format::format_date_compact($ends, $plugin);
}

$booking_url = $slug !== '' ? $api->booking_url($slug) : '';
$iframe_url  = '';
$use_overlay = false;

if ($slug !== '' && !$plugin->event_uses_ticket_shop_booking($event)) {
    $booking_url = $plugin->get_legacy_booking_url($slug, $event);
} elseif ($slug !== '' && $plugin->event_uses_wordpress_overlay_booking($event)) {
    $iframe_url = $plugin->build_booking_iframe_url(
        $slug,
        $plugin->embed()->resolve_booking_parent_url($slug),
        array(),
        '',
        $event
    );
    $use_overlay = $iframe_url !== '';
}

$filter_data = Orbance_Event_Filters::item_data($event);
?>
<details
    class="orbance-catalog-event"
    data-orbance-filter-item
    data-category="<?php echo esc_attr($filter_data['category']); ?>"
    data-title="<?php echo esc_attr($filter_data['title']); ?>"
    data-starts="<?php echo esc_attr($filter_data['starts']); ?>"
    data-venue-id="<?php echo esc_attr($filter_data['venue_id']); ?>"
    data-tag-ids="<?php echo esc_attr($filter_data['tag_ids']); ?>"
    data-sessions="<?php echo esc_attr($filter_data['sessions']); ?>"
>
    <summary class="orbance-catalog-event-summary">
        <?php if ($start_label !== '') : ?>
            <time class="orbance-catalog-date" datetime="<?php echo esc_attr($starts); ?>">
                <?php if ($split_dates) : ?>
                    <span class="orbance-catalog-date-from"><?php echo esc_html($start_label); ?> –</span>
                    <span class="orbance-catalog-date-to"><?php echo esc_html($end_label); ?></span>
                <?php else : ?>
                    <?php echo esc_html($start_label); ?>
                <?php endif; ?>
            </time>
        <?php endif; ?>
        <span class="orbance-catalog-event-main">
            <span class="orbance-catalog-event-title"><?php echo esc_html($event_title); ?></span>
            <?php if ($location !== '' || $event_qty !== null) : ?>
                <span class="orbance-catalog-event-badges">
                    <?php if ($location !== '') : ?>
                        <span class="orbance-catalog-tag orbance-catalog-tag--venue"><?php echo esc_html($location); ?></span>
                    <?php endif; ?>
                    <?php echo Orbance_Availability::badge_html($event_qty); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </span>
            <?php endif; ?>
        </span>
        <span class="orbance-catalog-event-toggle" aria-hidden="true"></span>
    </summary>
    <div class="orbance-catalog-event-body">
        <?php if ($description_html !== '') : ?>
            <div class="orbance-catalog-event-description">
                <?php echo $description_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Orbance_Format::catalog_description_html(). ?>
            </div>
        <?php endif; ?>

        <?php if ($description_html !== '' && (!empty($tiers) || $booking_url !== '')) : ?>
            <hr class="orbance-catalog-event-rule" />
        <?php endif; ?>

        <?php if (!empty($tiers)) : ?>
            <ul class="orbance-catalog-tickets">
                <?php foreach ($tiers as $tier) : ?>
                    <?php
                    if (!is_array($tier) || empty($tier['name'])) {
                        continue;
                    }

                    $tier_start = isset($tier['starts_at']) ? (string) $tier['starts_at'] : $starts;
                    $tier_end   = isset($tier['ends_at']) ? (string) $tier['ends_at'] : $ends;
                    $tier_range = Orbance_Format::format_datetime_range($tier_start, $tier_end, $plugin);
                    ?>
                    <li class="orbance-catalog-ticket">
                        <span class="orbance-catalog-ticket-name"><?php echo esc_html((string) $tier['name']); ?></span>
                        <?php if ($tier_range !== '') : ?>
                            <span class="orbance-catalog-ticket-time"><?php echo esc_html($tier_range); ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($booking_url !== '') : ?>
            <p class="orbance-catalog-event-actions">
                <?php if ($use_overlay) : ?>
                    <a
                        class="orbance-catalog-register"
                        href="<?php echo esc_url($booking_url); ?>"
                        data-orbance-booking-open
                        data-iframe-url="<?php echo esc_url($iframe_url); ?>"
                        data-booking-title="<?php echo esc_attr($event_title); ?>"
                        <?php if (!$plugin->event_uses_v2_booking($event)) : ?>data-form-version="v1"<?php endif; ?>
                        aria-haspopup="dialog"
                    >
                        <?php esc_html_e('Info & registration', 'orbance'); ?>
                    </a>
                <?php else : ?>
                    <a class="orbance-catalog-register" href="<?php echo esc_url($booking_url); ?>">
                        <?php esc_html_e('Info & registration', 'orbance'); ?>
                    </a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</details>
