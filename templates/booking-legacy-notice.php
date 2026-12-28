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

if (!$context) {
    return;
}

$event_title        = isset($context['event_title']) ? $context['event_title'] : '';
$legacy_booking_url = isset($context['legacy_booking_url']) ? $context['legacy_booking_url'] : '';
$event_url          = isset($context['event_url']) ? $context['event_url'] : home_url('/events');

get_header();
?>
<main id="orbance-booking-legacy" class="orbance-booking-legacy-main" aria-label="<?php esc_attr_e('Booking', 'orbance'); ?>">
    <div class="orbance-events-wrap orbance-booking-legacy-wrap">
        <article class="orbance-legacy-booking-card">
            <header class="orbance-legacy-booking-card__header">
                <h1 class="orbance-legacy-booking-card__title">
                    <?php esc_html_e('External booking form', 'orbance'); ?>
                </h1>
                <p class="orbance-legacy-booking-card__lead">
                    <?php
                    if ($event_title !== '') {
                        printf(
                            /* translators: %s: Event title */
                            esc_html__('Booking for “%s” does not take place in this ticket shop, but in the related main application.', 'orbance'),
                            esc_html($event_title)
                        );
                    } else {
                        esc_html_e('Booking for this event does not take place in this ticket shop, but in the related main application.', 'orbance');
                    }
                    ?>
                </p>
            </header>
            <div class="orbance-legacy-booking-card__body">
                <p class="orbance-legacy-booking-card__hint" id="orbance-legacy-booking-status" role="status" aria-live="polite">
                    <?php esc_html_e('Please open the external booking form with the button. It opens in a new tab.', 'orbance'); ?>
                </p>
                <div class="orbance-legacy-booking-card__actions">
                    <?php if ($legacy_booking_url !== '') : ?>
                        <button type="button" class="orbance-btn orbance-btn-primary" id="orbance-legacy-booking-open">
                            <?php esc_html_e('Open in a new tab now', 'orbance'); ?>
                        </button>
                    <?php endif; ?>
                    <a href="<?php echo esc_url($event_url); ?>" class="orbance-btn orbance-btn-secondary">
                        <?php esc_html_e('Back to event', 'orbance'); ?>
                    </a>
                </div>
            </div>
        </article>
    </div>
</main>
<?php
get_footer();
