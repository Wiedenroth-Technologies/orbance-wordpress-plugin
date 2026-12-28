/**
 * Accessibility helpers for Orbance booking embeds.
 * Shop embed.js injects the “Powered by Orbance” badge; add a new-tab hint when needed.
 */
(function () {
    'use strict';

    var HINT =
        (window.OrbanceEmbed &&
            window.OrbanceEmbed.i18n &&
            window.OrbanceEmbed.i18n.opensInNewTab) ||
        '(opens in a new tab)';

    function enhanceBadge(link) {
        if (!(link instanceof Element)) {
            return;
        }

        if (link.getAttribute('data-orbance-newtab-hint') === '1') {
            return;
        }

        var target = (link.getAttribute('target') || '').toLowerCase();

        if (target !== '_blank') {
            return;
        }

        if (link.querySelector('.screen-reader-text')) {
            link.setAttribute('data-orbance-newtab-hint', '1');
            return;
        }

        var hint = document.createElement('span');
        hint.className = 'screen-reader-text';
        hint.textContent = ' ' + HINT;
        link.appendChild(hint);
        link.setAttribute('data-orbance-newtab-hint', '1');

        if (!link.getAttribute('rel')) {
            link.setAttribute('rel', 'noopener noreferrer');
        }
    }

    function scan(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var links = scope.querySelectorAll(
            'a.orbance-badge[target="_blank"], .orbance-embed-badge-wrap a[target="_blank"]'
        );

        Array.prototype.forEach.call(links, enhanceBadge);
    }

    function observe() {
        if (typeof MutationObserver !== 'function') {
            return;
        }

        var observer = new MutationObserver(function (mutations) {
            for (var i = 0; i < mutations.length; i += 1) {
                var nodes = mutations[i].addedNodes;

                for (var j = 0; j < nodes.length; j += 1) {
                    var node = nodes[j];

                    if (!(node instanceof Element)) {
                        continue;
                    }

                    if (
                        node.matches &&
                        (node.matches('a.orbance-badge') ||
                            node.matches('.orbance-embed-badge-wrap'))
                    ) {
                        scan(node);
                    } else if (node.querySelector) {
                        scan(node);
                    }
                }
            }
        });

        observer.observe(document.documentElement, { childList: true, subtree: true });
    }

    function init() {
        scan(document);
        observe();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
