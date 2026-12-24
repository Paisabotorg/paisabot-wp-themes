<?php
/**
 * Google Analytics, only after the reader agrees (QA round 3, Q15).
 *
 * No page asks for Google's script until the reader presses Accept: assets/js/analytics.js adds it then.
 * The measurement ID is the WordPress option "pb_ga_id" (or PB_GA_ID in wp-config.php). Without one there
 * is no analytics and no question. Do not add a Google tag any other way: it would set cookies unasked.
 */
defined('ABSPATH') || exit;

function pb_analytics_id(): string {
    $id = defined('PB_GA_ID') ? (string) PB_GA_ID : (string) get_option('pb_ga_id', '');
    return preg_match('/^G-[A-Z0-9]{6,14}$/', $id) ? $id : '';
}

add_action('wp_enqueue_scripts', function () {
    $f = '/assets/js/analytics.js';
    wp_enqueue_script('pb-analytics', get_template_directory_uri() . $f, [], (string) @filemtime(get_template_directory() . $f), true);
});
