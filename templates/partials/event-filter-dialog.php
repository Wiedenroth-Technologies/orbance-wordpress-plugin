<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 *
 * @var string $dialog_id
 * @var array  $filter_venues
 * @var array  $filter_groups
 * @var array  $filter_categories
 */

if (!isset($dialog_id)) {
    $dialog_id = 'orbance-event-filter';
}

if (!isset($filter_venues) || !is_array($filter_venues)) {
    $filter_venues = array();
}

if (!isset($filter_groups) || !is_array($filter_groups)) {
    $filter_groups = array();
}

if (!isset($filter_categories) || !is_array($filter_categories)) {
    $filter_categories = array();
}

$title_id        = $dialog_id . '-title';
$tab_filter_id   = $dialog_id . '-tab-filter';
$tab_sort_id     = $dialog_id . '-tab-sort';
$panel_filter_id = $dialog_id . '-panel-filter';
$panel_sort_id   = $dialog_id . '-panel-sort';
$search_id       = $dialog_id . '-search';
$venue_id        = $dialog_id . '-venue';
$category_id     = $dialog_id . '-category';
$date_from_id    = $dialog_id . '-date-from';
$date_to_id      = $dialog_id . '-date-to';
?>
<dialog
    class="orbance-catalog-dialog"
    id="<?php echo esc_attr($dialog_id); ?>"
    aria-labelledby="<?php echo esc_attr($title_id); ?>"
>
    <form method="dialog" class="orbance-catalog-dialog-form" data-orbance-filter-form>
        <div class="orbance-catalog-dialog-head">
            <div>
                <h4 class="orbance-catalog-dialog-title" id="<?php echo esc_attr($title_id); ?>"><?php esc_html_e('Filters & sorting', 'orbance'); ?></h4>
                <p class="orbance-catalog-dialog-text"><?php esc_html_e('Filter and sort the event list.', 'orbance'); ?></p>
            </div>
            <button type="button" class="orbance-catalog-dialog-close" data-orbance-filter-close aria-label="<?php esc_attr_e('Close', 'orbance'); ?>">
                <svg class="orbance-catalog-dialog-close-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
                    <path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"></path>
                </svg>
            </button>
        </div>

        <div class="orbance-catalog-dialog-tabs" role="tablist" aria-label="<?php esc_attr_e('Filters & sorting', 'orbance'); ?>">
            <button
                type="button"
                class="orbance-catalog-dialog-tab is-active"
                id="<?php echo esc_attr($tab_filter_id); ?>"
                role="tab"
                aria-selected="true"
                aria-controls="<?php echo esc_attr($panel_filter_id); ?>"
                tabindex="0"
                data-tab="filter"
            >
                <?php esc_html_e('Filters', 'orbance'); ?>
            </button>
            <button
                type="button"
                class="orbance-catalog-dialog-tab"
                id="<?php echo esc_attr($tab_sort_id); ?>"
                role="tab"
                aria-selected="false"
                aria-controls="<?php echo esc_attr($panel_sort_id); ?>"
                tabindex="-1"
                data-tab="sort"
            >
                <?php esc_html_e('Sort', 'orbance'); ?>
            </button>
        </div>

        <div
            class="orbance-catalog-dialog-panel is-active"
            id="<?php echo esc_attr($panel_filter_id); ?>"
            data-panel="filter"
            role="tabpanel"
            aria-labelledby="<?php echo esc_attr($tab_filter_id); ?>"
            tabindex="0"
        >
            <div class="orbance-catalog-field">
                <label class="orbance-catalog-field-label" for="<?php echo esc_attr($search_id); ?>"><?php esc_html_e('Text search', 'orbance'); ?></label>
                <input type="search" id="<?php echo esc_attr($search_id); ?>" name="search" autocomplete="off" placeholder="<?php esc_attr_e('Event name …', 'orbance'); ?>" />
            </div>

            <?php if (!empty($filter_venues)) : ?>
                <div class="orbance-catalog-field">
                    <label class="orbance-catalog-field-label" for="<?php echo esc_attr($venue_id); ?>"><?php esc_html_e('Event venue', 'orbance'); ?></label>
                    <select id="<?php echo esc_attr($venue_id); ?>" name="venue">
                        <option value=""><?php esc_html_e('All venues', 'orbance'); ?></option>
                        <?php foreach ($filter_venues as $venue) : ?>
                            <?php
                            if (!is_array($venue) || empty($venue['id']) || empty($venue['name'])) {
                                continue;
                            }
                            ?>
                            <option value="<?php echo esc_attr((string) $venue['id']); ?>">
                                <?php echo esc_html((string) $venue['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <fieldset class="orbance-catalog-field">
                <legend class="orbance-catalog-field-label"><?php esc_html_e('Event date', 'orbance'); ?></legend>
                <div class="orbance-catalog-dates">
                    <div class="orbance-catalog-field">
                        <label class="orbance-catalog-field-hint" for="<?php echo esc_attr($date_from_id); ?>"><?php esc_html_e('From', 'orbance'); ?></label>
                        <span class="orbance-catalog-date-control">
                            <input type="date" id="<?php echo esc_attr($date_from_id); ?>" name="date_from" />
                        </span>
                    </div>
                    <div class="orbance-catalog-field">
                        <label class="orbance-catalog-field-hint" for="<?php echo esc_attr($date_to_id); ?>"><?php esc_html_e('To', 'orbance'); ?></label>
                        <span class="orbance-catalog-date-control">
                            <input type="date" id="<?php echo esc_attr($date_to_id); ?>" name="date_to" />
                        </span>
                    </div>
                </div>
            </fieldset>

            <?php if (!empty($filter_categories)) : ?>
                <div class="orbance-catalog-field">
                    <label class="orbance-catalog-field-label" for="<?php echo esc_attr($category_id); ?>"><?php esc_html_e('Category', 'orbance'); ?></label>
                    <select id="<?php echo esc_attr($category_id); ?>" name="category">
                        <option value=""><?php esc_html_e('All categories', 'orbance'); ?></option>
                        <?php foreach ($filter_categories as $category) : ?>
                            <?php
                            if (!is_array($category) || empty($category['key']) || empty($category['name'])) {
                                continue;
                            }
                            ?>
                            <option value="<?php echo esc_attr((string) $category['key']); ?>">
                                <?php echo esc_html((string) $category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php foreach ($filter_groups as $group) : ?>
                <?php
                if (!is_array($group) || empty($group['id']) || empty($group['tags']) || !is_array($group['tags'])) {
                    continue;
                }

                $group_id        = (string) $group['id'];
                $group_name      = isset($group['name']) ? (string) $group['name'] : $group_id;
                $mode            = isset($group['selection_mode']) ? (string) $group['selection_mode'] : 'multi';
                $group_id_slug   = sanitize_html_class($group_id);
                $tag_select_id   = $dialog_id . '-tag-' . $group_id_slug;
                $tag_label_id    = $dialog_id . '-tag-label-' . $group_id_slug;
                ?>
                <div class="orbance-catalog-field" data-tag-group="<?php echo esc_attr($group_id); ?>" data-selection="<?php echo esc_attr($mode); ?>">
                    <?php if ($mode === 'single') : ?>
                        <label class="orbance-catalog-field-label" for="<?php echo esc_attr($tag_select_id); ?>"><?php echo esc_html($group_name); ?></label>
                        <select id="<?php echo esc_attr($tag_select_id); ?>" name="tag_<?php echo esc_attr($group_id); ?>">
                            <option value=""><?php esc_html_e('All', 'orbance'); ?></option>
                            <?php foreach ($group['tags'] as $tag) : ?>
                                <?php
                                if (!is_array($tag) || empty($tag['id']) || empty($tag['name'])) {
                                    continue;
                                }
                                ?>
                                <option value="<?php echo esc_attr((string) $tag['id']); ?>">
                                    <?php echo esc_html((string) $tag['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else : ?>
                        <span class="orbance-catalog-field-label" id="<?php echo esc_attr($tag_label_id); ?>"><?php echo esc_html($group_name); ?></span>
                        <div class="orbance-catalog-tag-toggles" role="group" aria-labelledby="<?php echo esc_attr($tag_label_id); ?>">
                            <?php foreach ($group['tags'] as $tag) : ?>
                                <?php
                                if (!is_array($tag) || empty($tag['id']) || empty($tag['name'])) {
                                    continue;
                                }
                                ?>
                                <button
                                    type="button"
                                    class="orbance-catalog-tag-toggle"
                                    data-tag-id="<?php echo esc_attr((string) $tag['id']); ?>"
                                    aria-pressed="false"
                                >
                                    <?php echo esc_html((string) $tag['name']); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div
            class="orbance-catalog-dialog-panel"
            id="<?php echo esc_attr($panel_sort_id); ?>"
            data-panel="sort"
            role="tabpanel"
            aria-labelledby="<?php echo esc_attr($tab_sort_id); ?>"
            tabindex="0"
            hidden
        >
            <div class="orbance-catalog-sort" role="radiogroup" aria-label="<?php esc_attr_e('Sort order', 'orbance'); ?>">
                <button type="button" class="orbance-catalog-sort-option is-active" data-sort="date" role="radio" aria-checked="true">
                    <span class="orbance-catalog-sort-title"><?php esc_html_e('By date', 'orbance'); ?></span>
                    <span class="orbance-catalog-sort-hint"><?php esc_html_e('Earliest events first', 'orbance'); ?></span>
                </button>
                <button type="button" class="orbance-catalog-sort-option" data-sort="title" role="radio" aria-checked="false">
                    <span class="orbance-catalog-sort-title"><?php esc_html_e('Alphabetical', 'orbance'); ?></span>
                    <span class="orbance-catalog-sort-hint"><?php esc_html_e('By event name from A to Z', 'orbance'); ?></span>
                </button>
            </div>
        </div>

        <div class="orbance-catalog-dialog-footer">
            <button type="button" class="orbance-catalog-dialog-reset" data-orbance-filter-reset aria-label="<?php esc_attr_e('Reset', 'orbance'); ?>" title="<?php esc_attr_e('Reset', 'orbance'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                </svg>
            </button>
            <button type="button" class="orbance-catalog-dialog-apply" data-orbance-filter-apply>
                <?php esc_html_e('Apply', 'orbance'); ?>
            </button>
        </div>
    </form>
</dialog>
