<?php /* php tests/php/market-cache.test.php : readers never wait for a refresh of the market data */
define('ABSPATH', '/');
$T = []; $calls = 0; $hooks = []; $reply = ['n' => 1];
function add_filter() {} function add_action($h, $f) { global $hooks; $hooks[$h][] = $f; }
function get_transient($k) { global $T; return $T[$k] ?? false; }
function set_transient($k, $v, $ttl) { global $T; $T[$k] = $v; return true; }
function wp_remote_get($u) { global $calls, $reply; $calls++; return $reply; }
function is_wp_error($r) { return $r === null; }
function wp_remote_retrieve_response_code($r) { return 200; }
function wp_remote_retrieve_body($r) { return json_encode($r); }
require __DIR__ . '/../../mu-plugins/paisabot-market-movers.php';
$hooks['shutdown'] = [];
function ok($c, $what) { if (!$c) { fwrite(STDERR, "FAIL $what\n"); exit(1); } echo "ok $what\n"; }
$k = 'pb_mm2_' . md5('/x');
ok(pb_mm_get('/x') === ['n' => 1] && $calls === 1, 'the first page asks the API');
ok(pb_mm_get('/x') === ['n' => 1] && $calls === 1, 'the next one does not');
$T[$k]['at'] -= 60; $reply = ['n' => 2];
ok(pb_mm_get('/x') === ['n' => 1] && pb_mm_get('/x') === ['n' => 1] && $calls === 1, 'an old copy is shown at once');
ok(count($hooks['shutdown']) === 1, 'one refresh after the page');
$hooks['shutdown'][0]();
ok($calls === 2 && pb_mm_get('/x') === ['n' => 2], 'the refresh is there for the next reader');
$T = []; $reply = null;
ok(pb_mm_get('/x') === null && pb_mm_get('/x') === null && $calls === 3, 'a failure is remembered, not retried on every page');
