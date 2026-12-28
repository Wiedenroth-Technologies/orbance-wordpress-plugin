/**
 * Booking-Overlay: öffnet den Orbance-Ticket-Shop-Buchungsflow in einem Top-Level-Modal.
 * iframe und Badge kommen von embed.js (`data-orbance-embed`). Overlay bleibt nur das Modal.
 * Kommuniziert per postMessage (Breakout, Bestätigung, Scroll im Dialog).
 * WCAG: Escape, Fokus-Restore, Fokus-Trap, Hintergrund inert/aria-hidden.
 */
(function () {
    'use strict';

    var config = window.OrbanceBookingOverlay || {};
    var allowedOrigin = config.allowedOrigin || null;
    var overlayEl = null;
    var backdropEl = null;
    var dismissGlowEl = null;
    var dialogWrapEl = null;
    var dialogEl = null;
    var mountEl = null;
    var iframeEl = null;
    var closeInsideBtnEl = null;
    var closeCursorHintEl = null;
    var titleEl = null;
    var lastFocusedElement = null;
    var isOpen = false;
    var headerEl = null;
    var mountObserver = null;
    var boundOverlayMouseMove = null;
    var lastPointerX = 0;
    var lastPointerY = 0;
    /** @type {Array<{el: Element, ariaHidden: string|null}>} */
    var inertedBackground = [];

    function initPointerTracking() {
        lastPointerX = Math.round(window.innerWidth / 2);
        lastPointerY = Math.round(window.innerHeight / 2);

        document.addEventListener(
            'pointermove',
            function (event) {
                lastPointerX = event.clientX;
                lastPointerY = event.clientY;
            },
            { passive: true }
        );
    }

    initPointerTracking();

    function prefersReducedMotion() {
        return (
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        );
    }

    function getOverlayMaxHeight() {
        if (overlayEl) {
            var style = window.getComputedStyle(overlayEl);
            var pad =
                (parseFloat(style.paddingTop) || 0) + (parseFloat(style.paddingBottom) || 0);

            return Math.max(Math.floor(overlayEl.clientHeight - pad), 320);
        }

        return Math.max(window.innerHeight - 48, 320);
    }

    function getOverlayDefaultHeight() {
        return Math.min(Math.max(Math.floor(window.innerHeight * 0.5), 360), getOverlayMaxHeight());
    }

    function getDialogHeaderHeight() {
        if (!headerEl) {
            return 0;
        }

        return Math.ceil(headerEl.getBoundingClientRect().height);
    }

    function resetDialogHeight() {
        if (!dialogEl) {
            return;
        }

        dialogEl.style.height = getOverlayDefaultHeight() + 'px';
        setFrameWrapScroll(false);
    }

    function getIframe() {
        iframeEl = mountEl ? mountEl.querySelector('iframe') : null;

        return iframeEl;
    }

    var frameLoaderEl = null;
    var iframeLoadBound = false;

    function getLoadingLabel() {
        return config.loadingLabel || 'Loading…';
    }

    function showFrameLoader() {
        var wrap = mountEl && mountEl.parentElement;

        if (!wrap) {
            return;
        }

        hideFrameLoader();
        iframeLoadBound = false;
        frameLoaderEl = document.createElement('div');
        frameLoaderEl.className = 'orbance-booking-overlay__loader orbance-loading';
        frameLoaderEl.setAttribute('role', 'status');
        frameLoaderEl.setAttribute('aria-live', 'polite');
        frameLoaderEl.innerHTML = '<span class="orbance-spinner" aria-hidden="true"></span>';
        var text = document.createElement('span');
        text.className = 'orbance-loading-text';
        text.textContent = getLoadingLabel();
        frameLoaderEl.appendChild(text);
        wrap.insertBefore(frameLoaderEl, mountEl);
        wrap.classList.add('orbance-booking-overlay__frame-wrap--loading');
    }

    function hideFrameLoader() {
        var wrap = mountEl && mountEl.parentElement;

        if (frameLoaderEl && frameLoaderEl.parentNode) {
            frameLoaderEl.parentNode.removeChild(frameLoaderEl);
        }

        frameLoaderEl = null;

        if (wrap) {
            wrap.classList.remove('orbance-booking-overlay__frame-wrap--loading');
        }
    }

    function bindIframeLoadOnce() {
        var frame = getIframe();

        if (!frame || iframeLoadBound) {
            return;
        }

        iframeLoadBound = true;
        frame.addEventListener(
            'load',
            function onFrameLoad() {
                frame.removeEventListener('load', onFrameLoad);
                hideFrameLoader();
            }
        );
    }

    function setFrameWrapScroll(canScroll) {
        var frameWrap = mountEl && mountEl.parentElement;

        if (!frameWrap) {
            return;
        }

        if (canScroll) {
            frameWrap.classList.add('orbance-booking-overlay__frame-wrap--scroll');
        } else {
            frameWrap.classList.remove('orbance-booking-overlay__frame-wrap--scroll');
        }
    }

    function getBadgeHeight() {
        if (!mountEl) {
            return 0;
        }

        var badge = mountEl.querySelector('.orbance-embed-badge-wrap');

        if (!badge || badge.hasAttribute('hidden')) {
            return 0;
        }

        var style = window.getComputedStyle(badge);

        if (style.display === 'none' || style.visibility === 'hidden') {
            return 0;
        }

        var height = Math.ceil(badge.getBoundingClientRect().height);
        var margin =
            (parseFloat(style.marginTop) || 0) + (parseFloat(style.marginBottom) || 0);

        return height > 0 ? height + Math.ceil(margin) : 0;
    }

    function getMountContentHeight() {
        var frame = getIframe();
        var frameHeight = 0;

        if (frame) {
            frameHeight = Math.ceil(frame.offsetHeight || frame.getBoundingClientRect().height);
        }

        var badgeHeight = getBadgeHeight();

        if (frameHeight > 0) {
            return frameHeight + badgeHeight;
        }

        if (!mountEl) {
            return 0;
        }

        return Math.ceil(Math.max(mountEl.scrollHeight, mountEl.getBoundingClientRect().height));
    }

    function observeMountForHeight() {
        if (!mountEl || typeof MutationObserver !== 'function') {
            return;
        }

        if (mountObserver) {
            mountObserver.disconnect();
        }

        mountObserver = new MutationObserver(function () {
            window.requestAnimationFrame(applyContentHeight);
            bindIframeLoadOnce();
        });

        mountObserver.observe(mountEl, { childList: true, subtree: true });
    }

    function applyContentHeight() {
        if (!dialogEl || !isOpen || !mountEl) {
            return;
        }

        var value = getMountContentHeight();

        if (!value || value <= 0) {
            return;
        }

        var headerHeight = getDialogHeaderHeight();
        var frameWrap = mountEl.parentElement;
        var framePad = 0;

        if (frameWrap) {
            var frameStyle = window.getComputedStyle(frameWrap);
            framePad =
                (parseFloat(frameStyle.paddingTop) || 0) +
                (parseFloat(frameStyle.paddingBottom) || 0);
        }

        var slack = 8;
        var totalHeight = value + headerHeight + framePad + slack;
        var maxHeight = getOverlayMaxHeight();
        var previousHeight = dialogEl.getBoundingClientRect().height;
        var nextHeight = Math.min(Math.max(totalHeight, 280), maxHeight);
        var needsScroll = totalHeight > maxHeight + 1;

        setFrameWrapScroll(needsScroll);

        if (Math.abs(nextHeight - previousHeight) <= 2) {
            return;
        }

        dialogEl.style.height = nextHeight + 'px';
    }

    function isPointerOutsideDialog(clientX, clientY) {
        if (!dialogEl) {
            return false;
        }

        var rect = dialogEl.getBoundingClientRect();

        return (
            clientX < rect.left ||
            clientX > rect.right ||
            clientY < rect.top ||
            clientY > rect.bottom
        );
    }

    function usesCursorDismissHint() {
        return !window.matchMedia('(pointer: coarse)').matches;
    }

    function updateBackdropDismissGlow(clientX, clientY) {
        if (!dismissGlowEl) {
            return;
        }

        dismissGlowEl.style.setProperty('--orbance-dismiss-x', clientX + 'px');
        dismissGlowEl.style.setProperty('--orbance-dismiss-y', clientY + 'px');
    }

    function resetBackdropDismissGlow() {
        if (!dismissGlowEl) {
            return;
        }

        dismissGlowEl.style.removeProperty('--orbance-dismiss-x');
        dismissGlowEl.style.removeProperty('--orbance-dismiss-y');
    }

    function hideCursorDismissHint() {
        if (!overlayEl) {
            return;
        }

        overlayEl.classList.remove('orbance-booking-overlay--dismiss-ready');
        resetBackdropDismissGlow();

        if (closeCursorHintEl) {
            closeCursorHintEl.hidden = true;
        }
    }

    function clearDismissPresentation() {
        if (overlayEl) {
            overlayEl.classList.remove('orbance-booking-overlay--dismiss-ready');
        }

        resetBackdropDismissGlow();
        hideCursorDismissHint();
    }

    function syncCursorDismissHint(clientX, clientY) {
        if (!isOpen || !overlayEl || !usesCursorDismissHint()) {
            return;
        }

        updateBackdropDismissGlow(clientX, clientY);

        if (!isPointerOutsideDialog(clientX, clientY)) {
            hideCursorDismissHint();

            return;
        }

        overlayEl.classList.add('orbance-booking-overlay--dismiss-ready');

        if (closeCursorHintEl) {
            closeCursorHintEl.hidden = false;
            closeCursorHintEl.style.left = clientX + 'px';
            closeCursorHintEl.style.top = clientY + 'px';
        }
    }

    function onDocumentPointerMove(event) {
        syncCursorDismissHint(event.clientX, event.clientY);
    }

    function bindOverlayPointerTracking() {
        if (boundOverlayMouseMove) {
            return;
        }

        boundOverlayMouseMove = onDocumentPointerMove;
        document.addEventListener('pointermove', boundOverlayMouseMove, { passive: true });
    }

    function unbindOverlayPointerTracking() {
        if (!boundOverlayMouseMove) {
            return;
        }

        document.removeEventListener('pointermove', boundOverlayMouseMove);
        boundOverlayMouseMove = null;
        clearDismissPresentation();
    }

    function getCloseIconMarkup(size) {
        return (
            '<svg class="orbance-booking-overlay__close-icon" viewBox="0 0 24 24" width="' +
            size +
            '" height="' +
            size +
            '" aria-hidden="true" focusable="false">' +
            '<path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"></path>' +
            '</svg>'
        );
    }

    function getFocusableInDialog() {
        if (!dialogEl) {
            return [];
        }

        var nodes = [];

        if (closeInsideBtnEl && !closeInsideBtnEl.disabled) {
            nodes.push(closeInsideBtnEl);
        }

        var frame = getIframe();

        if (frame && !frame.hasAttribute('hidden')) {
            nodes.push(frame);
        }

        return nodes;
    }

    function trapFocus(event) {
        if (!isOpen || event.key !== 'Tab' || !dialogEl) {
            return;
        }

        var focusable = getFocusableInDialog();

        if (!focusable.length) {
            event.preventDefault();
            return;
        }

        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        var active = document.activeElement;

        // Fokus liegt im iframe-Dokument: aus dem Host nicht steuerbar — Tab aus dem Frame
        // landet wieder auf dem Close-Button (Shift+Tab) bzw. bleibt im Frame.
        var frame = getIframe();

        if (active === frame || (frame && frame.contains && frame.contains(active))) {
            if (event.shiftKey) {
                event.preventDefault();
                first.focus();
            }
            return;
        }

        if (event.shiftKey) {
            if (active === first || !dialogEl.contains(active)) {
                event.preventDefault();
                last.focus();
            }
            return;
        }

        if (active === last || !dialogEl.contains(active)) {
            event.preventDefault();
            first.focus();
        }
    }

    function setBackgroundInert(enable) {
        var i;
        var child;
        var previous;

        if (!enable) {
            for (i = 0; i < inertedBackground.length; i++) {
                previous = inertedBackground[i];
                if ('inert' in previous.el) {
                    previous.el.inert = false;
                }
                if (previous.ariaHidden === null) {
                    previous.el.removeAttribute('aria-hidden');
                } else {
                    previous.el.setAttribute('aria-hidden', previous.ariaHidden);
                }
            }
            inertedBackground = [];
            return;
        }

        inertedBackground = [];

        for (i = 0; i < document.body.children.length; i++) {
            child = document.body.children[i];
            if (child === overlayEl) {
                continue;
            }
            inertedBackground.push({
                el: child,
                ariaHidden: child.getAttribute('aria-hidden'),
            });
            if ('inert' in child) {
                child.inert = true;
            }
            child.setAttribute('aria-hidden', 'true');
        }
    }

    function getOverlay() {
        if (overlayEl) {
            return overlayEl;
        }

        overlayEl = document.createElement('div');
        overlayEl.className = 'orbance-booking-overlay';
        overlayEl.setAttribute('role', 'presentation');
        overlayEl.hidden = true;

        backdropEl = document.createElement('div');
        backdropEl.className = 'orbance-booking-overlay__backdrop';
        backdropEl.setAttribute('aria-hidden', 'true');
        backdropEl.addEventListener('click', function () {
            close();
        });

        dismissGlowEl = document.createElement('div');
        dismissGlowEl.className = 'orbance-booking-overlay__dismiss-glow';
        dismissGlowEl.setAttribute('aria-hidden', 'true');

        closeCursorHintEl = document.createElement('div');
        closeCursorHintEl.className = 'orbance-booking-overlay__close-cursor';
        closeCursorHintEl.setAttribute('aria-hidden', 'true');
        closeCursorHintEl.innerHTML = getCloseIconMarkup(22);
        closeCursorHintEl.hidden = true;

        dialogWrapEl = document.createElement('div');
        dialogWrapEl.className = 'orbance-booking-overlay__dialog-wrap';

        dialogEl = document.createElement('div');
        dialogEl.className = 'orbance-booking-overlay__dialog';
        dialogEl.setAttribute('role', 'dialog');
        dialogEl.setAttribute('aria-modal', 'true');

        var header = document.createElement('div');
        header.className = 'orbance-booking-overlay__header';

        titleEl = document.createElement('h2');
        titleEl.className = 'orbance-booking-overlay__title';
        titleEl.id = 'orbance-booking-overlay-title';

        closeInsideBtnEl = document.createElement('button');
        closeInsideBtnEl.type = 'button';
        closeInsideBtnEl.className = 'orbance-booking-overlay__close';
        closeInsideBtnEl.setAttribute('aria-label', config.closeLabel || 'Close');
        closeInsideBtnEl.innerHTML = getCloseIconMarkup(18);
        closeInsideBtnEl.addEventListener('click', function () {
            close();
        });

        header.appendChild(titleEl);
        header.appendChild(closeInsideBtnEl);
        headerEl = header;

        var frameWrap = document.createElement('div');
        frameWrap.className = 'orbance-booking-overlay__frame-wrap';

        mountEl = document.createElement('div');
        mountEl.className = 'orbance-booking-overlay__embed';
        mountEl.setAttribute('data-orbance-embed', '');
        mountEl.setAttribute('data-orbance-embed-host', 'overlay');
        mountEl.setAttribute('data-orbance-keep-focus', '0');
        mountEl.setAttribute('data-title', config.defaultTitle || 'Booking');
        mountEl.setAttribute(
            'data-locale',
            (document.documentElement.lang || '').toLowerCase().indexOf('en') === 0 ? 'en' : 'de'
        );

        frameWrap.appendChild(mountEl);
        dialogEl.appendChild(header);
        dialogEl.appendChild(frameWrap);
        dialogWrapEl.appendChild(dialogEl);
        overlayEl.appendChild(backdropEl);
        overlayEl.appendChild(dismissGlowEl);
        overlayEl.appendChild(dialogWrapEl);
        overlayEl.appendChild(closeCursorHintEl);
        document.body.appendChild(overlayEl);

        dialogEl.setAttribute('aria-labelledby', titleEl.id);

        return overlayEl;
    }

    function setTitle(title) {
        var value = title || config.defaultTitle || 'Booking';

        if (titleEl) {
            titleEl.textContent = value;
        }

        if (mountEl) {
            mountEl.setAttribute('data-title', value);
        }

        var frame = getIframe();

        if (frame) {
            frame.setAttribute('title', value);
        }
    }

    function setIframeUrl(url) {
        if (!mountEl || !url) {
            return;
        }

        mountEl.setAttribute('data-src', url);
        mountEl.removeAttribute('data-orbance-embed-ready');
        mountEl.innerHTML = '';

        if (
            window.OrbanceEmbedRuntime &&
            typeof window.OrbanceEmbedRuntime.prepareMount === 'function'
        ) {
            window.OrbanceEmbedRuntime.prepareMount(mountEl);
        }

        getIframe();
    }

    function isV1Booking(url, trigger) {
        if (trigger && trigger.getAttribute('data-form-version') === 'v1') {
            return true;
        }

        return typeof url === 'string' && url.indexOf('/external/event/') !== -1;
    }

    function applyFormVersion(isV1) {
        if (overlayEl) {
            overlayEl.classList.toggle('orbance-booking-overlay--v1', !!isV1);
        }

        if (!mountEl) {
            return;
        }

        mountEl.classList.toggle('orbance-embed--v1', !!isV1);

        if (isV1) {
            mountEl.setAttribute('data-form-version', 'v1');
        } else {
            mountEl.removeAttribute('data-form-version');
        }
    }

    function open(options) {
        options = options || {};
        var iframeUrl = options.iframeUrl || config.iframeUrl || '';

        if (!iframeUrl) {
            return false;
        }

        getOverlay();
        lastFocusedElement = document.activeElement;
        applyFormVersion(isV1Booking(iframeUrl, options.trigger || null));
        setTitle(options.title || config.title || config.defaultTitle);
        setIframeUrl(iframeUrl);
        showFrameLoader();
        bindIframeLoadOnce();
        resetDialogHeight();
        observeMountForHeight();

        overlayEl.hidden = false;
        document.body.classList.add('orbance-booking-overlay-open');
        isOpen = true;
        setBackgroundInert(true);
        bindOverlayPointerTracking();

        window.requestAnimationFrame(function () {
            if (closeInsideBtnEl) {
                closeInsideBtnEl.focus();
            }
        });

        return true;
    }

    function close() {
        if (!overlayEl || !isOpen) {
            return;
        }

        unbindOverlayPointerTracking();
        setBackgroundInert(false);

        if (mountObserver) {
            mountObserver.disconnect();
            mountObserver = null;
        }

        overlayEl.hidden = true;
        document.body.classList.remove('orbance-booking-overlay-open');
        isOpen = false;

        if (mountEl) {
            mountEl.removeAttribute('data-src');
            mountEl.removeAttribute('data-orbance-embed-ready');
            mountEl.innerHTML = '';
        }

        hideFrameLoader();
        iframeLoadBound = false;
        iframeEl = null;

        if (dialogEl) {
            dialogEl.style.height = '';
        }

        if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
            lastFocusedElement.focus();
        }
    }

    function cleanQueryParam(paramName) {
        var pageParams = new URLSearchParams(window.location.search);

        if (!pageParams.has(paramName)) {
            return null;
        }

        var value = pageParams.get(paramName);
        pageParams.delete(paramName);

        var query = pageParams.toString();
        var clean =
            window.location.pathname +
            (query ? '?' + query : '') +
            window.location.hash;

        window.history.replaceState({}, '', clean);

        return value;
    }

    function handleAutoOpenFromQuery() {
        var confirmationUrl = cleanQueryParam('orbance_frame');

        if (confirmationUrl) {
            open({
                iframeUrl: confirmationUrl,
                title: config.confirmationTitle || config.title,
            });

            return;
        }

        if (config.autoOpen && config.iframeUrl) {
            open({
                iframeUrl: config.iframeUrl,
                title: config.title,
            });
        }
    }

    function scrollDialogIntoView(block) {
        if (!dialogWrapEl || typeof dialogWrapEl.scrollIntoView !== 'function') {
            return;
        }

        dialogWrapEl.scrollIntoView({
            block: block === 'center' ? 'center' : 'start',
            inline: 'nearest',
            behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        });
    }

    function onKeyDown(event) {
        if (!isOpen) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        trapFocus(event);
    }

    function onMessage(event) {
        if (allowedOrigin && event.origin !== allowedOrigin) {
            return;
        }

        var data = event.data;

        if (!data || typeof data !== 'object') {
            return;
        }

        if (data.type === 'orbance_booking_complete' && data.confirmationUrl) {
            setIframeUrl(data.confirmationUrl);
            setTitle(config.confirmationTitle || config.title);

            return;
        }

        if (data.type === 'orbance_checkout_breakout' && data.checkoutUrl) {
            window.location.assign(data.checkoutUrl);

            return;
        }

        if (data.type === 'orbance_embed_scroll_center') {
            scrollDialogIntoView('center');

            return;
        }

        if (data.type === 'orbance_embed_scroll' && (data.block === 'start' || data.block === 'center')) {
            scrollDialogIntoView(data.block);

            return;
        }

        if (data.type === 'resize' && typeof data.height !== 'undefined') {
            var frame = getIframe();

            if (frame && event.source === frame.contentWindow) {
                window.requestAnimationFrame(applyContentHeight);
            }
        }
    }

    function onWindowResize() {
        if (!isOpen || !dialogEl) {
            return;
        }

        applyContentHeight();
    }

    function openFromTrigger(trigger) {
        open({
            iframeUrl: trigger.getAttribute('data-iframe-url') || config.iframeUrl || '',
            title: trigger.getAttribute('data-booking-title') || config.title,
            trigger: trigger,
        });
    }

    function bindTriggers() {
        document.addEventListener('click', function (event) {
            var target = event.target;

            if (!(target instanceof Element)) {
                return;
            }

            var trigger = target.closest('[data-orbance-booking-open]');

            if (!trigger) {
                return;
            }

            event.preventDefault();
            openFromTrigger(trigger);
        });

        // Space auf Links öffnet sonst die Seite — Dialog-Trigger wie Buttons behandeln.
        document.addEventListener('keydown', function (event) {
            if (event.key !== ' ' && event.key !== 'Spacebar') {
                return;
            }

            var target = event.target;

            if (!(target instanceof Element)) {
                return;
            }

            var trigger = target.closest('[data-orbance-booking-open]');

            if (!trigger || trigger.tagName !== 'A') {
                return;
            }

            event.preventDefault();
            openFromTrigger(trigger);
        });
    }

    document.addEventListener('keydown', onKeyDown);
    window.addEventListener('message', onMessage);
    window.addEventListener('resize', onWindowResize);
    bindTriggers();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', handleAutoOpenFromQuery);
    } else {
        handleAutoOpenFromQuery();
    }

    window.OrbanceBookingOverlay = {
        open: open,
        close: close,
        setIframeUrl: setIframeUrl,
        allowedOrigin: allowedOrigin,
        autoOpen: config.autoOpen,
        iframeUrl: config.iframeUrl,
        title: config.title,
    };
})();
