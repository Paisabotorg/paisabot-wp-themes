// No Google Analytics script or cookie before the reader agrees (QA round 3, Q15).
const test = require('node:test');
const assert = require('node:assert');
const { run } = require('../themes/paisabot/assets/js/analytics.js');

function page(cookies = {}, id = 'G-TEST12345') {
  const jar = { ...cookies }, scripts = [], on = {};
  const bar = id ? { hidden: true, getAttribute: () => id } : null;
  const doc = {
    get cookie() { return Object.entries(jar).map(([k, v]) => `${k}=${v}`).join('; '); },
    set cookie(c) { const [kv, ...a] = c.split(/;\s*/), [k, v] = kv.split('='); if (a.includes('max-age=0')) delete jar[k]; else jar[k] = v; },
    getElementById: () => bar, createElement: () => ({}), head: { appendChild: (s) => scripts.push(s.src) },
    addEventListener: (t, f) => { on[t] = f; },
  };
  const win = { location: { hostname: 'hi.paisabot.com', reload() { win.reloaded = true; } } };
  run(win, doc);
  const press = (a) => on.click({ target: { closest: () => ({ getAttribute: () => a }) } });
  return { jar, scripts, bar, press, win };
}

test('first visit: asked, nothing loaded, no cookie set', () => {
  const p = page();
  assert.equal(p.bar.hidden, false);
  assert.deepEqual([p.scripts, Object.keys(p.jar)], [[], []]);
});
test('Accept loads Google Analytics, and it stays accepted', () => {
  const p = page(); p.press('yes');
  assert.equal(p.scripts.length, 1); assert.match(p.scripts[0], /googletagmanager.*G-TEST12345/);
  assert.equal(p.bar.hidden, true);
  assert.equal(page(p.jar).scripts.length, 1);
});
test('Decline loads nothing, removes old _ga cookies and does not ask again', () => {
  const p = page({ _ga: '1', _ga_ABC: '2', other: '3' }); p.press('no');
  assert.deepEqual([p.scripts, p.jar], [[], { other: '3', pb_analytics: 'no' }]);
  assert.equal(page(p.jar).bar.hidden, true);
});
test('cookies left from before are removed when there is no yes', () => {
  assert.deepEqual(page({ _ga: '1', _gid: '2' }).jar, {});
});
test('changing the answer to no stops analytics', () => {
  const p = page({ pb_analytics: 'yes', _ga: '1' }); assert.equal(p.scripts.length, 1);
  p.press('ask'); assert.equal(p.bar.hidden, false);
  p.press('no'); assert.ok(p.win.reloaded); assert.ok(!('_ga' in p.jar));
});
test('without a measurement ID there is no question and no script', () => {
  const p = page({ pb_analytics: 'yes' }, null); assert.deepEqual(p.scripts, []);
});
