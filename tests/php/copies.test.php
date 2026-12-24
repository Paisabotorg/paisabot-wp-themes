<?php /* php tests/php/copies.test.php */
define('ABSPATH', '/');
class WP_Post { public $ID, $post_name, $at; function __construct($i, $n, $t) { $this->ID = $i; $this->post_name = $n; $this->at = $t; } }
function add_action() {}
function get_post_time($f, $g, $p) { return $p->at; }
$DB = [];
function get_posts($a) { global $DB; return array_values(array_filter($DB, fn($p) => $p->post_name === $a['name'])); }
require __DIR__ . '/../../themes/paisabot/inc/story-links.php';
function first(array $db, int $i) { global $DB; $DB = $db; return pb_first_copy($db[$i])?->ID; }
function same($got, $want, $what) { if ($got !== $want) { fwrite(STDERR, "FAIL $what: " . json_encode($got) . "\n"); exit(1); } echo "ok $what\n"; }
$h = 3600;
same(first([new WP_Post(1, 'bosch-record-date', 0), new WP_Post(2, 'bosch-record-date-2', 2 * $h)], 1), 1, 'a copy leads to the first one');
same(first([new WP_Post(1, 'bosch-record-date', 0), new WP_Post(2, 'bosch-record-date-2', 2 * $h)], 0), null, 'the first one stays');
same(first([new WP_Post(2, 'metro-phase-2', 0)], 0), null, 'a headline that ends in 2 is not a copy');
same(first([new WP_Post(1, 'stocks-to-watch', 0), new WP_Post(2, 'stocks-to-watch-2', 90 * 24 * $h)], 1), null, 'another day\'s story under the same headline stays');
same(first([new WP_Post(1, 'top', 0), new WP_Post(2, 'top-10', 0)], 1), null, 'top 10 is not a copy');
