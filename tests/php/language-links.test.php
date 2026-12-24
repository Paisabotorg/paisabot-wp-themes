<?php /* php tests/php/language-links.test.php */
define('ABSPATH', '/');
function add_action() {}
require __DIR__ . '/../../themes/paisabot/inc/story-links.php';
$ed = ['en' => ['home' => 'https://www.paisabot.com'], 'hi' => ['home' => 'https://hi.paisabot.com'], 'te' => ['home' => 'https://tel.paisabot.com']];
function same($got, $want, $what) { if ($got !== $want) { fwrite(STDERR, "FAIL $what: " . json_encode($got) . "\n"); exit(1); } echo "ok $what\n"; }
same(pb_language_links($ed, 'en', [], ''), ['en' => 'https://www.paisabot.com/', 'hi' => 'https://hi.paisabot.com/', 'te' => 'https://tel.paisabot.com/'], 'front page: front pages');
$l = pb_language_links($ed, 'en', ['en' => 'https://www.paisabot.com/a/', 'hi' => 'https://hi.paisabot.com/a/', 'te' => 'https://evil.example/a/'], 'a');
same($l['hi'], 'https://hi.paisabot.com/a/', 'article: the mapped version');
same($l['te'], 'https://tel.paisabot.com/?pb_story=a', 'article: a version not in the map is asked for by address, never another site');
same(pb_language_links($ed, 'hi', ['hi' => 'https://hi.paisabot.com/'], 'a')['hi'], 'https://hi.paisabot.com/', 'a map entry that is a front page is not a story');
