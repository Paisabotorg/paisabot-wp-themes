/* Pages come from a cache, so anything that goes stale by itself is filled in here (QA round 3, Q1):
   the date in the masthead, and every market figure, from api.paisabot.com.
   The server still prints its own copy for readers without JavaScript.

   Marks used by the templates:
     data-pb-date="long|short|day"   today's date in India
     data-pb-row="NIFTY"             one index; inside it data-pb="value|chg|asof|arrow", data-pb-dir="up-class down-class"
     data-pb-stock                   one card of the top gainers, in order
     data-pb-sector="SEC-IT"         one heatmap cell                                                     */
(function (root, factory) {
  var api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;       // tests
  else if (root.document) api.start(root.document);
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';
  var API = 'https://api.paisabot.com', IST = 'Asia/Kolkata', EVERY = 60000;

  function part(now, o) {
    return new Intl.DateTimeFormat('en-GB', Object.assign({ timeZone: IST }, o)).format(now);
  }
  function dateText(kind, now) {
    if (kind === 'day') {                                                         // day of the year, from 0
      var ymd = new Intl.DateTimeFormat('en-CA', { timeZone: IST }).format(now).split('-').map(Number);
      return String((Date.UTC(ymd[0], ymd[1] - 1, ymd[2]) - Date.UTC(ymd[0], 0, 1)) / 864e5);
    }
    return part(now, { weekday: 'long' }) + ', ' + part(now, { day: '2-digit' }) + ' ' +
      new Intl.DateTimeFormat('en-US', { timeZone: IST, month: kind === 'short' ? 'short' : 'long' }).format(now) + ' ' +
      part(now, { year: 'numeric' });
  }

  function pct(v) { return v == null ? '—' : (v >= 0 ? '+' : '−') + Math.abs(v).toFixed(2) + '%'; }
  // same steps as pb_hm_color() in functions.php
  function heat(v) {
    if (v == null) return '#4B5563';
    if (v < -0.05) return v <= -2 ? '#A82A20' : v <= -1 ? '#D45A4A' : '#E68A82';
    if (v <= 0.05) return '#8A94A6';
    return v >= 2 ? '#1A7A4A' : v >= 1 ? '#3FA268' : '#7BC09A';
  }
  function asOf(i) {
    var word = i.status === 'closed' ? 'Close' : i.label || '';
    return [i.as_of_local, word].filter(Boolean).join(' · ');
  }
  // "24 Dec 11:02 IST · Delayed 4 min" was true when the page was made, not now: keep only the time
  function withoutLabel(text) { return text.replace(/\s*·\s*(Real-time|Delayed[^·]*)$/, ''); }

  function each(node, sel, fn) { Array.prototype.forEach.call(node.querySelectorAll(sel), fn); }
  function put(node, name, text) { each(node, '[data-pb="' + name + '"]', function (e) { e.textContent = text; }); }
  function direction(row, up) {
    each(row, '[data-pb-dir]', function (e) {
      var c = e.getAttribute('data-pb-dir').split(' ');
      e.classList.remove(c[0], c[1]);
      e.classList.add(c[up ? 0 : 1]);
      each(e, 'use', function (u) { u.setAttribute('href', up ? '#i-trend-up' : '#i-trend-dn'); });
    });
    put(row, 'arrow', up ? '▲' : '▼');
  }

  function fillDates(doc, now) {
    each(doc, '[data-pb-date]', function (e) { e.textContent = dateText(e.getAttribute('data-pb-date'), now); });
  }

  function fillIndices(doc, items) {
    var by = {};
    items.forEach(function (i) { by[i.symbol] = i; });
    each(doc, '[data-pb-row]', function (row) {
      if (!row.getAttribute('data-pb-row')) return;
      var i = by[row.getAttribute('data-pb-row')];
      if (!i) { row.hidden = true; return; }                                      // nobody updates it: do not show it
      row.hidden = false;
      put(row, 'value', row.hasAttribute('data-pb-plain') ? String(i.value).replace('₹', '') : i.value);
      put(row, 'chg', i.pct_change);
      put(row, 'asof', asOf(i));
      direction(row, i.is_up);
    });
    var first = null;
    each(doc, '[data-pb-sector]', function (cell) {
      if (!cell.getAttribute('data-pb-sector')) return;
      var i = by[cell.getAttribute('data-pb-sector')];
      if (!i) { cell.hidden = true; return; }
      first = first || i;
      var on = doc.querySelector('.pulse-tabs .active'), k = on ? on.getAttribute('data-period') : '1d';
      var v = { '1d': i.pct, '5d': i.pct_5d, '1m': i.pct_1m, '1y': i.pct_1y };
      Object.keys(v).forEach(function (p) {
        cell.setAttribute('data-pct-' + p, pct(v[p]));
        cell.setAttribute('data-bg-' + p, heat(v[p]));
      });
      put(cell, 'chg', pct(v[k]));
      put(cell, 'sub', i.name + ' · ' + i.value);
      cell.style.background = heat(v[k]);
    });
    if (first) {
      put(doc, 'sector-asof', asOf(first));
      each(doc, '[data-pb="sector-badge"]', function (e) {
        e.hidden = false;
        e.className = 'live-tag' + (first.status === 'live' ? '' : ' pb-' + first.status);
        e.textContent = first.status === 'live' ? 'LIVE' : first.status === 'closed' ? 'Close' : first.label;
      });
    }
  }

  function fillStocks(doc, items) {
    each(doc, '[data-pb-stock]', function (card, n) {
      var s = items[n];
      card.hidden = !s;
      if (!s) return;
      put(card, 'ticker', s.symbol);
      put(card, 'name', s.company_name || s.symbol);
      put(card, 'market', s.market);
      put(card, 'value', '₹' + Number(s.close).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      put(card, 'chg', pct(Number(s.change_pct)));
      direction(card, s.is_up);
      each(card, 'a[href*="ticker="]', function (a) {
        a.setAttribute('href', a.getAttribute('href').replace(/ticker=[^&]*/, 'ticker=' + encodeURIComponent(s.symbol)));
      });
    });
  }

  // The API did not answer: the figures stay, with the time they are from, but no claim that they are current.
  function markOld(doc) {
    each(doc, '[data-pb="asof"], [data-pb="sector-asof"]', function (e) { e.textContent = withoutLabel(e.textContent); });
    each(doc, '[data-pb="sector-badge"]', function (e) { if (!/pb-closed/.test(e.className)) e.hidden = true; });
  }

  function load(doc, get) {
    var jobs = [];
    if (doc.querySelector('[data-pb-row], [data-pb-sector]')) {
      jobs.push(get('/indices').then(function (d) {
        if (!d.items || !d.items.length) throw new Error('empty');
        fillIndices(doc, d.items);
      }).catch(function () { markOld(doc); }));
    }
    if (doc.querySelector('[data-pb-stock]')) {
      jobs.push(get('/movers?type=gainers&limit=8&region=IN').then(function (d) {
        if (d.items && d.items.length) fillStocks(doc, d.items);
      }).catch(function () {}));
    }
    return Promise.all(jobs);
  }

  function start(doc) {
    function get(path) {
      return fetch(API + path).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });
    }
    function tick() {
      if (doc.hidden) return;
      fillDates(doc, new Date());
      load(doc, get);
    }
    tick();
    setInterval(tick, EVERY);
    doc.addEventListener('visibilitychange', tick);
  }

  return { start: start, load: load, dateText: dateText, fillDates: fillDates, heat: heat, pct: pct, withoutLabel: withoutLabel };
});
