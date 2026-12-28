(function () {
  'use strict';

  if (typeof OrbanceEvents === 'undefined') return;

  var tabs = Array.prototype.slice.call(document.querySelectorAll('.orbance-tab'));
  var panels = Array.prototype.slice.call(document.querySelectorAll('.orbance-tab-panel'));
  var filterOpen = document.querySelector('[data-orbance-events-filter-open]');
  var calEl = document.getElementById('orbance-events-calendar');
  var calLabel = document.getElementById('orbance-cal-label');

  var mapInstance = null;
  var mapLoaded = false;
  var calLoaded = false;
  var calMode = 'month';
  var calDate = new Date();
  var calEvents = [];

  var mapAriaLabel =
    (OrbanceEvents.i18n && OrbanceEvents.i18n.mapLabel) ||
    'Map of venues';

  var weekdays =
    (OrbanceEvents.i18n && OrbanceEvents.i18n.weekdays) ||
    ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  var monthNames =
    (OrbanceEvents.i18n && OrbanceEvents.i18n.months) ||
    [
      'January',
      'February',
      'March',
      'April',
      'May',
      'June',
      'July',
      'August',
      'September',
      'October',
      'November',
      'December',
    ];

  var viewShowAvailability = !!OrbanceEvents.showAvailability;

  function payloadShowsAvailability(payload) {
    if (payload && Object.prototype.hasOwnProperty.call(payload, 'show_availability')) {
      return !!payload.show_availability;
    }
    return !!OrbanceEvents.showAvailability;
  }

  function quantityFromEvent(ev) {
    if (!viewShowAvailability || !ev || typeof ev.available_quantity === 'undefined' || ev.available_quantity === null) {
      return null;
    }
    var n = Number(ev.available_quantity);
    return isFinite(n) ? n : null;
  }

  function availabilityLabel(qty) {
    var i18n = OrbanceEvents.i18n || {};
    if (qty <= 0) {
      return i18n.soldOut || 'Sold out';
    }
    var tpl = qty === 1 ? i18n.seatsLeftOne || '%d seat left' : i18n.seatsLeftMany || '%d seats left';
    return String(tpl).replace('%d', String(qty));
  }

  function availabilityBadgeHtml(qty) {
    if (qty === null) {
      return '';
    }
    var sold = qty <= 0;
    var classes = 'orbance-availability-badge' + (sold ? ' orbance-availability-badge--soldout' : '');
    return '<span class="' + classes + '">' + escapeHtml(availabilityLabel(qty)) + '</span>';
  }

  function setActiveTab(name, options) {
    options = options || {};

    tabs.forEach(function (tab) {
      var active = tab.getAttribute('data-tab') === name;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
      tab.setAttribute('tabindex', active ? '0' : '-1');
    });

    panels.forEach(function (panel) {
      var active = panel.getAttribute('data-panel') === name;
      panel.classList.toggle('is-active', active);
      if (active) {
        panel.removeAttribute('hidden');
      } else {
        panel.setAttribute('hidden', '');
      }
    });

    if (options.focusTab) {
      var activeTab = document.querySelector('.orbance-tab[data-tab="' + name + '"]');
      if (activeTab) {
        activeTab.focus();
      }
    }

    if (filterOpen) {
      filterOpen.hidden = name !== 'overview';
    }

    if (name === 'map' && !mapLoaded) {
      loadView('map');
    } else if (name === 'calendar' && !calLoaded) {
      loadView('calendar');
    } else if (name === 'map' && mapInstance) {
      setTimeout(function () {
        mapInstance.invalidateSize();
      }, 100);
    }
  }

  function tabIndexByName(name) {
    for (var i = 0; i < tabs.length; i++) {
      if (tabs[i].getAttribute('data-tab') === name) {
        return i;
      }
    }
    return 0;
  }

  function onTabKeydown(event) {
    var tab = event.currentTarget;
    var current = tabIndexByName(tab.getAttribute('data-tab'));
    var next = current;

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
    setActiveTab(tabs[next].getAttribute('data-tab'), { focusTab: true });
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      setActiveTab(tab.getAttribute('data-tab'));
    });
    tab.addEventListener('keydown', onTabKeydown);
  });

  function fetchView(view) {
    var url = OrbanceEvents.ajaxUrl + '?action=orbance_events&view=' + encodeURIComponent(view) + '&nonce=' + encodeURIComponent(OrbanceEvents.nonce);
    return fetch(url, { credentials: 'same-origin' }).then(function (res) {
      return res.json();
    });
  }

  function loadingMarkup(message) {
    return (
      '<div class="orbance-loading" role="status" aria-live="polite">' +
      '<span class="orbance-spinner" aria-hidden="true"></span>' +
      '<span class="orbance-loading-text">' +
      escapeHtml(message) +
      '</span>' +
      '</div>'
    );
  }

  function setPanelStatus(panel, message, busy) {
    if (!panel) return;
    panel.setAttribute('aria-busy', busy ? 'true' : 'false');
    panel.innerHTML = loadingMarkup(message);
  }

  function loadView(view) {
    var panel = document.querySelector('[data-panel="' + view + '"]');
    setPanelStatus(
      panel,
      (OrbanceEvents.i18n && OrbanceEvents.i18n.loading) || 'Loading…',
      true
    );

    fetchView(view).then(function (data) {
      if (!data || !data.success) {
        if (panel) {
          panel.setAttribute('aria-busy', 'false');
          panel.innerHTML =
            '<p class="orbance-empty" role="status">' +
            escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.noEvents) || 'No events found.') +
            '</p>';
        }
        return;
      }

      if (view === 'map') {
        if (panel) {
          panel.setAttribute('aria-busy', 'false');
        }
        viewShowAvailability = payloadShowsAvailability(data.data);
        renderMap(data.data);
      } else if (view === 'calendar') {
        if (panel) {
          panel.setAttribute('aria-busy', 'false');
        }
        viewShowAvailability = payloadShowsAvailability(data.data);
        renderCalendarShell();
        calEvents = (data.data && data.data.events) || [];
        calLoaded = true;
        renderCalendar();
      }
    }).catch(function () {
      if (panel) {
        panel.setAttribute('aria-busy', 'false');
        panel.innerHTML =
          '<p class="orbance-empty" role="status">' +
          escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.noEvents) || 'Failed to load.') +
          '</p>';
      }
    });
  }

  function ensureMapContainer() {
    var mapPanel = document.querySelector('[data-panel="map"]');
    if (!mapPanel) return null;

    mapPanel.innerHTML =
      '<div id="orbance-events-map" class="orbance-map" role="region" aria-label="' +
      escapeHtml(mapAriaLabel) +
      '"></div>';

    return document.getElementById('orbance-events-map');
  }

  function renderMap(payload) {
    var container = ensureMapContainer();
    if (!container) return;
    if (typeof L === 'undefined') return;

    mapInstance = L.map(container).setView([51.1657, 10.4515], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(mapInstance);

    var venues = (payload && payload.venues) || [];
    var bounds = [];

    venues.forEach(function (group) {
      var v = group.venue;
      if (!v || !v.latitude || !v.longitude || !group.can_show_on_map) return;

      var lat = parseFloat(v.latitude);
      var lng = parseFloat(v.longitude);
      bounds.push([lat, lng]);

      var eventsHtml = (group.events || []).map(function (ev) {
        var href = ev.url || '#';
        var qty = quantityFromEvent(ev);
        return (
          '<li><a href="' +
          href +
          '">' +
          escapeHtml(ev.title || '') +
          '</a>' +
          (qty !== null ? ' ' + availabilityBadgeHtml(qty) : '') +
          '</li>'
        );
      }).join('');

      var venueName = v.name || '';
      var popup = '<div class="orbance-map-popup"><h3>' + escapeHtml(venueName) + '</h3><ul>' + eventsHtml + '</ul></div>';
      var markerOptions = {};

      if (venueName) {
        markerOptions.title = venueName;
        markerOptions.alt = venueName;
      }

      L.marker([lat, lng], markerOptions).addTo(mapInstance).bindPopup(popup);
    });

    if (bounds.length === 1) {
      mapInstance.setView(bounds[0], 14);
    } else if (bounds.length > 1) {
      mapInstance.fitBounds(bounds, { padding: [40, 40] });
    }

    mapLoaded = true;
  }

  function syncCalModeButtons(panel) {
    panel.querySelectorAll('[data-cal-mode]').forEach(function (btn) {
      var active = btn.getAttribute('data-cal-mode') === calMode;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }

  function renderCalendarShell() {
    var panel = document.querySelector('[data-panel="calendar"]');
    if (!panel) return;

    panel.innerHTML =
      '<div class="orbance-calendar-toolbar">' +
      '<button type="button" class="orbance-cal-nav" data-cal-nav="prev" aria-label="' +
      escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.calPrev) || 'Previous') +
      '">‹</button>' +
      '<span class="orbance-cal-label" id="orbance-cal-label" aria-live="polite"></span>' +
      '<button type="button" class="orbance-cal-nav" data-cal-nav="next" aria-label="' +
      escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.calNext) || 'Next') +
      '">›</button>' +
      '<div class="orbance-cal-modes" role="group" aria-label="' +
      escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.calModes) || 'Calendar view') +
      '">' +
      '<button type="button" class="orbance-cal-mode is-active" data-cal-mode="month" aria-pressed="true">' +
      escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.month) || 'Month') +
      '</button>' +
      '<button type="button" class="orbance-cal-mode" data-cal-mode="week" aria-pressed="false">' +
      escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.week) || 'Week') +
      '</button>' +
      '<button type="button" class="orbance-cal-mode" data-cal-mode="day" aria-pressed="false">' +
      escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.day) || 'Day') +
      '</button>' +
      '</div></div>' +
      '<div id="orbance-events-calendar" class="orbance-calendar"></div>';

    calLabel = document.getElementById('orbance-cal-label');
    calEl = document.getElementById('orbance-events-calendar');

    panel.querySelectorAll('[data-cal-nav]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dir = btn.getAttribute('data-cal-nav');
        if (calMode === 'month') {
          calDate.setMonth(calDate.getMonth() + (dir === 'next' ? 1 : -1));
        } else if (calMode === 'week') {
          calDate.setDate(calDate.getDate() + (dir === 'next' ? 7 : -7));
        } else {
          calDate.setDate(calDate.getDate() + (dir === 'next' ? 1 : -1));
        }
        renderCalendar();
      });
    });

    panel.querySelectorAll('[data-cal-mode]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        calMode = btn.getAttribute('data-cal-mode');
        syncCalModeButtons(panel);
        renderCalendar();
      });
    });
  }

  function parseDate(str) {
    if (!str) return null;
    var parts = str.split(' ')[0].split('-');
    if (parts.length !== 3) return null;
    return new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
  }

  function sameDay(a, b) {
    return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
  }

  function eventsForDay(day) {
    return calEvents.filter(function (ev) {
      var start = parseDate(ev.start || ev.starts_at);
      return start && sameDay(start, day);
    });
  }

  function renderCalendar() {
    if (!calEl || !calLabel) return;

    var today = new Date();
    today.setHours(0, 0, 0, 0);

    if (calMode === 'month') {
      calLabel.textContent = monthNames[calDate.getMonth()] + ' ' + calDate.getFullYear();

      var first = new Date(calDate.getFullYear(), calDate.getMonth(), 1);
      var startDay = (first.getDay() + 6) % 7;
      var gridStart = new Date(first);
      gridStart.setDate(first.getDate() - startDay);

      var html = '<div class="orbance-cal-month">';
      weekdays.forEach(function (wd) {
        html += '<div class="orbance-cal-weekday">' + wd + '</div>';
      });

      for (var i = 0; i < 42; i++) {
        var day = new Date(gridStart);
        day.setDate(gridStart.getDate() + i);
        var isOther = day.getMonth() !== calDate.getMonth();
        var isToday = sameDay(day, today);
        var dayEvents = eventsForDay(day);

        html += '<div class="orbance-cal-day' + (isOther ? ' is-other-month' : '') + (isToday ? ' is-today' : '') + '">';
        html += '<span class="orbance-cal-day-num">' + day.getDate() + '</span>';
        dayEvents.slice(0, 3).forEach(function (ev) {
          var qty = quantityFromEvent(ev);
          var title = ev.title || '';
          if (qty !== null) {
            title += ' — ' + availabilityLabel(qty);
          }
          html +=
            '<a class="orbance-cal-event' +
            (qty !== null && qty <= 0 ? ' is-sold-out' : '') +
            '" href="' +
            (ev.url || '#') +
            '" title="' +
            escapeHtml(title) +
            '">' +
            escapeHtml(ev.title || '') +
            '</a>';
        });
        html += '</div>';
      }

      html += '</div>';
      calEl.innerHTML = html;
      return;
    }

    if (calMode === 'week') {
      var weekStart = new Date(calDate);
      weekStart.setDate(calDate.getDate() - ((calDate.getDay() + 6) % 7));
      var weekEnd = new Date(weekStart);
      weekEnd.setDate(weekStart.getDate() + 6);
      calLabel.textContent = formatShort(weekStart) + ' – ' + formatShort(weekEnd);

      var weekHtml = '<div class="orbance-cal-week">';
      for (var w = 0; w < 7; w++) {
        var wd = new Date(weekStart);
        wd.setDate(weekStart.getDate() + w);
        var wEvents = eventsForDay(wd);
        weekHtml += '<h3>' + weekdays[w] + ', ' + formatShort(wd) + '</h3>';
        if (!wEvents.length) {
          weekHtml += '<p class="orbance-empty">—</p>';
        } else {
          wEvents.forEach(function (ev) {
            var qty = quantityFromEvent(ev);
            weekHtml +=
              '<div class="orbance-cal-list-item"><a href="' +
              (ev.url || '#') +
              '">' +
              escapeHtml(ev.title || '') +
              '</a>' +
              (qty !== null ? ' ' + availabilityBadgeHtml(qty) : '') +
              '</div>';
          });
        }
      }
      weekHtml += '</div>';
      calEl.innerHTML = weekHtml;
      return;
    }

    calLabel.textContent = formatLong(calDate);
    var dayEventsList = eventsForDay(calDate);
    var dayHtml = '<div class="orbance-cal-day-view">';
    if (!dayEventsList.length) {
      dayHtml +=
        '<p class="orbance-empty">' +
        escapeHtml((OrbanceEvents.i18n && OrbanceEvents.i18n.noEvents) || 'No events found.') +
        '</p>';
    } else {
      dayEventsList.forEach(function (ev) {
        var qty = quantityFromEvent(ev);
        dayHtml +=
          '<div class="orbance-cal-list-item"><a href="' +
          (ev.url || '#') +
          '">' +
          escapeHtml(ev.title || '') +
          '</a>' +
          (qty !== null ? ' ' + availabilityBadgeHtml(qty) : '') +
          '</div>';
      });
    }
    dayHtml += '</div>';
    calEl.innerHTML = dayHtml;
  }

  function formatShort(d) {
    return d.getDate() + '. ' + (d.getMonth() + 1) + '.';
  }

  function formatLong(d) {
    return d.getDate() + '. ' + monthNames[d.getMonth()] + ' ' + d.getFullYear();
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  // Initiales Kalender-Panel: Toolbar erst nach Laden verdrahten — leerer Zustand ohne tote Controls.
  var calendarPanel = document.querySelector('[data-panel="calendar"]');
  if (calendarPanel && !calLoaded) {
    calendarPanel.innerHTML = '';
  }

  setActiveTab('overview');
})();
