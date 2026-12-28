<?php
/**
 * Buchungsseite im Theme-Seitencontainer (iframe mit Rahmen, Inhaltshöhe ohne Viewport-Mindesthöhe).
 *
 * Kontext kommt aus Orbance_Router::get_page_context().
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
$plugin  = orbance();
$context = $plugin->router()->get_page_context();

if (!$context || empty($context['iframe_url'])) {
    return;
}

$show_header = !empty($context['show_header']) && !empty($context['event']);
$event       = $show_header ? $context['event'] : null;
$display     = isset($context['display']) ? $context['display'] : $plugin->get_events_display_settings();
$primary     = isset($context['primary_color']) && $context['primary_color'] !== '' ? $context['primary_color'] : '#2563eb';
$secondary   = isset($context['secondary_color']) && $context['secondary_color'] !== '' ? $context['secondary_color'] : $primary;
$events_url  = isset($context['events_url']) ? $context['events_url'] : home_url('/events');
$event_url   = isset($context['event_url']) ? $context['event_url'] : '';

$title  = '';
$banner = '';
$starts = '';
$ends   = '';
$hero_height = isset($display['hero_height']) ? (int) $display['hero_height'] : 320;
$hero_align  = isset($display['hero_align']) && $display['hero_align'] === 'center' ? 'center' : 'left';

if ($show_header && is_array($event)) {
    $title  = isset($event['title']) ? $event['title'] : '';
    $banner = !empty($event['detail_banner_url'])
        ? $event['detail_banner_url']
        : (isset($event['banner_url']) ? $event['banner_url'] : '');
    $starts = isset($event['starts_at']) ? $event['starts_at'] : '';
    $ends   = isset($event['ends_at']) ? $event['ends_at'] : '';
}

$hero_style = sprintf(
    '--orbance-primary: %s; --orbance-secondary: %s; --orbance-hero-min-height: %dpx;',
    esc_attr($primary),
    esc_attr($secondary),
    $hero_height
);

$main_label = $title !== '' ? $title : $context['page_title'];

get_header();
?>
<main id="orbance-booking" class="orbance-booking-inline-main<?php echo $show_header ? ' orbance-booking-inline-main--with-header' : ''; ?>" aria-label="<?php echo esc_attr($main_label); ?>">
    <?php if ($show_header) : ?>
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
                        <?php if ($event_url !== '') : ?>
                            <a href="<?php echo esc_url($event_url); ?>"><?php echo esc_html($title); ?></a>
                            <span aria-hidden="true"> / </span>
                            <span aria-current="page"><?php esc_html_e('Booking', 'orbance'); ?></span>
                        <?php else : ?>
                            <span aria-current="page"><?php echo esc_html($title); ?></span>
                        <?php endif; ?>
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
    <?php endif; ?>

    <div class="orbance-events-wrap<?php echo $show_header ? ' orbance-booking-inline-body' : ''; ?>">
        <?php
        $booking_event = isset($context['event']) && is_array($context['event']) ? $context['event'] : null;
        $booking_embed_html = $plugin->embed()->render_booking_embed_mount(
            $context['iframe_url'],
            $context['page_title'],
            array(
                'class' => 'orbance-booking-shortcode orbance-booking-shortcode--iframe orbance-booking-page-embed',
                'v1'    => is_array($booking_event) && !$plugin->event_uses_v2_booking($booking_event),
            )
        );
        echo $booking_embed_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper returns escaped HTML.
        ?>
    </div>
</main>
<?php
do_action('orbance_embed_after_iframe');
get_footer();
