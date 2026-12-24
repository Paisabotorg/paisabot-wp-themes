<?php
/**
 * One story, one address, and the same story in the other languages (QA round 3, Q8, Q9, Q10).
 */
defined('ABSPATH') || exit;

/** Where each language button goes: on an article, to that story; elsewhere, to the edition's front page. */
function pb_language_targets(): array {
    static $out = null;
    if ($out !== null) return $out;
    $post = is_singular('post') ? get_queried_object() : null;
    $map  = [];
    if ($post) {
        $raw = get_post_meta($post->ID, '_pb_hreflang', true);
        $map = is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;
        $map[pb_current_edition()] = get_permalink($post);
    }
    return $out = pb_language_links(pb_editions(), pb_current_edition(), $map, $post ? $post->post_name : '');
}

/**
 * The map the pipeline stores is used when it has the language. When it does not (older stories, or a
 * version published later), the other edition is asked for the story by its address, which is the same
 * on every edition; pb_open_story() there opens it, or the front page if that edition has no version.
 */
function pb_language_links(array $editions, string $current, array $map, string $key): array {
    $out = [];
    foreach ($editions as $code => $e) {
        $href = (string) ($map[$code] ?? '');
        if ($key !== '' && preg_match('#^https://([a-z]+\.)?paisabot\.com/.#', $href)) $out[$code] = $href;
        elseif ($key !== '' && $code !== $current)                                      $out[$code] = $e['home'] . '/?pb_story=' . rawurlencode($key);
        else                                                                            $out[$code] = $e['home'] . '/';
    }
    return $out;
}

function pb_post_by_address(string $slug): ?WP_Post {
    $p = get_posts(['name' => $slug, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'suppress_filters' => false]);
    return $p[0] ?? null;
}

/** /?pb_story=<address>: open that story here. */
add_action('template_redirect', function () {
    if (!isset($_GET['pb_story'])) return;
    $slug = sanitize_title(wp_unslash((string) $_GET['pb_story']));
    // a "-2" copy on the edition the reader came from has the plain address here
    $post = $slug !== '' ? (pb_post_by_address($slug) ?: pb_post_by_address(preg_replace('/-[2-9]$/', '', $slug))) : null;
    nocache_headers();                         // the version may be published a minute from now
    wp_safe_redirect($post ? get_permalink($post) : home_url('/'), 302);
    exit;
}, 0);
