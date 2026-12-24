<?php
/**
 * Built-in pages — About, Editorial Policy, Contact, Disclaimer, Privacy,
 * Terms, Subscribe/Newsletter and My Account, served by the theme on every
 * edition in that edition's language (text in inc/pages/<lang>.json, English
 * fallback per page). They no longer depend on a WordPress page existing in
 * each site's database: on 15 Dec 2026 /privacy-policy, /subscribe and
 * /newsletter were 404 on every edition and /account redirected to a story.
 *
 * Menus and buttons stay in English on every edition (owner's decision);
 * page text is content and follows the edition's language.
 */
defined('ABSPATH') || exit;

const PB_PAGES_UPDATED = '2026-12-15';

/* Path → page key. Aliases point at the same text. */
function pb_builtin_routes(): array {
    return [
        'about'            => 'about',
        'about-us'         => 'about',
        'editorial-policy' => 'editorial-policy',
        'corrections'      => 'corrections',
        'contact'          => 'contact',
        'contact-us'       => 'contact',
        'disclaimer'       => 'disclaimer',
        'privacy-policy'   => 'privacy-policy',
        'privacy'          => 'privacy-policy',
        'terms'            => 'terms',
        'terms-of-use'     => 'terms',
        'subscribe'        => 'subscribe',
        'newsletter'       => 'subscribe',
        'account'          => 'account',
        'account/settings' => 'account',
    ];
}

/* Paths that belong to another Paisabot site. */
function pb_offsite_routes(): array {
    return [
        'markets'        => 'https://markets.paisabot.com/?view=indian',
        'markets-pro'    => 'https://markets.paisabot.com/?view=indian',
    ];
}

function pb_page_text(string $key): array {
    static $cache = [];
    $lang = pb_current_edition();
    foreach ([$lang, 'en'] as $l) {
        if (!isset($cache[$l])) {
            $f = get_template_directory() . "/inc/pages/{$l}.json";
            $cache[$l] = is_readable($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        if (!empty($cache[$l][$key])) return $cache[$l][$key];
    }
    return [];
}

/** Company name, address, editor and grievance officer (inc/company.json). An empty field is not shown. */
function pb_company(): array {
    $d = json_decode((string) @file_get_contents(get_template_directory() . '/inc/company.json'), true);
    return array_filter(array_map(fn($v) => trim((string) $v), is_array($d) ? $d : []));
}

/** Corrected stories, newest first (inc/corrections.json: date, lang, url, what). */
function pb_corrections(): array {
    $d = json_decode((string) @file_get_contents(get_template_directory() . '/inc/corrections.json'), true) ?: [];
    usort($d, fn($a, $b) => strcmp($b['date'], $a['date']));
    return $d;
}

/* Never send a reader to a "closest match" story for a URL that does not exist. */
add_filter('do_redirect_guess_404_permalink', '__return_false');

function pb_request_path(): string {
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = (string) parse_url(home_url('/'), PHP_URL_PATH);
    if ($base && $base !== '/' && str_starts_with($path, $base)) $path = substr($path, strlen($base));
    return strtolower(trim(rawurldecode($path), '/'));
}

add_action('template_redirect', function () {
    $path = pb_request_path();

    if (isset(pb_offsite_routes()[$path])) {
        wp_redirect(pb_offsite_routes()[$path], 302);
        exit;
    }

    $routes = pb_builtin_routes();
    if (!isset($routes[$path])) return;
    $key = $routes[$path];

    if ($key === 'subscribe' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        pb_newsletter_handle_post();
        exit;
    }

    global $wp_query;
    $wp_query->is_404 = false;
    status_header(200);
    nocache_headers();   // account state and the form message must not be cached
    $GLOBALS['pb_builtin_key'] = $key;
    add_filter('pre_get_document_title', function () use ($key) {
        $t = pb_page_text($key)['title'] ?? '';
        return $t ? $t . ' – ' . pb_seo_site_name() : pb_seo_site_name();
    });
    if ($key === 'account') {
        add_action('wp_head', fn() => print('<meta name="robots" content="noindex,follow">' . "\n"), 1);
    }
    include get_template_directory() . '/template-parts/builtin-page.php';
    exit;
}, 0);

/* ── Newsletter list ─────────────────────────────────────────────────── */
function pb_newsletter_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'pb_newsletter';
}

add_action('init', function () {
    if (get_option('pb_newsletter_db') === '1') return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . pb_newsletter_table() . ' (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        email varchar(190) NOT NULL,
        list varchar(20) NOT NULL DEFAULT \'daily\',
        lang varchar(5) NOT NULL DEFAULT \'en\',
        consent_at datetime NOT NULL,
        unsubscribed_at datetime NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY email_list (email,list)
    ) ' . $wpdb->get_charset_collate() . ';');
    update_option('pb_newsletter_db', '1', true);
});

function pb_newsletter_handle_post(): void {
    $back  = home_url('/subscribe/');
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $list  = in_array($_POST['freq'] ?? '', ['daily', 'markets', 'weekend'], true) ? $_POST['freq'] : 'daily';
    // honeypot: a hidden field people never fill
    if (!empty($_POST['website'])) { wp_safe_redirect(add_query_arg('subscribed', '1', $back)); return; }
    if (!is_email($email) || empty($_POST['consent'])) {
        wp_safe_redirect(add_query_arg('subscribed', '0', $back));
        return;
    }
    global $wpdb;
    $wpdb->query($wpdb->prepare(
        'INSERT INTO ' . pb_newsletter_table() . ' (email, list, lang, consent_at) VALUES (%s, %s, %s, %s)
         ON DUPLICATE KEY UPDATE consent_at = VALUES(consent_at), unsubscribed_at = NULL',
        strtolower($email), $list, pb_current_edition(), current_time('mysql', true)
    ));
    wp_safe_redirect(add_query_arg('subscribed', '1', $back));
}
