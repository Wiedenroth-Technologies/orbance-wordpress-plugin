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
$api     = orbance()->api();

if (!$context) {
    return;
}

$payload            = isset($context['events_data']) && is_array($context['events_data']) ? $context['events_data'] : array();
$events             = isset($payload['events']) && is_array($payload['events']) ? $payload['events'] : array();
$show_availability  = Orbance_Availability::payload_enabled($payload);
$provider_name      = isset($context['provider_name']) ? $context['provider_name'] : '';
$primary            = isset($context['primary_color']) && $context['primary_color'] !== '' ? $context['primary_color'] : '#2563eb';
$secondary          = isset($context['secondary_color']) && $context['secondary_color'] !== '' ? $context['secondary_color'] : $primary;
$plugin             = orbance();
$filter_venues      = Orbance_Event_Filters::venues($payload, $events);
$filter_groups      = Orbance_Event_Filters::tag_groups($payload, $events);
$filter_categories  = Orbance_Event_Filters::categories($payload, $events);
$dialog_id          = 'orbance-events-filter';
$show_filters       = !empty($events);

get_header();
?>
<main
    id="orbance-events"
    class="orbance-events-main"
    aria-label="<?php echo esc_attr($context['page_title']); ?>"
    <?php if ($show_filters) : ?>data-orbance-filter-root<?php endif; ?>
>
    <div class="orbance-events-wrap" style="--orbance-primary: <?php echo esc_attr($primary); ?>; --orbance-secondary: <?php echo esc_attr($secondary); ?>;">
        <header class="orbance-events-header">
            <h1 class="orbance-events-title"><?php echo esc_html($context['page_title']); ?></h1>
            <?php if ($provider_name !== '') : ?>
                <p class="orbance-events-subtitle">
                    <?php
                    printf(
                        /* translators: %s: provider name */
                        esc_html__('Events by %s', 'orbance'),
                        esc_html($provider_name)
                    );
                    ?>
                </p>
            <?php endif; ?>
        </header>

        <div class="orbance-tabs-row">
            <div class="orbance-tabs" role="tablist" aria-label="<?php esc_attr_e('Choose view', 'orbance'); ?>">
                <button type="button" class="orbance-tab is-active" id="orbance-tab-overview" data-tab="overview" role="tab" aria-selected="true" aria-controls="orbance-panel-overview" tabindex="0">
                    <?php esc_html_e('Overview', 'orbance'); ?>
                </button>
                <button type="button" class="orbance-tab" id="orbance-tab-map" data-tab="map" role="tab" aria-selected="false" aria-controls="orbance-panel-map" tabindex="-1">
                    <?php esc_html_e('Map', 'orbance'); ?>
                </button>
                <button type="button" class="orbance-tab" id="orbance-tab-calendar" data-tab="calendar" role="tab" aria-selected="false" aria-controls="orbance-panel-calendar" tabindex="-1">
                    <?php esc_html_e('Calendar', 'orbance'); ?>
                </button>
            </div>
            <?php if ($show_filters) : ?>
                <button
                    type="button"
                    class="orbance-catalog-filter-open"
                    data-orbance-filter-open
                    data-orbance-events-filter-open
                    aria-haspopup="dialog"
                    aria-controls="<?php echo esc_attr($dialog_id); ?>"
                    aria-label="<?php esc_attr_e('Filter & sort', 'orbance'); ?>"
                    title="<?php esc_attr_e('Filter & sort', 'orbance'); ?>"
                >
                    <span class="orbance-catalog-filter-open-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                    </span>
                    <span class="orbance-catalog-filter-dot" hidden></span>
                </button>
            <?php endif; ?>
        </div>

        <div class="orbance-tab-panel is-active" id="orbance-panel-overview" data-panel="overview" role="tabpanel" aria-labelledby="orbance-tab-overview">
            <?php if (empty($events)) : ?>
                <p class="orbance-empty"><?php esc_html_e('No events found.', 'orbance'); ?></p>
            <?php else : ?>
                <div class="screen-reader-text" data-orbance-filter-status role="status" aria-live="polite" aria-atomic="true"></div>
                <p class="orbance-empty orbance-events-filter-empty" hidden data-orbance-filter-empty>
                    <?php esc_html_e('No events match these filters.', 'orbance'); ?>
                </p>
                <div class="orbance-events-grid" data-orbance-filter-list>
                    <?php foreach ($events as $event) : ?>
                        <?php
                        if (!is_array($event)) {
                            continue;
                        }

                        $slug        = isset($event['slug']) ? $event['slug'] : '';
                        $title       = isset($event['title']) ? $event['title'] : '';
                        $banner      = !empty($event['list_banner_url'])
                            ? $event['list_banner_url']
                            : (isset($event['banner_url']) ? $event['banner_url'] : '');
                        $starts      = isset($event['starts_at']) ? $event['starts_at'] : '';
                        $ends        = isset($event['ends_at']) ? $event['ends_at'] : '';
                        $venue       = isset($event['venue']['name']) ? $event['venue']['name'] : '';
                        $event_url   = $api->event_url($slug);
                        $event_qty   = $show_availability ? Orbance_Availability::quantity_from($event) : null;
                        $filter_data = Orbance_Event_Filters::item_data($event);
                        $description_html = Orbance_Format::catalog_description_html($event, $plugin);
                        ?>
                        <article
                            class="orbance-event-card"
                            data-orbance-filter-item
                            data-category="<?php echo esc_attr($filter_data['category']); ?>"
                            data-title="<?php echo esc_attr($filter_data['title']); ?>"
                            data-starts="<?php echo esc_attr($filter_data['starts']); ?>"
                            data-venue-id="<?php echo esc_attr($filter_data['venue_id']); ?>"
                            data-tag-ids="<?php echo esc_attr($filter_data['tag_ids']); ?>"
                            data-sessions="<?php echo esc_attr($filter_data['sessions']); ?>"
                        >
                            <a href="<?php echo esc_url($event_url); ?>" class="orbance-event-card-link">
                                <div class="orbance-event-card-media">
                                    <?php if ($banner) : ?>
                                        <img src="<?php echo esc_url($banner); ?>" alt="" loading="lazy" />
                                    <?php else : ?>
                                        <div class="orbance-event-card-placeholder"></div>
                                    <?php endif; ?>
                                    <?php echo Orbance_Availability::badge_html($event_qty, 'media'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper returns escaped HTML. ?>
                                </div>
                                <div class="orbance-event-card-body">
                                    <h2 class="orbance-event-card-title"><?php echo esc_html($title); ?></h2>
                                    <?php if ($description_html !== '') : ?>
                                        <div class="orbance-event-card-description">
                                            <?php echo $description_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Orbance_Format::catalog_description_html(). ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($starts) : ?>
                                        <p class="orbance-event-meta">
                                            <?php
                                            echo esc_html(
                                                Orbance_Format::format_datetime_range(
                                                    $starts,
                                                    ($ends && $ends !== $starts) ? $ends : '',
                                                    $plugin
                                                )
                                            );
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($venue) : ?>
                                        <p class="orbance-event-meta orbance-event-venue"><?php echo esc_html($venue); ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="orbance-tab-panel" id="orbance-panel-map" data-panel="map" role="tabpanel" aria-labelledby="orbance-tab-map" hidden>
            <div id="orbance-events-map" class="orbance-map" role="region" aria-label="<?php esc_attr_e('Map of venues', 'orbance'); ?>"></div>
        </div>

        <div class="orbance-tab-panel" id="orbance-panel-calendar" data-panel="calendar" role="tabpanel" aria-labelledby="orbance-tab-calendar" hidden>
            <?php /* Toolbar wird per JS nach Laden verdrahtet (vermeidet tote Controls). */ ?>
        </div>

        <?php
        if ($show_filters) {
            include ORBANCE_DIR . 'templates/partials/event-filter-dialog.php';
        }
        ?>
    </div>
</main>
<?php
get_footer();
