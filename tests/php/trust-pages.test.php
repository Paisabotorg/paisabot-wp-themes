<?php /* php tests/php/trust-pages.test.php : corrections list and company details */
define('ABSPATH', '/');
function add_action() {} function add_filter() {}
$DIR = realpath(__DIR__ . '/../../themes/paisabot');
function get_template_directory() { global $DIR; return $DIR; }
require $DIR . '/inc/pages.php';
function ok($c, $what) { if (!$c) { fwrite(STDERR, "FAIL $what\n"); exit(1); } echo "ok $what\n"; }
$langs = array_map(fn($f) => basename($f, '.json'), glob("$DIR/inc/pages/*.json"));
ok(count($langs) === 10, 'ten languages');
foreach ($langs as $l) {
    $d = json_decode(file_get_contents("$DIR/inc/pages/$l.json"), true);
    $has = fn($page, $k) => (bool) array_filter($d[$page]['blocks'], fn($b) => isset($b[$k]));
    ok($has('corrections', 'corrections') && $has('about', 'company') && $has('contact', 'grievance'), "$l has corrections, company and grievance blocks");
}
ok(pb_builtin_routes()['corrections'] === 'corrections', '/corrections is a page');
$c = pb_corrections();
ok(count($c) > 0, 'corrections listed');
foreach ($c as $x) ok(preg_match('/^\d{4}-\d\d-\d\d$/', $x['date']) && in_array($x['lang'], $langs) && str_starts_with($x['url'], 'https://') && strlen($x['what']) > 20, "{$x['date']} {$x['lang']}");
$d = array_column($c, 'date'); $s = $d; rsort($s); ok($d === $s, 'newest first');
$raw = json_decode(file_get_contents("$DIR/inc/company.json"), true);
ok(array_keys($raw) === ['company', 'address', 'editor', 'grievance_officer', 'grievance_email'], 'company fields');
ok(!in_array('', pb_company(), true), 'an empty field is not shown');
