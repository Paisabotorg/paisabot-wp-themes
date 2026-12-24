<?php
/**
 * PaisaBot: how long pages may be kept, and what a new story clears (QA round 3, Q1).
 *
 * Three caches hold a page: the browser and Cloudflare (Cache-Control), and LiteSpeed on the host. LiteSpeed
 * goes by its own setting, which stayed at 7 days after Cache-Control was cut to 5 minutes, so Cloudflare
 * kept refilling itself with a copy up to a week old.
 *
 * Homepage, sections, archives and searches: 5 minutes. Stories and pages: 1 hour.
 * Publishing, changing or withdrawing a story clears the homepage, its sections, its own page and the feeds.
 * Cloudflare is cleared by the news pipeline (cache_seo.py), which holds the token; without that it keeps a
 * page for as long as Cache-Control says.
 */
defined('ABSPATH') || exit;

const PB_TTL_LIST  = 300;
const PB_TTL_STORY = 3600;

function pb_cache_ttl(): int {
    return (is_front_page() || is_home() || is_archive() || is_search()) ? PB_TTL_LIST : PB_TTL_STORY;
}

// 'template_redirect' runs after the query, so the page type is known, and before any output.
add_action('template_redirect', function () {
    if (is_admin() || is_user_logged_in() || is_preview()) return;
    $ttl = pb_cache_ttl();
    do_action('litespeed_control_set_ttl', $ttl, 'pb-cache-headers');
    if (!defined('LSCWP_V') && !headers_sent()) header("X-LiteSpeed-Cache-Control: public,max-age={$ttl}", true);
}, 0);

// Late, so it wins over the host's own 7-day header.
add_action('send_headers', function () {
    if (is_admin() || is_user_logged_in()) return;
    $ttl = pb_cache_ttl();
    header("Cache-Control: public, max-age={$ttl}, stale-while-revalidate=60", true);
}, 99);

/** Every address that shows a story: itself, the homepage, its sections and their parents, feed, sitemap. */
function pb_story_urls(int $id): array {
    $urls = [home_url('/'), get_permalink($id), get_feed_link(), home_url('/news-sitemap.xml')];
    foreach (get_the_category($id) as $c) {
        foreach (array_merge([$c->term_id], get_ancestors($c->term_id, 'category')) as $t) {
            $link = get_category_link($t);
            if ($link) $urls[] = $link;
        }
    }
    return array_values(array_unique(array_filter($urls)));
}

/* After the story's sections are saved; 'transition_post_status' is too early for that. */
add_action('wp_after_insert_post', function ($id, $post, $update, $before) {
    if ($post->post_type !== 'post') return;
    if ($post->post_status !== 'publish' && (!$before || $before->post_status !== 'publish')) return;
    $urls = pb_story_urls((int) $id);
    if ($before) $urls = array_values(array_unique([...$urls, get_permalink($before)]));   // its old address
    foreach ($urls as $u) do_action('litespeed_purge_url', $u);
    if (!defined('LSCWP_V') && !headers_sent()) {
        header('X-LiteSpeed-Purge: ' . implode(', ', array_map(fn($u) => wp_make_link_relative($u) ?: '/', $urls)), false);
    }
}, 20, 4);
