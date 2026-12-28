/**
 * Datenschutz-Admin: Textbaustein in die Zwischenablage kopieren.
 */
(function () {
    'use strict';

    var i18n = window.orbanceAdminPrivacy || {};
    var copyBtn = document.getElementById('orbance-privacy-copy');
    var htmlEl = document.getElementById('orbance-privacy-template');
    var plainEl = document.getElementById('orbance-privacy-template-plain');
    var status = document.getElementById('orbance-privacy-copy-status');

    if (!copyBtn || !htmlEl || !plainEl) {
        return;
    }

    copyBtn.addEventListener('click', function () {
        var html = htmlEl.innerHTML;
        var plain = plainEl.value;
        var copied = false;

        function showStatus(success) {
            if (!status) {
                return;
            }

            status.hidden = !success;
            status.textContent = success
                ? (i18n.copied || '')
                : (i18n.failed || '');
        }

        function fallbackCopy() {
            plainEl.hidden = false;
            plainEl.style.position = 'fixed';
            plainEl.style.left = '-9999px';
            plainEl.focus();
            plainEl.select();

            try {
                copied = document.execCommand('copy');
            } catch (error) {
                copied = false;
            }

            plainEl.hidden = true;
            showStatus(copied);
        }

        if (navigator.clipboard && window.ClipboardItem && window.isSecureContext) {
            var htmlBlob = new Blob([html], { type: 'text/html' });
            var textBlob = new Blob([plain], { type: 'text/plain' });

            navigator.clipboard.write([
                new ClipboardItem({
                    'text/html': htmlBlob,
                    'text/plain': textBlob
                })
            ]).then(function () {
                copied = true;
                showStatus(true);
            }).catch(function () {
                fallbackCopy();
            });
            return;
        }

        fallbackCopy();
    });
})();
