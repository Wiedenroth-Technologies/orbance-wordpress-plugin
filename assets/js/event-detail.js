(function () {
  'use strict';

  var mapEl = document.querySelector('.orbance-map--venue-inline, .orbance-map--venue');

  if (!mapEl || typeof L === 'undefined') return;

  var lat = parseFloat(mapEl.getAttribute('data-lat'));
  var lng = parseFloat(mapEl.getAttribute('data-lng'));
  var label = mapEl.getAttribute('data-label') || '';

  if (!isFinite(lat) || !isFinite(lng)) return;

  var map = L.map(mapEl).setView([lat, lng], 15);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);

  var markerOptions = {};

  if (label) {
    markerOptions.title = label;
    markerOptions.alt = label;
  }

  L.marker([lat, lng], markerOptions).addTo(map).bindPopup(label);
})();
