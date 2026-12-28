<?php
/**
 * Booking-Seite: öffnet beim Laden automatisch das Booking-Overlay.
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
$router  = orbance()->router();
$context = $router->get_page_context();

if (!$context) {
    return;
}

$page_title = isset($context['page_title']) ? $context['page_title'] : __('Booking', 'orbance');
$event_url  = isset($context['event_url']) ? $context['event_url'] : home_url('/events');

get_header();
?>
<main id="orbance-booking" class="orbance-booking-overlay-shell" aria-label="<?php echo esc_attr($page_title); ?>">
    <div class="orbance-events-wrap orbance-booking-overlay-shell__inner">
        <h1 class="screen-reader-text"><?php echo esc_html($page_title); ?></h1>
        <div class="orbance-loading" role="status" aria-live="polite">
            <span class="orbance-spinner" aria-hidden="true"></span>
            <p class="orbance-loading-text orbance-booking-overlay-shell__status">
                <?php esc_html_e('Opening booking…', 'orbance'); ?>
            </p>
        </div>
        <p class="orbance-booking-overlay-shell__fallback">
            <a href="<?php echo esc_url($event_url); ?>">
                <?php esc_html_e('Back to event', 'orbance'); ?>
            </a>
        </p>
    </div>
</main>
<?php
get_footer();
