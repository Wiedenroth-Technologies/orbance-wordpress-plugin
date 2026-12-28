/**
 * Empfängt Höhen-Updates vom eingebetteten Orbance-Shop und passt iframes an.
 * Gegenstück zu shop/src/hooks/use-iframe-embed-resize.ts ({ type: 'resize', height }).
 */
(function () {
  'use strict';

  var frames = document.querySelectorAll('.orbance-embed-iframe');
  var TOP_EDGE_GAP_PX = 80;

  if (!frames.length) {
    return;
  }

  var allowedOrigin =
    window.OrbanceEmbed && window.OrbanceEmbed.allowedOrigin
      ? window.OrbanceEmbed.allowedOrigin
      : null;
  var allowedOrigins =
    window.OrbanceEmbed && Array.isArray(window.OrbanceEmbed.allowedOrigins)
      ? window.OrbanceEmbed.allowedOrigins
      : [];

  function originFromUrl(url) {
    if (!url) {
      return '';
    }

    try {
      return new URL(url, window.location.href).origin;
    } catch (error) {
      return '';
    }
  }

  function isAllowedMessageOrigin(origin, frame) {
    if (!origin) {
      return false;
    }

    if (allowedOrigin && origin === allowedOrigin) {
      return true;
    }

    if (allowedOrigins.indexOf(origin) !== -1) {
      return true;
    }

    var frameOrigin = originFromUrl(frame.getAttribute('src') || frame.src || '');

    return frameOrigin !== '' && origin === frameOrigin;
  }

  function isShortcodeFrame(frame) {
    return !!frame.closest('.orbance-booking-shortcode');
  }

  function isContentSizedFrame(frame) {
    return isShortcodeFrame(frame) || !!frame.closest('.orbance-booking-page-embed');
  }

  function getFrameChromeHeight(frame) {
    var style = window.getComputedStyle(frame);
    var borderTop = parseFloat(style.borderTopWidth) || 0;
    var borderBottom = parseFloat(style.borderBottomWidth) || 0;

    return borderTop + borderBottom;
  }

  function getViewportMinHeight(frame) {
    var rect = frame.getBoundingClientRect();
    var top = rect.top > 0 ? rect.top : 0;
    var footer =
      document.querySelector('footer') ||
      document.getElementById('colophon') ||
      document.querySelector('.site-footer');

    var footerHeight = 0;

    if (footer) {
      footerHeight = footer.getBoundingClientRect().height;
    }

    return Math.max(window.innerHeight - top - footerHeight, 320);
  }

  function syncMinHeightVar(frame) {
    if (isContentSizedFrame(frame)) {
      return;
    }

    document.documentElement.style.setProperty(
      '--orbance-embed-min-height',
      getViewportMinHeight(frame) + 'px'
    );
  }

  function prefersReducedMotion() {
    return (
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
  }

  function shouldKeepFocus(frame) {
    var attr = frame.getAttribute('data-orbance-keep-focus');

    if (attr === '0' || attr === 'false') {
      return false;
    }

    var src = frame.getAttribute('src') || frame.src || '';

    if (!src) {
      return true;
    }

    try {
      var param = new URL(src, window.location.href).searchParams.get('keep_focus');
      return param !== '0' && param !== 'false';
    } catch (error) {
      return true;
    }
  }

  function applyTopEdgeGap(frame) {
    frame.style.scrollMarginTop = TOP_EDGE_GAP_PX + 'px';
  }

  function markFrameKeepFocusArmed(frame) {
    frame._orbanceKeepFocusArmed = true;
  }

  function canKeepFocusOnResize(frame) {
    return !!frame._orbanceKeepFocusArmed;
  }

  function scrollFrameIntoView(frame, block) {
    if (!frame || !shouldKeepFocus(frame)) {
      return;
    }

    applyTopEdgeGap(frame);

    if (block === 'center' && typeof frame.scrollIntoView === 'function') {
      frame.scrollIntoView({
        block: 'center',
        inline: 'nearest',
        behavior: prefersReducedMotion() ? 'auto' : 'smooth',
      });
      return;
    }

    var top = window.scrollY + frame.getBoundingClientRect().top - TOP_EDGE_GAP_PX;

    window.scrollTo({
      top: Math.max(0, top),
      behavior: prefersReducedMotion() ? 'auto' : 'smooth',
    });
  }

  /**
   * v1-Shop misst oft die 100%-iframe-Fläche + Puffer. Ohne Bremse wächst
   * das Host-iframe endlos. Friert nach schneller, monotoner Zunahme ein.
   */
  function isRunawayHeightGrowth(frame, totalHeight) {
    var now = Date.now();
    var history = frame._orbanceHeightHistory;

    if (!history) {
      history = [];
      frame._orbanceHeightHistory = history;
    }

    if (frame._orbanceResizeFrozen) {
      if (totalHeight + 24 < frame._orbanceFrozenAt) {
        frame._orbanceResizeFrozen = false;
        history.length = 0;
        return false;
      }

      return true;
    }

    history.push({ t: now, h: totalHeight });

    while (history.length && now - history[0].t > 2000) {
      history.shift();
    }

    if (history.length < 4) {
      return false;
    }

    var index;

    for (index = 1; index < history.length; index += 1) {
      if (history[index].h + 1 < history[index - 1].h) {
        return false;
      }
    }

    if (history[history.length - 1].h - history[0].h < 160) {
      return false;
    }

    frame._orbanceResizeFrozen = true;
    frame._orbanceFrozenAt = history[0].h;

    return true;
  }

  function applyHeight(frame, height) {
    var value = parseInt(height, 10);

    if (isNaN(value) || value <= 0) {
      return;
    }

    var chrome = getFrameChromeHeight(frame);
    var totalHeight = value + chrome;
    var previousHeight = frame.getBoundingClientRect().height;

    if (isContentSizedFrame(frame)) {
      if (Math.abs(totalHeight - previousHeight) <= 2) {
        return;
      }

      if (isRunawayHeightGrowth(frame, totalHeight)) {
        if (frame._orbanceFrozenAt && Math.abs(previousHeight - frame._orbanceFrozenAt) > 2) {
          frame.style.height = frame._orbanceFrozenAt + 'px';
          frame.style.minHeight = frame._orbanceFrozenAt + 'px';
          frame.style.overflow = 'hidden';
        }

        return;
      }

      frame.style.height = totalHeight + 'px';
      frame.style.minHeight = totalHeight + 'px';
      frame.style.overflow = 'hidden';

      if (totalHeight < previousHeight - 24 && canKeepFocusOnResize(frame)) {
        scrollFrameIntoView(frame, 'start');
      }

      return;
    }

    var minHeight = getViewportMinHeight(frame);
    var nextHeight = Math.max(totalHeight, minHeight);

    if (Math.abs(nextHeight - previousHeight) <= 2) {
      return;
    }

    frame.style.height = nextHeight + 'px';
    frame.style.overflow = 'hidden';

    if (nextHeight < previousHeight - 24 && canKeepFocusOnResize(frame)) {
      scrollFrameIntoView(frame, 'start');
    }
  }

  function setFrameConfirmationUrl(url) {
    frames.forEach(function (frame) {
      frame.src = url;
      syncMinHeightVar(frame);
    });
  }

  function applyOrbanceFrameFromQuery() {
    var pageParams = new URLSearchParams(window.location.search);
    var orbanceFrame = pageParams.get('orbance_frame');

    if (!orbanceFrame) {
      return;
    }

    setFrameConfirmationUrl(orbanceFrame);

    pageParams.delete('orbance_frame');
    var query = pageParams.toString();
    var clean =
      window.location.pathname +
      (query ? '?' + query : '') +
      window.location.hash;

    window.history.replaceState({}, '', clean);
  }

  frames.forEach(function (frame) {
    applyTopEdgeGap(frame);
    syncMinHeightVar(frame);
  });

  applyOrbanceFrameFromQuery();

  window.addEventListener('resize', function () {
    frames.forEach(function (frame) {
      syncMinHeightVar(frame);
    });
  });

  window.addEventListener('load', function () {
    frames.forEach(function (frame) {
      syncMinHeightVar(frame);
    });
  });

  window.addEventListener('message', function (event) {

    var data = event.data;

    if (!data || typeof data !== 'object') {
      return;
    }

    var fromAllowedFrame = false;

    frames.forEach(function (frame) {
      if (event.source === frame.contentWindow && isAllowedMessageOrigin(event.origin, frame)) {
        fromAllowedFrame = true;
      }
    });

    if (!fromAllowedFrame) {
      return;
    }

    if (data.type === 'orbance_booking_complete' && data.confirmationUrl) {
      setFrameConfirmationUrl(data.confirmationUrl);
      return;
    }

    if (data.type === 'orbance_checkout_breakout' && data.checkoutUrl) {
      window.location.assign(data.checkoutUrl);
      return;
    }

    if (data.type === 'orbance_embed_interacted') {
      frames.forEach(function (frame) {
        if (event.source === frame.contentWindow && isAllowedMessageOrigin(event.origin, frame)) {
          markFrameKeepFocusArmed(frame);
        }
      });
      return;
    }

    if (data.type === 'orbance_embed_scroll_center') {
      frames.forEach(function (frame) {
        if (event.source === frame.contentWindow && isAllowedMessageOrigin(event.origin, frame)) {
          markFrameKeepFocusArmed(frame);
          scrollFrameIntoView(frame, 'center');
        }
      });
      return;
    }

    if (data.type === 'orbance_embed_scroll' && (data.block === 'start' || data.block === 'center')) {
      frames.forEach(function (frame) {
        if (event.source === frame.contentWindow && isAllowedMessageOrigin(event.origin, frame)) {
          markFrameKeepFocusArmed(frame);
          scrollFrameIntoView(frame, data.block);
        }
      });
      return;
    }

    if (data.type === 'resize' && typeof data.height !== 'undefined') {
      frames.forEach(function (frame) {
        if (event.source === frame.contentWindow && isAllowedMessageOrigin(event.origin, frame)) {
          applyHeight(frame, data.height);
        }
      });
    }
  });
})();
