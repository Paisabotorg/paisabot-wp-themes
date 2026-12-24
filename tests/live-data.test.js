// node --test tests
const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const L = require('../themes/paisabot/assets/js/live-data.js');

test('the masthead date is today in India at any hour', () => {
  const at = s => new Date(s);
  assert.strictEqual(L.dateText('short', at('2026-12-23T18:29:00Z')), 'Wednesday, 23 Dec 2026');   // 23:59 IST
  assert.strictEqual(L.dateText('short', at('2026-12-23T18:31:00Z')), 'Thursday, 24 Dec 2026');    // 00:01 IST
  assert.strictEqual(L.dateText('long', at('2026-09-05T06:00:00Z')), 'Saturday, 05 September 2026');
  assert.strictEqual(L.dateText('short', at('2026-09-05T06:00:00Z')), 'Saturday, 05 Sep 2026');
  assert.strictEqual(L.dateText('day', at('2026-12-31T18:31:00Z')), '0');                          // 1 Jan IST
});

test('an old "Delayed" or "Real-time" claim is dropped, the time stays', () => {
  assert.strictEqual(L.withoutLabel('24 Dec 11:02 IST · Delayed 4 min'), '24 Dec 11:02 IST');
  assert.strictEqual(L.withoutLabel('24 Dec 11:02 IST · Real-time'), '24 Dec 11:02 IST');
  assert.strictEqual(L.withoutLabel('23 Dec 15:30 IST · Close'), '23 Dec 15:30 IST · Close');
});

test('the heatmap uses the same colours as the server', () => {
  const php = fs.readFileSync(path.join(__dirname, '../themes/paisabot/functions.php'), 'utf8');
  const scale = [...php.match(/function pb_hm_scale[\s\S]*?\n}/)[0].matchAll(/#[0-9A-F]{6}/g)].map(m => m[0]);
  assert.deepStrictEqual([-3, -1.5, -0.5, 0, 0.5, 1.5, 3].map(L.heat), scale);
});
