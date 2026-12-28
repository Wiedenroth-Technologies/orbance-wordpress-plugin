<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 *
 * @var string         $catalog_id
 * @var string         $title
 * @var string         $subtitle
 * @var string         $events_title
 * @var bool           $show_flags
 * @var string         $extra_class
 * @var array          $groups
 * @var array          $catalog_events
 * @var array          $filter_venues
 * @var array          $filter_groups
 * @var array          $filter_categories
 * @var bool           $show_availability
 * @var string         $primary
 * @var string         $secondary
 * @var Orbance_Plugin $plugin
 * @var Orbance_Api    $api
 */

$classes = trim(
    'orbance-catalog'
    . ($show_flags ? ' orbance-catalog--flags' : '')
    . ($extra_class !== '' ? ' ' . $extra_class : '')
);

$dialog_id   = $catalog_id . '-filter';
$show_header = $title !== '' || $subtitle !== '' || !empty($groups) || !empty($catalog_events);

if (!isset($filter_categories) || !is_array($filter_categories)) {
    $filter_categories = array();
}
?>
<div
    id="<?php echo esc_attr($catalog_id); ?>"
    class="<?php echo esc_attr($classes); ?>"
    style="--orbance-primary: <?php echo esc_attr($primary); ?>; --orbance-secondary: <?php echo esc_attr($secondary); ?>;"
    data-orbance-catalog
    data-orbance-filter-root
>
    <?php if ($show_header) : ?>
    <header class="orbance-catalog-header">
        <div class="orbance-catalog-header-copy">
            <?php if ($title !== '') : ?>
                <h2 class="orbance-catalog-title"><?php echo esc_html($title); ?></h2>
            <?php endif; ?>
            <?php if ($subtitle !== '') : ?>
                <p class="orbance-catalog-subtitle"><?php echo esc_html($subtitle); ?></p>
            <?php endif; ?>
        </div>
        <?php if (!empty($groups) || !empty($catalog_events)) : ?>
            <button
                type="button"
                class="orbance-catalog-filter-open"
                data-orbance-filter-open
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
    </header>
    <?php endif; ?>

    <?php if (empty($groups) && empty($catalog_events)) : ?>
        <p class="orbance-catalog-empty"><?php esc_html_e('No events found.', 'orbance'); ?></p>
    <?php else : ?>
        <?php if (!empty($groups)) : ?>
            <div class="orbance-catalog-grid" role="group" aria-label="<?php esc_attr_e('Categories', 'orbance'); ?>">
                <?php foreach ($groups as $index => $group) : ?>
                    <?php $locale = isset($group['locale']) ? $group['locale'] : 'de'; ?>
                    <div class="orbance-catalog-item">
                        <button
                            type="button"
                            class="orbance-catalog-card"
                            data-category="<?php echo esc_attr($group['key']); ?>"
                            data-name="<?php echo esc_attr($group['name']); ?>"
                            aria-pressed="false"
                        >
                            <?php if ($show_flags) : ?>
                                <?php echo Orbance_Locale::flag_html($locale); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper returns escaped HTML. ?>
                            <?php endif; ?>
                            <span class="orbance-catalog-card-copy">
                                <span class="orbance-catalog-card-title"><?php echo esc_html($group['name']); ?></span>
                                <?php if (!empty($group['description'])) : ?>
                                    <span class="orbance-catalog-card-text"><?php echo esc_html($group['description']); ?></span>
                                <?php endif; ?>
                            </span>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h3 class="orbance-catalog-events-heading" data-default-title="<?php echo esc_attr($events_title); ?>"><?php echo esc_html($events_title); ?></h3>

        <div class="screen-reader-text" data-orbance-filter-status role="status" aria-live="polite" aria-atomic="true"></div>

        <p class="orbance-catalog-empty orbance-catalog-filter-empty" hidden data-orbance-filter-empty>
            <?php esc_html_e('No events match these filters.', 'orbance'); ?>
        </p>

        <div class="orbance-catalog-accordion" data-orbance-filter-list>
            <?php foreach ($catalog_events as $event) : ?>
                <?php
                if (!is_array($event)) {
                    continue;
                }

                include ORBANCE_DIR . 'templates/catalog-event.php';
                ?>
            <?php endforeach; ?>
        </div>

        <?php include ORBANCE_DIR . 'templates/partials/event-filter-dialog.php'; ?>
    <?php endif; ?>
</div>
