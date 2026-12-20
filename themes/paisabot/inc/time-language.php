<?php
/**
 * India time and language codes (QA R17, R31).
 *
 * Time: English, Hindi, Malayalam and Telugu run with WordPress set to UTC, and the theme printed those
 * times with "IST" after them, 5½ hours behind. Every date the theme prints is now worked out from the
 * stored GMT time in Asia/Kolkata, whatever each site's setting is. The setting itself is not changed:
 * that would shift how new posts sort against old ones.
 */
defined('ABSPATH') || exit;

function pb_ist(): DateTimeZone {
    static $z = null;
    return $z ??= new DateTimeZone('Asia/Kolkata');
}

function pb_ist_post_date($shown, $format, $post, string $field) {
    if (is_admin() || in_array($format, ['U', 'G'], true)) return $shown;
    $p  = get_post($post);
    $ts = $p ? get_post_time('U', true, $p) : false;
    if ($field === 'modified') $ts = $p ? get_post_modified_time('U', true, $p) : false;
    if (!$ts) return $shown;
    $fallback = str_contains(current_filter(), 'time') ? 'time_format' : 'date_format';
    return wp_date($format !== '' ? $format : get_option($fallback), (int) $ts, pb_ist());
}
add_filter('get_the_date',          fn($d, $f, $p) => pb_ist_post_date($d, (string) $f, $p, 'date'), 10, 3);
add_filter('get_the_time',          fn($d, $f, $p) => pb_ist_post_date($d, (string) $f, $p, 'date'), 10, 3);
add_filter('get_the_modified_date', fn($d, $f, $p) => pb_ist_post_date($d, (string) $f, $p, 'modified'), 10, 3);
add_filter('get_the_modified_time', fn($d, $f, $p) => pb_ist_post_date($d, (string) $f, $p, 'modified'), 10, 3);

/* wp_date() without a zone uses the site's setting; on these sites that has to be India. */
add_filter('wp_date', function ($date, $format, $timestamp, $timezone) {
    if (is_admin() || $timezone->getName() !== wp_timezone()->getName() || $timezone->getName() === 'Asia/Kolkata') return $date;
    return wp_date($format, $timestamp, pb_ist());
}, 10, 4);

/* All ten editions declared lang="en-US". */
add_filter('language_attributes', function ($out) {
    if (is_admin()) return $out;
    return preg_replace('/lang="[^"]*"/', 'lang="' . pb_current_edition() . '-IN"', $out);
}, 20);
