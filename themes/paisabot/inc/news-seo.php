<?php
/**
 * News search: a Google News sitemap per edition, and honest author pages (QA CC-15, R31).
 * NewsArticle data is printed by the pb-auth-gate plugin; hreflang by inc/seo.php.
 */
defined('ABSPATH') || exit;

/* ── /news-sitemap.xml: stories from the last two days ───────────────── */
add_action('template_redirect', function () {
    if (pb_request_path() !== 'news-sitemap.xml') return;
    $q = new WP_Query([
        'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1000,
        'ignore_sticky_posts' => true, 'no_found_rows' => true, 'update_post_term_cache' => false,
        'date_query' => [['column' => 'post_date_gmt', 'after' => gmdate('Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS)]],
    ]);
    status_header(200);
    header('Content-Type: application/xml; charset=UTF-8');
    header('Cache-Control: public, max-age=600');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
       . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
    $seen = [];
    foreach ($q->posts as $p) {
        $key = pb_story_key($p);
        if (isset($seen[$key]) || pb_is_untranslated($p)) continue;
        $seen[$key] = true;
        printf("<url><loc>%s</loc><news:news><news:publication><news:name>PaisaBot</news:name><news:language>%s</news:language></news:publication>"
             . "<news:publication_date>%s</news:publication_date><news:title>%s</news:title></news:news></url>\n",
            esc_url(get_permalink($p)), pb_current_edition(), esc_html(get_the_date('c', $p)),
            htmlspecialchars(wp_strip_all_tags(html_entity_decode(get_the_title($p), ENT_QUOTES)), ENT_XML1 | ENT_QUOTES));
    }
    echo '</urlset>';
    exit;
}, 1);

/* ── Authors ─────────────────────────────────────────────────────────────
   The bylines are AI writers. The site called them "Senior Correspondent"; their pages had no text. */
function pb_author_beats(): array {
    return [
        'banking balakrishnan'  => 'banks, lending and the RBI',
        'market madhavan'       => 'stock markets and listed companies',
        'policy pushpalatha'    => 'government policy, tax and regulation',
        'foreign franko'        => 'global markets and world economies',
        'techy twinkle'         => 'technology companies and start-ups',
        'analyst twinkle'       => 'personal finance',
        'economic ranganathan'  => 'the Indian economy',
    ];
}

function pb_author_beat(int $id): string {
    $name = strtolower((string) get_the_author_meta('display_name', $id));
    foreach (pb_author_beats() as $who => $beat) if (str_starts_with($name, $who)) return $beat;
    return '';
}

function pb_author_role(int $id): string {
    return pb_author_beat($id) ? 'AI writer' : 'PaisaBot';
}

/** The bio typed in WordPress if there is one, else what this byline is and who answers for it. */
function pb_author_bio(int $id): string {
    $bio = trim((string) get_the_author_meta('description', $id));
    if ($bio !== '') return $bio;
    $beat = pb_author_beat($id);
    return $beat ? sprintf('%s is PaisaBot\'s AI writer for %s. Stories are written from the sources named under each article and follow our editorial policy. To report an error, write to editorial@paisabot.com.',
        get_the_author_meta('display_name', $id), $beat) : '';
}

/* ── Every story offers all the languages it exists in, itself included ── */
add_filter('get_post_metadata', function ($value, $id, $key, $single) {
    if ($key !== '_pb_hreflang' || is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) return $value;
    static $busy = false;
    if ($busy) return $value;
    $busy = true;
    $raw  = get_post_meta($id, $key, true);
    $busy = false;
    $map  = is_string($raw) ? json_decode($raw, true) : $raw;
    if (!is_array($map) || !$map) return $value;
    $map[pb_current_edition()] = get_permalink($id);        // a stale or missing self-link breaks the whole set
    $json = wp_json_encode($map);
    return $single ? [$json] : [[$json]];
}, 10, 4);
