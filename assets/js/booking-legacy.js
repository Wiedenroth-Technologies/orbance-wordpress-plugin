(function () {
  'use strict';

  var config = window.OrbanceBookingLegacy || {};
  var legacyUrl = typeof config.legacyUrl === 'string' ? config.legacyUrl.trim() : '';
  var opened = false;

  function openLegacyTab() {
    if (opened || legacyUrl === '') {
      return;
    }

    opened = true;
    window.open(legacyUrl, '_blank', 'noopener,noreferrer');

    var status = document.getElementById('orbance-legacy-booking-status');
    if (status) {
      status.textContent =
        (config.i18n && config.i18n.opened) ||
        'The external form opened in a new tab.';
    }
  }

  var button = document.getElementById('orbance-legacy-booking-open');

  if (button) {
    button.addEventListener('click', openLegacyTab);
  }

  // Kein Auto-window.open: Pop-ups ohne Nutzergeste sind unzuverlässig und a11y-problematisch.
})();
