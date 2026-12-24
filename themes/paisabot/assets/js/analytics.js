/* Google Analytics only after Accept (inc/analytics.php). One answer serves every edition: the choice is a
   cookie on .paisabot.com, kept for six months. Without a yes, _ga cookies left from before are removed. */
(function (root) {
  'use strict';
  var NAME = 'pb_analytics';

  function domain(host) { return /(^|\.)paisabot\.com$/.test(host) ? '; domain=.paisabot.com' : ''; }
  function choice(cookies) { var m = /(?:^|;\s*)pb_analytics=(yes|no)/.exec(cookies || ''); return m ? m[1] : ''; }
  function gaCookies(cookies) {
    return (cookies || '').split(/;\s*/).map(function (c) { return c.split('=')[0]; })
      .filter(function (n) { return /^(_ga|_ga_.+|_gid|_gat.*)$/.test(n); });
  }

  function run(win, doc) {
    var bar = doc.getElementById('pb-analytics'), at = domain(win.location.hostname), loaded = false;

    function clear() {
      gaCookies(doc.cookie).forEach(function (n) {
        [at, ''].forEach(function (d) { doc.cookie = n + '=; path=/; max-age=0' + d; });
      });
    }
    function load() {
      if (loaded || !bar) return;
      loaded = true;
      var id = bar.getAttribute('data-id'), s = doc.createElement('script');
      win.dataLayer = win.dataLayer || [];
      win.gtag = function () { win.dataLayer.push(arguments); };
      win.gtag('js', new Date());
      win.gtag('config', id);
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
      doc.head.appendChild(s);
    }
    function answer(a) {
      doc.cookie = NAME + '=' + a + '; path=/; max-age=15552000; SameSite=Lax; Secure' + at;
      if (bar) bar.hidden = true;
      if (a === 'yes') return load();
      clear();
      if (loaded) win.location.reload();       // stop a script that is already running
    }

    doc.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-pb-analytics]');
      if (!b) return;
      var a = b.getAttribute('data-pb-analytics');
      if (a === 'ask') { if (bar) bar.hidden = false; } else answer(a);
    });

    var c = choice(doc.cookie);
    if (c === 'yes' && bar) load(); else { clear(); if (!c && bar) bar.hidden = false; }
  }

  if (typeof module !== 'undefined') module.exports = { run: run, choice: choice, gaCookies: gaCookies, domain: domain };
  else run(root, document);
})(this);
