<?php
defined('ABSPATH') || exit;

/**
 * PaisaBot Editorial — functions.php
 * v3.1.3 — slug-safe category URLs, focus-visible, reduced-motion, print styles
 */

/* ════════════════════════════════════════════════════════════════════════
   ONE-TIME SITE SETUP — runs on first page load, marks itself done
   ════════════════════════════════════════════════════════════════════════ */
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/pages.php';
require get_template_directory() . '/inc/numbers.php';
require get_template_directory() . '/inc/home.php';
require get_template_directory() . '/inc/story-links.php';
require get_template_directory() . '/inc/analytics.php';
require get_template_directory() . '/inc/time-language.php';
require get_template_directory() . '/inc/news-seo.php';

/* One-time branding repair: the editions were titled "English"/"Hindi"/…
   which poisoned every <title> and og:site_name. Brand = PaisaBot. */
add_action('init', 'pb_branding_fix', 2);
function pb_branding_fix(): void {
    if (get_option('pb_branding_v1')) return;
    if (in_array(get_option('blogname'), ['English', 'Hindi', 'Malayalam', 'Telugu'], true)) {
        update_option('blogname', 'PaisaBot');
    }
    if (!get_option('blogdescription') || get_option('blogdescription') === 'Just another WordPress site') {
        update_option('blogdescription', 'Economic Intelligence');
    }
    update_option('pb_branding_v1', '1');
}

add_action('init', 'aiv_auto_setup', 1);
function aiv_auto_setup(): void {
    if (get_option('aiv_setup_v2')) return;

    $lang = substr(get_locale(), 0, 2);  /* hi / ml / te */

    /* ── Categories ──────────────────────────────────────────────── */
    $cats = [
        ['slug'=>'markets',       'en'=>'Markets',        'hi'=>'बाज़ार',          'ml'=>'വിപണികൾ',         'te'=>'మార్కెట్లు'],
        ['slug'=>'policy',        'en'=>'Policy',         'hi'=>'नीति',           'ml'=>'നയം',              'te'=>'విధానం'],
        ['slug'=>'banking',       'en'=>'Banking',        'hi'=>'बैंकिंग',         'ml'=>'ബാങ്കിംഗ്',        'te'=>'బ్యాంకింగ్'],
        ['slug'=>'economy',       'en'=>'Economy',        'hi'=>'अर्थव्यवस्था',    'ml'=>'സമ്പദ്‌വ്യവസ്ഥ',  'te'=>'ఆర్థిక వ్యవస్థ'],
        ['slug'=>'global',        'en'=>'Global',         'hi'=>'वैश्विक',         'ml'=>'ആഗോളം',            'te'=>'గ్లోబల్'],
        ['slug'=>'foreign-policy','en'=>'Foreign Policy', 'hi'=>'विदेश नीति',      'ml'=>'വിദേശ നയം',        'te'=>'విదేశ విధానం'],
        ['slug'=>'technology',    'en'=>'Technology',     'hi'=>'प्रौद्योगिकी',    'ml'=>'സാങ്കേതികവിദ്യ',  'te'=>'సాంకేతికత'],
        ['slug'=>'opinion',       'en'=>'Opinion',        'hi'=>'राय',            'ml'=>'അഭിപ്രായം',        'te'=>'అభిప్రాయం'],
        ['slug'=>'breaking',      'en'=>'Breaking',       'hi'=>'ब्रेकिंग',        'ml'=>'ബ്രേക്കിംഗ്',      'te'=>'బ్రేకింగ్'],
    ];
    foreach ($cats as $c) {
        if (!term_exists($c['slug'], 'category')) {
            wp_insert_term($c[$lang] ?? $c['en'], 'category', ['slug' => $c['slug']]);
        }
    }

    /* ── Pages ───────────────────────────────────────────────────── */
    $pages = [
        ['slug'=>'about',           'en'=>'About PaisaBot',       'hi'=>'PaisaBot के बारे में',  'ml'=>'PaisaBot-യെ കുറിച്ച്', 'te'=>'PaisaBot గురించి',
         'body'=>'<h2>India\'s Trusted Economic Intelligence Platform</h2><p>PaisaBot is a multilingual economic and financial news platform delivering trusted, accurate, and timely reporting in Hindi, Malayalam, and Telugu.</p>'],
        ['slug'=>'contact',         'en'=>'Contact',               'hi'=>'संपर्क करें',            'ml'=>'ബന്ധപ്പെടുക',           'te'=>'సంప్రదించండి',
         'body'=>'<h2>Get in Touch</h2><p>Editorial: <strong>editorial@paisabot.com</strong></p><p>Advertising: <strong>partnerships@paisabot.com</strong></p>'],
        ['slug'=>'privacy-policy',  'en'=>'Privacy Policy',        'hi'=>'गोपनीयता नीति',          'ml'=>'സ്വകാര്യതാ നയം',       'te'=>'గోప్యతా విధానం',
         'body'=>'<h2>Privacy Policy</h2><p>PaisaBot collects minimal data and does not sell personal information. Contact editorial@paisabot.com to request data deletion.</p>'],
        ['slug'=>'disclaimer',      'en'=>'Disclaimer',            'hi'=>'अस्वीकरण',               'ml'=>'നിരാകരണം',             'te'=>'నిరాకరణ',
         'body'=>'<h2>Disclaimer</h2><p>Content on PaisaBot is for informational purposes only and does not constitute financial advice. Always consult a qualified advisor before making investment decisions.</p>'],
        ['slug'=>'editorial-policy','en'=>'Editorial Policy',      'hi'=>'संपादकीय नीति',          'ml'=>'എഡിറ്റോറിയൽ നയം',      'te'=>'సంపాదకీయ విధానం',
         'body'=>'<h2>Editorial Policy</h2><p>PaisaBot\'s editorial coverage is fully independent of advertising. We verify all facts before publication and publish corrections transparently.</p>'],
        ['slug'=>'subscribe',       'en'=>'Subscribe',             'hi'=>'सदस्यता लें',            'ml'=>'സബ്‌സ്‌ക്രൈബ് ചെയ്യൂ',  'te'=>'సభ్యత్వం పొందండి',
         'body'=>'<h2>Subscribe to PaisaBot</h2><p>Get daily economic and financial news in your language. Email <strong>subscribe@paisabot.com</strong>.</p>'],
        ['slug'=>'stock-analysis',  'en'=>'Stock Analysis',        'hi'=>'स्टॉक विश्लेषण',         'ml'=>'സ്റ്റോക്ക് വിശകലനം',    'te'=>'స్టాక్ విశ్లేషణ',
         'body'=>'<h2>Stock Analysis</h2><p><a href="https://analyse.paisabot.com" target="_blank" rel="noopener">Open Stock Analyser →</a></p><p>Technical charts, MACD, RSI, StochRSI, support and resistance levels.</p>'],
        ['slug'=>'markets-pro',     'en'=>'Markets Pro',           'hi'=>'मार्केट्स प्रो',          'ml'=>'മാർക്കറ്റ്സ് പ്രോ',     'te'=>'మార్కెట్స్ ప్రో',
         'body'=>'<h2>Markets Pro</h2><p><strong>Coming Soon.</strong> Join the waitlist: <strong>pro@paisabot.com</strong></p>'],
    ];
    foreach ($pages as $p) {
        if (!get_page_by_path($p['slug'])) {
            wp_insert_post([
                'post_title'     => $p[$lang] ?? $p['en'],
                'post_name'      => $p['slug'],
                'post_content'   => $p['body'],
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
            ]);
        }
    }

    /* ── Generate Application Password ───────────────────────────── */
    $user = get_user_by('login', 'admin');
    if ($user && class_exists('WP_Application_Passwords')) {
        $existing = WP_Application_Passwords::get_user_application_passwords($user->ID);
        $has = array_filter($existing, fn($p) => $p['name'] === 'aiv-api');
        if (!$has) {
            $result = WP_Application_Passwords::create_new_application_password($user->ID, ['name' => 'aiv-api']);
            if (!is_wp_error($result)) {
                /* Store once for admin to copy */
                update_option('aiv_new_app_pass', $result[0]);
            }
        }
    }

    update_option('aiv_setup_v2', '1');
}

/* Show generated app password in admin once */
add_action('admin_notices', function () {
    $pw = get_option('aiv_new_app_pass');
    if (!$pw || !current_user_can('manage_options')) return;
    echo '<div class="notice notice-success"><p>';
    printf(
        '<strong>PaisaBot Setup:</strong> Application password generated for <code>admin</code>: <code>%s</code> &mdash; copy this to <code>.wp-credentials</code>.',
        esc_html($pw)
    );
    echo '</p></div>';
    delete_option('aiv_new_app_pass');
});

/* ════════════════════════════════════════════════════════════════════════
   SETUP
   ════════════════════════════════════════════════════════════════════════ */
function aivartha_setup() {
    load_theme_textdomain('aivartha', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','style','script']);
    add_theme_support('automatic-feed-links');
    add_theme_support('custom-logo', ['height'=>60,'width'=>200,'flex-height'=>true,'flex-width'=>true]);

    set_post_thumbnail_size(800, 450, true);
    add_image_size('aiv-hero',    1200, 630, true);
    add_image_size('aiv-mid',     600,  450, true);
    add_image_size('aiv-card',    600,  338, true);
    add_image_size('aiv-banking', 800,  500, true);
    add_image_size('aiv-thumb',   180,  135, true);

    register_nav_menus([
        'primary' => __('Primary Navigation', 'aivartha'),
        'footer'  => __('Footer Navigation', 'aivartha'),
    ]);
}
add_action('after_setup_theme', 'aivartha_setup');

/* ════════════════════════════════════════════════════════════════════════
   FONT LOADING (Indic-aware)
   ════════════════════════════════════════════════════════════════════════ */
function aivartha_font_url(): string {
    $script = get_option('aivartha_script', '');
    $locale = get_locale();
    // Trimmed weights + dropped the Source Serif optical-size axis: ~377KB → ~155KB
    // of fonts, the main LCP lever (the hero headline was blocked on the font swap).
    $g = 'Inter:wght@400;600;700;800&family=Source+Serif+4:wght@400;600;700&family=JetBrains+Mono:wght@400';

    if ($script === 'malayalam' || str_starts_with($locale, 'ml')) {
        $g .= '&family=Noto+Sans+Malayalam:wght@400;500;600;700;800';
        $v = "'Noto Sans Malayalam'";
    } elseif ($script === 'hindi' || str_starts_with($locale, 'hi')) {
        $g .= '&family=Noto+Sans+Devanagari:wght@400;500;600;700;800';
        $v = "'Noto Sans Devanagari'";
    } elseif ($script === 'telugu' || str_starts_with($locale, 'te')) {
        $g .= '&family=Noto+Sans+Telugu:wght@400;500;600;700;800';
        $v = "'Noto Sans Telugu'";
    } else {
        $v = "'Inter'";
    }
    wp_add_inline_style('aivartha-style', ":root{--regional-font:{$v};}");
    return "https://fonts.googleapis.com/css2?family={$g}&display=swap";
}

function aivartha_enqueue() {
    // Cache-buster: the theme version, plus the file's change time so a
    // re-deploy of the same version still reaches browsers (assets are cached
    // for 7 days).
    $base = wp_get_theme()->get('Version') ?: '0';
    $dir  = get_template_directory();
    $ver_css = $base . '.' . @filemtime($dir . '/style.css');
    $ver_js  = $base . '.' . @filemtime($dir . '/assets/js/main.js');
    wp_enqueue_style('paisabot-fonts', aivartha_font_url(), [], null);
    // style.css no longer waits on the external font CSS → first paint isn't
    // gated on a Google Fonts round-trip (the LCP/FCP bottleneck).
    wp_enqueue_style('paisabot-style', get_stylesheet_uri(), [], $ver_css);
    wp_enqueue_script('paisabot-js', get_template_directory_uri() . '/assets/js/main.js', [], $ver_js, true);
    wp_enqueue_script('paisabot-live', get_template_directory_uri() . '/assets/js/live-data.js', [],
        filemtime(get_template_directory() . '/assets/js/live-data.js'), ['in_footer' => true, 'strategy' => 'defer']);
    if (is_singular()) wp_enqueue_script('comment-reply');
}
add_action('wp_enqueue_scripts', 'aivartha_enqueue');

// Load Google Fonts non-render-blocking (media=print → swap to all onload) so
// first paint doesn't block on the external font stylesheet. display=swap
// already renders text in the fallback face immediately, then swaps in.
add_filter('style_loader_tag', function ($tag, $handle) {
    if ($handle !== 'paisabot-fonts') return $tag;
    $out = preg_replace('/\smedia=([\'"])all\1/', ' media="print" onload="this.media=\'all\'"', $tag);
    // <noscript> fallback for JS-disabled clients
    $noscript = '<noscript>' . preg_replace('/\smedia=([\'"])all\1/', '', $tag) . '</noscript>';
    return $out . $noscript;
}, 10, 2);

/* ════════════════════════════════════════════════════════════════════════
   WIDGET AREAS
   - Main sidebar
   - 5 ad zones (paste any HTML/JS ad code, GAM, AdSense, etc.)
   ════════════════════════════════════════════════════════════════════════ */
function aivartha_widgets() {
    $args = [
        'before_widget' => '<section class="widget %2$s">',
        'after_widget'  => '</div></section>',
        'before_title'  => '<div class="widget-hd">',
        'after_title'   => '</div><div class="widget-body">',
    ];
    register_sidebar(array_merge($args, ['name' => __('Article Sidebar', 'aivartha'), 'id' => 'sidebar-1']));
    register_sidebar(array_merge($args, ['name' => __('Footer Column 4', 'aivartha'), 'id' => 'footer-4']));

    // Ad zones — empty wrappers; paste your GAM/AdSense code via Appearance > Widgets
    $ads = [
        ['ad-leaderboard',             __('Ad — Leaderboard (below front-page hero)',         'paisabot')],
        ['ad-leaderboard-pulse',       __('Ad — Wide sponsor (between Markets Pulse & Briefing)', 'paisabot')],
        ['ad-leaderboard-voices-top',  __('Ad — Wide sponsor (above Voices)',                  'paisabot')],
        ['ad-leaderboard-voices',      __('Ad — Wide sponsor (below Voices)',                  'paisabot')],
        ['ad-mpu',                     __('Ad — MPU 300×250 (in briefing sidebar)',           'paisabot')],
        ['ad-native',                  __('Ad — Native / Sponsored card',                      'paisabot')],
        ['ad-skyscraper',              __('Ad — Skyscraper 160×600 (article sidebar)',        'paisabot')],
        ['ad-sticky',                  __('Ad — Sticky footer bar',                            'paisabot')],
        ['ad-in-article',              __('Ad — In-article (after 3rd paragraph)',            'paisabot')],
    ];
    foreach ($ads as [$id, $name]) {
        register_sidebar([
            'name'          => $name,
            'id'            => $id,
            'description'   => __('Paste any HTML/JS ad code as a Custom HTML widget.', 'aivartha'),
            'before_widget' => '<div class="ad-widget">',
            'after_widget'  => '</div>',
            'before_title'  => '',
            'after_title'   => '',
        ]);
    }
}
add_action('widgets_init', 'aivartha_widgets');

/* ════════════════════════════════════════════════════════════════════════
   ICON SPRITE HELPER (unchanged from v2)
   ════════════════════════════════════════════════════════════════════════ */
/* ── Editions: the 10 language sites, one list used by the switcher ─── */
function pb_editions(): array {
    return [
        'en' => ['home' => 'https://www.paisabot.com', 'native' => 'English',   'english' => 'English'],
        'hi' => ['home' => 'https://hi.paisabot.com',  'native' => 'हिन्दी',      'english' => 'Hindi'],
        'ml' => ['home' => 'https://ml.paisabot.com',  'native' => 'മലയാളം',    'english' => 'Malayalam'],
        'te' => ['home' => 'https://tel.paisabot.com', 'native' => 'తెలుగు',     'english' => 'Telugu'],
        'ta' => ['home' => 'https://ta.paisabot.com',  'native' => 'தமிழ்',      'english' => 'Tamil'],
        'mr' => ['home' => 'https://mr.paisabot.com',  'native' => 'मराठी',      'english' => 'Marathi'],
        'gu' => ['home' => 'https://gu.paisabot.com',  'native' => 'ગુજરાતી',    'english' => 'Gujarati'],
        'kn' => ['home' => 'https://kn.paisabot.com',  'native' => 'ಕನ್ನಡ',      'english' => 'Kannada'],
        'bn' => ['home' => 'https://bn.paisabot.com',  'native' => 'বাংলা',      'english' => 'Bengali'],
        'or' => ['home' => 'https://or.paisabot.com',  'native' => 'ଓଡ଼ିଆ',      'english' => 'Odia'],
    ];
}

/* Which edition this site is, from its own host (works whatever the locale setting) */
function pb_current_edition(): string {
    $host = parse_url(home_url('/'), PHP_URL_HOST) ?: '';
    foreach (pb_editions() as $code => $e) {
        if (parse_url($e['home'], PHP_URL_HOST) === $host) return $code;
    }
    if ($host === 'paisabot.com') return 'en';
    return 'en';
}

function aiv_icon(string $id, string $cls = ''): string {
    $a    = $cls ? " class=\"{$cls}\"" : '';
    $href = str_starts_with($id, 'i-') ? "#{$id}" : "#i-{$id}";
    return "<svg{$a} aria-hidden=\"true\"><use href=\"{$href}\"/></svg>";
}

/* Sections the pipeline files stories under (news-pipeline sections.py). Created once per edition: the
   regional sites had only Markets and Blog, so everything else fell into Blog (QA R21). An empty one is
   never linked, see pb_menu_sections(). Names are English on every edition (owner's decision). */
add_action('init', function () {
    if (get_option('pb_sections_v1') === '1') return;
    foreach (['Markets', 'Stocks', 'Economy', 'Policy', 'Banking', 'Global', 'Personal Finance', 'Technology'] as $name) {
        $slug = sanitize_title($name);
        if (!term_exists($slug, 'category')) wp_insert_term($name, 'category', ['slug' => $slug]);
    }
    update_option('pb_sections_v1', '1', true);
}, 3);

/* Of these sections (slug => label), the ones this edition has stories in: slug => [label, url].
   A menu never opens an empty page (QA R23, R32). */
function pb_menu_sections(array $want): array {
    $out = [];
    foreach ($want as $slug => $label) {
        $c = get_category_by_slug($slug);
        if ($c && $c->count > 0) $out[$slug] = ['label' => $label, 'url' => get_category_link($c->term_id)];
    }
    return $out;
}

/* Category badge — anchor (don't nest inside other <a>) */
function aiv_cat(int $id = 0, string $extra = ''): void {
    $cats = get_the_category($id ?: get_the_ID());
    if (!$cats) return;
    $c   = $cats[0];
    $cls = trim('cat-tag cat-' . sanitize_html_class($c->slug) . ' ' . $extra);
    echo '<a href="' . esc_url(get_category_link($c->term_id)) . '" class="' . esc_attr($cls) . '" rel="category">' . esc_html($c->name) . '</a>';
}

/* Category badge — span (safe inside <a>) */
function aiv_cat_span(int $id = 0, string $extra = ''): void {
    $cats = get_the_category($id ?: get_the_ID());
    if (!$cats) return;
    $c   = $cats[0];
    $cls = trim('cat-tag cat-' . sanitize_html_class($c->slug) . ' ' . $extra);
    echo '<span class="' . esc_attr($cls) . '">' . esc_html($c->name) . '</span>';
}

function aiv_read_time(int $id = 0): string {
    $text = wp_strip_all_tags(get_post_field('post_content', $id ?: get_the_ID()));
    $wpm  = in_array(get_option('aivartha_script', ''), ['malayalam','hindi','telugu']) ? 170 : 220;
    $wc   = str_word_count($text) ?: (mb_strlen($text) / 5);
    return max(1, (int) ceil($wc / $wpm)) . ' min';
}

/** A story without its own picture gets a text-only card: no stand-in image (QA R27). */
function aiv_placeholder(): string {
    return '';
}

function aiv_initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last  = mb_substr(end($parts) ?? '', 0, 1);
    return strtoupper($first . $last);
}

/* ════════════════════════════════════════════════════════════════════════
   CONTENT-CURATION HELPERS — replace mock data with real queries
   All return arrays of WP_Post (or stdClass for non-post data).
   Override these in a child theme to wire to your CMS structure.
   ════════════════════════════════════════════════════════════════════════ */

/** Top story (hero lead): a sticky post if it is fresh and on the business beat, else the newest that is. */
function aiv_top_story(): ?WP_Post {
    foreach (get_option('sticky_posts', []) as $id) {
        $p = get_post($id);
        if ($p && $p->post_status === 'publish' && pb_age_hours($p) <= PB_FRESH_HOURS
            && has_category(PB_LEAD_SECTIONS, $p) && !pb_is_offbeat($p) && !pb_is_untranslated($p)) {
            pb_home_state($p);
            return $p;
        }
    }
    foreach ([PB_FRESH_HOURS, PB_MAX_AGE_HOURS] as $h) {
        $p = pb_pick(PB_LEAD_SECTIONS, 1, ['hours' => $h, 'offbeat' => false]);
        if ($p) return $p[0];
    }
    return null;
}

/** Front-page MID story (right of lead) */
function aiv_mid_story(int $exclude = 0): ?WP_Post {
    return pb_pick(['markets', 'stocks'], 1, ['offbeat' => false])[0] ?? null;
}

/** Front-page RIGHT column — one story from each of several sections, then the newest */
function aiv_right_stories(array $exclude = [], int $n = 4): array {
    $out = [];
    foreach ([['banking'], ['global', 'global-markets'], ['economy', 'policy'], ['technology', 'personal-finance']] as $s) {
        if (count($out) < $n) $out = array_merge($out, pb_pick($s, 1, ['hours' => PB_FRESH_HOURS]));
    }
    return count($out) < $n ? array_merge($out, pb_pick([], $n - count($out))) : $out;
}

/** The Briefing: posts tagged "briefing" in the last 48 hours, topped up with the newest business stories */
function aiv_briefing_posts(int $n = 5): array {
    $out = [];
    $tagged = get_posts(['numberposts' => $n, 'tag' => 'briefing', 'category_name' => implode(',', PB_LEAD_SECTIONS),
        'date_query' => [['column' => 'post_date_gmt', 'after' => gmdate('Y-m-d H:i:s', time() - PB_FRESH_HOURS * 3600)]]]);
    foreach ($tagged as $p) {
        if (isset(pb_home_state()['keys'][pb_story_key($p)]) || pb_is_offbeat($p) || pb_is_untranslated($p)) continue;
        pb_home_state($p);
        $out[] = $p;
    }
    return array_merge($out, pb_pick(PB_LEAD_SECTIONS, $n - count($out), ['offbeat' => false]));
}

/** Opinion columns ("Voices") */
function aiv_voices_posts(int $n = 4): array {
    return pb_pick(['opinion'], $n);
}

/** Banking feature + 3 secondary rows, last 48 hours only */
function aiv_banking_posts(int $n = 4): array {
    return pb_section_posts(['banking'], $n);
}

/** Global cells, last 48 hours only */
function aiv_global_posts(int $n = 4): array {
    return pb_section_posts(['global', 'global-markets'], $n);
}

/* ════════════════════════════════════════════════════════════════════════
   MARKET-DATA HELPERS — empty by default, filled from api.paisabot.com by
   mu-plugins/paisabot-market-movers.php. Until 4.3.5 these returned sample
   numbers from 2024 (NIFTY 22,450, USD/INR 83.45, invented headlines and
   "By the Numbers" facts); with the API down they showed as if live. Now an
   outage leaves a block empty and the templates hide it.
   ════════════════════════════════════════════════════════════════════════ */

/** Top-bar ticker: [['n'=>name,'p'=>price,'c'=>'+1.2%','up'=>bool], ...] */
function aiv_market_items(): array {
    return apply_filters('aiv_market_items', []);
}

/** Dateline: edition line + live NIFTY/SENSEX/USD-INR (empty strings hide them) */
function aiv_dateline_data(): array {
    return apply_filters('aiv_dateline', [
        'vol'      => 'Vol. IV · No. ',
        'edition'  => __('National Edition', 'aivartha'),
        'weather'  => '',
        'sensex'   => '',
        'nifty'    => '',
        'rupee'    => '',
    ]);
}

/** Markets Pulse — NSE sector heatmap: [['name','pct','up','large'?,'sub'?], ...] */
function aiv_heatmap_data(): array {
    return apply_filters('aiv_heatmap', []);
}

/** Key indices in pulse-band right column: [['name','value','chg','up'], ...] */
function aiv_pulse_indices(): array {
    return apply_filters('aiv_pulse_indices', []);
}

/** "By the Numbers" sidebar card: [['figure','unit','label','accent'], ...]. No source yet. */
function aiv_numbers_today(): array {
    return apply_filters('aiv_numbers', []);
}

/** Index-led stories strip: [['symbol','value','chg','up','cat','title','url'], ...] */
function aiv_index_stories(): array {
    return apply_filters('aiv_index_stories', []);
}

/** Global region cells (index stat per cell, optional): [['region','flag','stat','up','pct'], ...] */
function aiv_global_cells(): array {
    return apply_filters('aiv_global_cells', []);
}

/** Top stocks for the Markets Pulse grid: [['ticker','name','price','chg','up','sector'], ...] */
function aiv_stock_list(): array {
    return apply_filters('aiv_stock_list', []);
}

/* Sector heatmap scale (QA R9): below −0.05% red, above +0.05% green,
   neutral between. The same steps are drawn as the legend. */
function pb_hm_scale(): array {
    return [['#A82A20', '≤ −2%'], ['#D45A4A', '−2 to −1%'], ['#E68A82', '−1 to −0.05%'],
            ['#8A94A6', '−0.05 to +0.05%'],
            ['#7BC09A', '+0.05 to +1%'], ['#3FA268', '+1 to +2%'], ['#1A7A4A', '≥ +2%']];
}
function pb_hm_color(?float $v): string {
    if ($v === null) return '#4B5563';               // no figure for this period
    $s = pb_hm_scale();
    if ($v < -0.05) return $v <= -2 ? $s[0][0] : ($v <= -1 ? $s[1][0] : $s[2][0]);
    if ($v <= 0.05) return $s[3][0];
    return $v >= 2 ? $s[6][0] : ($v >= 1 ? $s[5][0] : $s[4][0]);
}
function pb_hm_fmt(?float $v): string {
    if ($v === null) return '—';
    return ($v >= 0 ? '+' : '−') . number_format(abs($v), 2) . '%';
}

/** Breaking news bar */
function aiv_breaking(): array {
    $opt = ['hours' => PB_FRESH_HOURS, 'offbeat' => false, 'mark' => false];
    return pb_pick(['breaking'], 10, $opt) ?: pb_pick(PB_LEAD_SECTIONS, 10, $opt);
}

/* ════════════════════════════════════════════════════════════════════════
   BODY CLASS + LANG
   ════════════════════════════════════════════════════════════════════════ */
add_filter('body_class', function($c) {
    $c[] = 'script-' . sanitize_html_class(get_option('aivartha_script', 'latin'));
    return $c;
});

add_filter('excerpt_length', fn() => 22, 999);
add_filter('excerpt_more',   fn() => '…');

/* ════════════════════════════════════════════════════════════════════════
   IN-ARTICLE AD INJECTION
   Injects the "ad-in-article" widget area after the 3rd paragraph of every
   single post. If the widget area is empty, nothing renders.
   ════════════════════════════════════════════════════════════════════════ */
add_filter('the_content', function ($content) {
    if (!is_singular('post') || !is_main_query() || !is_active_sidebar('ad-in-article')) {
        return $content;
    }
    $needle = '</p>';
    $count  = 0; $offset = 0;
    while (($pos = strpos($content, $needle, $offset)) !== false) {
        $count++;
        if ($count === 3) {
            ob_start();
            get_template_part('template-parts/ads/in-article');
            $ad = ob_get_clean();
            return substr_replace($content, $needle . $ad, $pos, strlen($needle));
        }
        $offset = $pos + strlen($needle);
    }
    return $content;
});

/* ════════════════════════════════════════════════════════════════════════
   ADMIN — onboarding nudge
   ════════════════════════════════════════════════════════════════════════ */
add_action('admin_notices', function() {
    $screen = get_current_screen();
    if (!$screen || $screen->base !== 'dashboard') return;
    if (get_option('aivartha_setup_dismissed')) return;
    $url = admin_url('widgets.php');
    echo '<div class="notice notice-info is-dismissible">
        <p><strong>PaisaBot Editorial v3</strong> is active. Configure your editorial sections:</p>
        <ol style="margin-left:20px">
            <li>Create categories: <code>markets</code>, <code>policy</code>, <code>banking</code>, <code>economy</code>, <code>global</code>, <code>foreign-policy</code>, <code>technology</code>, <code>opinion</code>, <code>breaking</code></li>
            <li>Tag 5 articles with <code>briefing</code> to populate the homepage Briefing block</li>
            <li>Mark today\'s top story as <em>Sticky</em> for the Front Page lead</li>
            <li><a href="' . esc_url($url) . '">Paste ad codes</a> into the 6 ad zones (Leaderboard, MPU, Native, Skyscraper, Sticky, In-article)</li>
        </ol>
    </div>';
});


/* After a theme deploy, empty the LiteSpeed page cache once: pages are cached
   for 7 days, so visitors otherwise keep getting the old header (6 Dec 2026:
   the old Sign in link stayed live on www.paisabot.com after 4.3.3). */
add_action('init', function () {
    $ver = wp_get_theme()->get('Version');
    if (get_option('pb_theme_cache_ver') === $ver) return;
    update_option('pb_theme_cache_ver', $ver, true);
    do_action('litespeed_purge_all');
});
