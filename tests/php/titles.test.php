<?php /* php tests/php/titles.test.php : each edition's homepage title names it, its description is in its script */
define('ABSPATH', '/');
$F = [];
function add_action() {} function remove_action() {}
function add_filter($h, $f) { global $F; $F[$h] = $f; }
function get_template_directory() { return __DIR__ . '/../../themes/paisabot'; }
function is_front_page() { return true; } function is_home() { return true; }
function is_singular() { return false; } function is_category() { return false; } function is_tag() { return false; } function is_tax() { return false; }
$ED = 'en';
function pb_current_edition() { global $ED; return $ED; }
// the real edition list and page texts
preg_match('/function pb_editions\(\): array \{.*?\n\}/s', file_get_contents(get_template_directory() . '/functions.php'), $m); eval($m[0]);
function pb_page_text($k) { global $ED; return json_decode(file_get_contents(get_template_directory() . "/inc/pages/$ED.json"), true)[$k] ?? []; }
require get_template_directory() . '/inc/seo.php';
$script = ['hi' => 'Devanagari', 'mr' => 'Devanagari', 'ml' => 'Malayalam', 'te' => 'Telugu', 'ta' => 'Tamil', 'gu' => 'Gujarati', 'kn' => 'Kannada', 'bn' => 'Bengali', 'or' => 'Oriya', 'en' => 'Latin'];
$seen = [];
foreach (pb_editions() as $ED => $e) {
    $t = $F['document_title_parts'](['title' => 'PaisaBot', 'tagline' => 'Economic Intelligence']);
    $d = pb_seo_description();
    $ok = str_contains($t['title'], $e['english']) && !isset($seen[$d]) && preg_match_all("/\p{{$script[$ED]}}/u", $d) > mb_strlen($d) * 0.5;
    $seen[$d] = 1;
    if (!$ok) { fwrite(STDERR, "FAIL $ED {$t['title']} | $d\n"); exit(1); }
    echo "ok $ED {$t['title']} – {$t['tagline']}\n";
}
