/**
 * Admin-Einstellungen: Farbfelder, Clear-Buttons und Entwickler-Zeilen.
 */
(function () {
    'use strict';

    function sync(pickerId, inputId) {
        var picker = document.getElementById(pickerId);
        var input = document.getElementById(inputId);
        if (!picker || !input) {
            return;
        }
        picker.addEventListener('input', function () {
            input.value = picker.value;
        });
        input.addEventListener('input', function () {
            if (/^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/.test(input.value)) {
                picker.value = input.value.length === 4
                    ? '#' + input.value[1] + input.value[1] + input.value[2] + input.value[2] + input.value[3] + input.value[3]
                    : input.value;
            }
        });
    }

    sync('events_primary_color_picker', 'events_primary_color');
    sync('events_secondary_color_picker', 'events_secondary_color');
    sync('legacy_form_card_bg_picker', 'legacy_form_card_bg');
    sync('legacy_form_page_bg_picker', 'legacy_form_page_bg');
    sync('legacy_form_text_color_picker', 'legacy_form_text_color');
    sync('legacy_form_button_text_picker', 'legacy_form_button_text');

    function bindClearColor(button) {
        var inputId = button.getAttribute('data-orbance-clear-color');
        var fallback = button.getAttribute('data-orbance-clear-fallback') || '#2563eb';
        var input = document.getElementById(inputId);
        var picker = document.getElementById(inputId + '_picker');
        if (!input) {
            return;
        }

        function syncClearState() {
            button.disabled = input.value.trim() === '';
        }

        button.addEventListener('click', function () {
            input.value = '';
            if (picker) {
                picker.value = fallback;
            }
            syncClearState();
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });

        input.addEventListener('input', syncClearState);
        if (picker) {
            picker.addEventListener('input', syncClearState);
        }
        syncClearState();
    }

    document.querySelectorAll('[data-orbance-clear-color]').forEach(bindClearColor);

    var devMode = document.getElementById('dev_mode');
    var devRows = document.querySelectorAll('.orbance-wt-dev-row');

    function syncDevRows() {
        var on = devMode && devMode.checked;
        devRows.forEach(function (row) {
            row.style.display = on ? '' : 'none';
        });
    }

    if (devMode) {
        devMode.addEventListener('change', syncDevRows);
        syncDevRows();
    }

    function bindDialog(dialog) {
        if (!dialog) {
            return;
        }

        function openDialog() {
            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', 'open');
            }
        }

        function closeDialog() {
            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        }

        document.querySelectorAll('[data-orbance-dialog-open="' + dialog.id + '"]').forEach(function (btn) {
            btn.addEventListener('click', openDialog);
        });

        dialog.querySelectorAll('[data-orbance-dialog-close]').forEach(function (btn) {
            btn.addEventListener('click', closeDialog);
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                closeDialog();
            }
        });
    }

    bindDialog(document.getElementById('orbance-font-sizes'));
    bindDialog(document.getElementById('orbance-legacy-settings'));
})();
