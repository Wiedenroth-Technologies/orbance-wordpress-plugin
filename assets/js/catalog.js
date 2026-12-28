(function () {
    'use strict';

    function emptyState() {
        return {
            search: '',
            venueId: '',
            categoryKey: '',
            dateFrom: '',
            dateTo: '',
            tagIdsByGroup: {},
            sort: 'date',
        };
    }

    function toDay(value) {
        if (!value) {
            return '';
        }

        var match = String(value).match(/(\d{4}-\d{2}-\d{2})/);

        return match ? match[1] : '';
    }

    function parseSessions(raw) {
        if (!raw) {
            return [];
        }

        try {
            var parsed = JSON.parse(raw);

            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    }

    function sessionOverlaps(sessions, dateFrom, dateTo) {
        if (!dateFrom && !dateTo) {
            return true;
        }

        if (!sessions.length) {
            return true;
        }

        for (var i = 0; i < sessions.length; i += 1) {
            var start = toDay(sessions[i].starts_at);
            var end = toDay(sessions[i].ends_at) || start;

            if (dateFrom && end && end < dateFrom) {
                continue;
            }

            if (dateTo && start && start > dateTo) {
                continue;
            }

            return true;
        }

        return false;
    }

    function cloneState(state) {
        return {
            search: state.search,
            venueId: state.venueId,
            categoryKey: state.categoryKey || '',
            dateFrom: state.dateFrom,
            dateTo: state.dateTo,
            tagIdsByGroup: JSON.parse(JSON.stringify(state.tagIdsByGroup || {})),
            sort: state.sort,
        };
    }

    function hasActiveFilters(state) {
        if (
            state.search ||
            state.venueId ||
            state.categoryKey ||
            state.dateFrom ||
            state.dateTo ||
            state.sort !== 'date'
        ) {
            return true;
        }

        var groups = state.tagIdsByGroup || {};

        for (var key in groups) {
            if (Object.prototype.hasOwnProperty.call(groups, key) && groups[key] && groups[key].length) {
                return true;
            }
        }

        return false;
    }

    function initFilterRoot(root) {
        var cards = root.querySelectorAll('.orbance-catalog-card[data-category]');
        var events = root.querySelectorAll('[data-orbance-filter-item]');
        var list = root.querySelector('[data-orbance-filter-list]');
        var emptyEl = root.querySelector('[data-orbance-filter-empty]');
        var heading = root.querySelector('.orbance-catalog-events-heading');
        var dialog = root.querySelector('.orbance-catalog-dialog');
        var form = root.querySelector('[data-orbance-filter-form]');
        var openBtn = root.querySelector('[data-orbance-filter-open]');
        var closeBtn = root.querySelector('[data-orbance-filter-close]');
        var resetBtn = root.querySelector('[data-orbance-filter-reset]');
        var dot = root.querySelector('.orbance-catalog-filter-dot');
        var tabs = root.querySelectorAll('.orbance-catalog-dialog-tab');
        var panels = root.querySelectorAll('.orbance-catalog-dialog-panel');
        var sortOptions = root.querySelectorAll('.orbance-catalog-sort-option');
        var statusEl = root.querySelector('[data-orbance-filter-status]');
        var applied = emptyState();
        var selectedCategory = '';
        var announceTimer = null;
        var hasAnnounced = false;

        function i18n() {
            return (window.OrbanceCatalog && window.OrbanceCatalog.i18n) || {};
        }

        function announceResults(visible) {
            if (!statusEl) {
                return;
            }

            var strings = i18n();
            var message;

            if (visible <= 0) {
                message = strings.noMatch || 'No events match these filters.';
            } else if (visible === 1) {
                message = strings.resultsOne || '1 event found.';
            } else {
                message = String(strings.resultsMany || '%d events found.').replace(
                    '%d',
                    String(visible)
                );
            }

            // Skip the initial paint so screen readers are not interrupted on page load.
            if (!hasAnnounced) {
                hasAnnounced = true;
                statusEl.textContent = '';
                return;
            }

            if (announceTimer) {
                window.clearTimeout(announceTimer);
            }

            // Clear then set so polite live regions re-announce identical counts.
            statusEl.textContent = '';
            announceTimer = window.setTimeout(function () {
                statusEl.textContent = message;
            }, 50);
        }

        function activateDialogTab(tab, options) {
            options = options || {};

            if (!tab) {
                return;
            }

            var name = tab.getAttribute('data-tab');

            Array.prototype.forEach.call(tabs, function (other) {
                var on = other === tab;
                other.classList.toggle('is-active', on);
                other.setAttribute('aria-selected', on ? 'true' : 'false');
                other.setAttribute('tabindex', on ? '0' : '-1');
            });

            Array.prototype.forEach.call(panels, function (panel) {
                var on = panel.getAttribute('data-panel') === name;
                panel.classList.toggle('is-active', on);
                panel.hidden = !on;
            });

            if (options.focusTab) {
                tab.focus();
            }
        }

        function dialogTabIndex(tab) {
            for (var i = 0; i < tabs.length; i += 1) {
                if (tabs[i] === tab) {
                    return i;
                }
            }

            return -1;
        }

        function onDialogTabKeydown(event) {
            var tab = event.currentTarget;
            var current = dialogTabIndex(tab);
            var next = current;

            if (current < 0) {
                return;
            }

            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                next = (current + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                next = (current - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                next = 0;
            } else if (event.key === 'End') {
                next = tabs.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            activateDialogTab(tabs[next], { focusTab: true });
        }

        function selectedCategoryKey() {
            var active = root.querySelector('.orbance-catalog-card[aria-pressed="true"]');

            return active ? active.getAttribute('data-category') || '' : '';
        }

        function readForm() {
            var state = emptyState();

            if (!form) {
                return state;
            }

            var search = form.querySelector('[name="search"]');
            var venue = form.querySelector('[name="venue"]');
            var category = form.querySelector('[name="category"]');
            var dateFrom = form.querySelector('[name="date_from"]');
            var dateTo = form.querySelector('[name="date_to"]');
            var sortActive = form.querySelector('.orbance-catalog-sort-option.is-active');

            state.search = search ? String(search.value || '').trim() : '';
            state.venueId = venue ? String(venue.value || '') : '';
            state.categoryKey = category ? String(category.value || '') : '';
            state.dateFrom = dateFrom ? String(dateFrom.value || '') : '';
            state.dateTo = dateTo ? String(dateTo.value || '') : '';
            state.sort = sortActive ? sortActive.getAttribute('data-sort') || 'date' : 'date';

            var groups = form.querySelectorAll('[data-tag-group]');

            Array.prototype.forEach.call(groups, function (group) {
                var id = group.getAttribute('data-tag-group');
                var mode = group.getAttribute('data-selection') || 'multi';
                var ids = [];

                if (!id) {
                    return;
                }

                if (mode === 'single') {
                    var select = group.querySelector('select');

                    if (select && select.value) {
                        ids.push(select.value);
                    }
                } else {
                    var pressed = group.querySelectorAll('.orbance-catalog-tag-toggle[aria-pressed="true"]');

                    Array.prototype.forEach.call(pressed, function (btn) {
                        var tagId = btn.getAttribute('data-tag-id');

                        if (tagId) {
                            ids.push(tagId);
                        }
                    });
                }

                if (ids.length) {
                    state.tagIdsByGroup[id] = ids;
                }
            });

            return state;
        }

        function writeForm(state) {
            if (!form) {
                return;
            }

            var search = form.querySelector('[name="search"]');
            var venue = form.querySelector('[name="venue"]');
            var category = form.querySelector('[name="category"]');
            var dateFrom = form.querySelector('[name="date_from"]');
            var dateTo = form.querySelector('[name="date_to"]');

            if (search) {
                search.value = state.search || '';
            }

            if (venue) {
                venue.value = state.venueId || '';
            }

            if (category) {
                category.value = state.categoryKey || '';
            }

            if (dateFrom) {
                dateFrom.value = state.dateFrom || '';
            }

            if (dateTo) {
                dateTo.value = state.dateTo || '';
            }

            Array.prototype.forEach.call(sortOptions, function (btn) {
                var on = btn.getAttribute('data-sort') === state.sort;
                btn.classList.toggle('is-active', on);
                btn.setAttribute('aria-checked', on ? 'true' : 'false');
            });

            var groups = form.querySelectorAll('[data-tag-group]');

            Array.prototype.forEach.call(groups, function (group) {
                var id = group.getAttribute('data-tag-group');
                var mode = group.getAttribute('data-selection') || 'multi';
                var ids = (state.tagIdsByGroup && id && state.tagIdsByGroup[id]) ? state.tagIdsByGroup[id] : [];

                if (mode === 'single') {
                    var select = group.querySelector('select');

                    if (select) {
                        select.value = ids[0] || '';
                    }

                    return;
                }

                var toggles = group.querySelectorAll('.orbance-catalog-tag-toggle');

                Array.prototype.forEach.call(toggles, function (btn) {
                    var on = ids.indexOf(btn.getAttribute('data-tag-id')) !== -1;
                    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
                    btn.classList.toggle('is-active', on);
                });
            });
        }

        function matchesEvent(el, state) {
            var category = selectedCategory || state.categoryKey || '';

            if (category && el.getAttribute('data-category') !== category) {
                return false;
            }

            if (state.search) {
                var title = (el.getAttribute('data-title') || '').toLowerCase();

                if (title.indexOf(state.search.toLowerCase()) === -1) {
                    return false;
                }
            }

            if (state.venueId && el.getAttribute('data-venue-id') !== state.venueId) {
                return false;
            }

            if (state.dateFrom || state.dateTo) {
                if (!sessionOverlaps(parseSessions(el.getAttribute('data-sessions')), state.dateFrom, state.dateTo)) {
                    return false;
                }
            }

            var eventTags = (el.getAttribute('data-tag-ids') || '').split(',').filter(Boolean);
            var groups = state.tagIdsByGroup || {};

            for (var key in groups) {
                if (!Object.prototype.hasOwnProperty.call(groups, key)) {
                    continue;
                }

                var wanted = groups[key] || [];

                if (!wanted.length) {
                    continue;
                }

                var hit = false;

                for (var i = 0; i < wanted.length; i += 1) {
                    if (eventTags.indexOf(wanted[i]) !== -1) {
                        hit = true;
                        break;
                    }
                }

                if (!hit) {
                    return false;
                }
            }

            return true;
        }

        function sortEvents(sort) {
            if (!list) {
                return;
            }

            var items = Array.prototype.slice.call(events);

            items.sort(function (a, b) {
                if (sort === 'title') {
                    var titleCmp = (a.getAttribute('data-title') || '').localeCompare(
                        b.getAttribute('data-title') || '',
                        undefined,
                        { sensitivity: 'base' }
                    );

                    if (titleCmp) {
                        return titleCmp;
                    }
                }

                return (a.getAttribute('data-starts') || '').localeCompare(b.getAttribute('data-starts') || '');
            });

            items.forEach(function (item) {
                list.appendChild(item);
            });
        }

        function updateHeading() {
            if (!heading) {
                return;
            }

            var active = root.querySelector('.orbance-catalog-card[aria-pressed="true"]');
            var categoryName = active ? (active.getAttribute('data-name') || '').trim() : '';
            var fallback = heading.getAttribute('data-default-title') || '';

            heading.textContent = categoryName || fallback;
        }

        function applyState(state) {
            applied = cloneState(state);
            selectedCategory = selectedCategoryKey();

            var visible = 0;

            Array.prototype.forEach.call(events, function (el) {
                var show = matchesEvent(el, applied);
                el.hidden = !show;

                if (show) {
                    visible += 1;
                }
            });

            sortEvents(applied.sort);

            if (emptyEl) {
                emptyEl.hidden = visible !== 0;
            }

            if (list) {
                list.hidden = visible === 0;
            }

            if (dot) {
                dot.hidden = !hasActiveFilters(applied);
            }

            updateHeading();
            announceResults(visible);
        }

        function openDialog() {
            if (!dialog) {
                return;
            }

            writeForm(applied);

            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', 'open');
            }
        }

        function closeDialog() {
            if (!dialog) {
                return;
            }

            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        }

        Array.prototype.forEach.call(cards, function (card) {
            card.addEventListener('click', function () {
                var already = card.getAttribute('aria-pressed') === 'true';

                Array.prototype.forEach.call(cards, function (other) {
                    other.setAttribute('aria-pressed', 'false');
                });

                if (!already) {
                    card.setAttribute('aria-pressed', 'true');
                }

                applyState(applied);
            });
        });

        Array.prototype.forEach.call(tabs, function (tab) {
            tab.addEventListener('click', function () {
                activateDialogTab(tab);
            });
            tab.addEventListener('keydown', onDialogTabKeydown);
        });

        Array.prototype.forEach.call(sortOptions, function (btn) {
            btn.addEventListener('click', function () {
                Array.prototype.forEach.call(sortOptions, function (other) {
                    var on = other === btn;
                    other.classList.toggle('is-active', on);
                    other.setAttribute('aria-checked', on ? 'true' : 'false');
                });
            });
        });

        if (form) {
            form.addEventListener('click', function (event) {
                var toggle = event.target.closest ? event.target.closest('.orbance-catalog-tag-toggle') : null;

                if (!toggle || !form.contains(toggle)) {
                    return;
                }

                var on = toggle.getAttribute('aria-pressed') !== 'true';
                toggle.setAttribute('aria-pressed', on ? 'true' : 'false');
                toggle.classList.toggle('is-active', on);
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                applyState(readForm());
                closeDialog();
            });
        }

        if (openBtn) {
            openBtn.addEventListener('click', openDialog);
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', closeDialog);
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                writeForm(emptyState());
                applyState(emptyState());
                closeDialog();
            });
        }

        var applyBtn = root.querySelector('[data-orbance-filter-apply]');

        if (applyBtn) {
            applyBtn.addEventListener('click', function () {
                applyState(readForm());
                closeDialog();
            });
        }

        if (dialog) {
            dialog.addEventListener('cancel', function () {
                writeForm(applied);
            });

            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    writeForm(applied);
                    closeDialog();
                }
            });
        }

        applyState(applied);
    }

    function init() {
        var roots = document.querySelectorAll('[data-orbance-filter-root]');

        Array.prototype.forEach.call(roots, initFilterRoot);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
