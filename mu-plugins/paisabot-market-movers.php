<?php
/**
 * PaisaBot — Live market movers & indices on the homepage / markets page.
 *
 * Fills the theme's market-data hooks from api.paisabot.com:
 *   aiv_mktd_gainers / aiv_mktd_losers  (Markets category page)
 *   aiv_stock_list                      (homepage "Top Stocks" = Indian top gainers)
 *   aiv_pulse_indices                   (homepage "Key Indices")
 *   aiv_market_items                    (top-bar ticker)
 *   aiv_heatmap                         (NSE sector heatmap)
 *   aiv_dateline                        (SENSEX / NIFTY / USD-INR in the dateline)
 *   aiv_index_stories                   (index strip + the newest real story per topic)
 *
 * Movers are Indian stocks only (region=IN); US stocks never mix into them.
 * Responses are cached in a WP transient (90s), and the API itself is
 * nginx-cached. If the API is unreachable, the theme's defaults are EMPTY
 * (theme 4.3.5+) and each block hides itself: no sample numbers are shown.
 *
 * Uploaded to wp-content/mu-plugins/ by the deploy pipeline.
 */
defined('ABSPATH') || exit;

const PB_MM_API   = 'https://api.paisabot.com';
const PB_MM_TTL   = 90;     // transient seconds
const PB_MM_STALE = 900;    // seconds after which we badge data "Delayed"

/** GET a JSON path from the API, cached in a transient. Returns array|null. */
function pb_mm_get(string $path): ?array {
    $key  = 'pb_mm_' . md5($path);
    $hit  = get_transient($key);
    if ($hit !== false) return $hit ?: null;

    $res = wp_remote_get(PB_MM_API . $path, [
        'timeout' => 3,
        'headers' => ['Accept' => 'application/json'],
    ]);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
        set_transient($key, [], 20);   // brief negative cache; keep fallback fast
        return null;
    }
    $data = json_decode(wp_remote_retrieve_body($res), true);
    if (!is_array($data)) { set_transient($key, [], 20); return null; }
    set_transient($key, $data, PB_MM_TTL);
    return $data;
}

/** Format a numeric close for display, currency from the stock's region. */
function pb_mm_price($close, $m): string {
    $us  = is_array($m) ? (($m['region'] ?? '') === 'US' || ($m['currency'] ?? '') === 'USD')
                        : in_array($m, ['NASDAQ', 'NYSE', 'CBOE'], true);
    return ($us ? '$' : '₹') . number_format((float) $close, 2);
}

/** Format a signed percent like the theme expects: "+1.23%" / "−0.42%". */
function pb_mm_pct($pct): string {
    $p = (float) $pct;
    return ($p >= 0 ? '+' : '−') . number_format(abs($p), 2) . '%';
}

/** Fetch movers of one type, mapped to the given shape. */
function pb_mm_movers(string $type, int $limit): array {
    $d = pb_mm_get("/movers?type={$type}&limit={$limit}&region=IN");
    return ($d && !empty($d['items'])) ? $d['items'] : [];
}

// ── Markets category page: Top Gainers / Top Losers ──────────────────────────
add_filter('aiv_mktd_gainers', function ($fallback) {
    $items = pb_mm_movers('gainers', 5);
    if (!$items) return $fallback;
    return array_map(fn($m) => [
        'name'  => $m['company_name'] ?: $m['symbol'],
        'sym'   => $m['ticker'] ?? $m['symbol'],
        'price' => pb_mm_price($m['close'], $m),
        'chg'   => pb_mm_pct($m['change_pct']),
    ], $items);
});
add_filter('aiv_mktd_losers', function ($fallback) {
    $items = pb_mm_movers('losers', 5);
    if (!$items) return $fallback;
    return array_map(fn($m) => [
        'name'  => $m['company_name'] ?: $m['symbol'],
        'sym'   => $m['ticker'] ?? $m['symbol'],
        'price' => pb_mm_price($m['close'], $m),
        'chg'   => pb_mm_pct($m['change_pct']),
    ], $items);
});

// ── Homepage "Top Stocks" grid → live top gainers ────────────────────────────
add_filter('aiv_stock_list', function ($fallback) {
    $items = pb_mm_movers('gainers', 8);
    if (!$items) return $fallback;
    return array_map(fn($m) => [
        'ticker' => $m['symbol'],
        'name'   => $m['company_name'] ?: $m['symbol'],
        'price'  => pb_mm_price($m['close'], $m),
        'chg'    => pb_mm_pct($m['change_pct']),
        'up'     => (bool) $m['is_up'],
        'sector' => $m['market'],
    ], $items);
});

// ── Homepage "Key Indices" → live macro tiles (exclude sector rows) ───────────
add_filter('aiv_pulse_indices', function ($fallback) {
    $d = pb_mm_get('/indices');
    if (!$d || empty($d['items'])) return $fallback;
    $out = [];
    foreach ($d['items'] as $i) {
        if (($i['grp'] ?? '') === 'sector') continue;   // sectors → heatmap, not tiles
        $out[] = [
            'name'  => $i['name'],
            'value' => $i['value'],
            'chg'   => $i['pct_change'],
            'up'    => (bool) $i['is_up'],
        ];
    }
    return $out ?: $fallback;
});

// ── Top-bar ticker/scroller → live macro indices (% only; header drops price) ─
add_filter('aiv_market_items', function ($fallback) {
    $d = pb_mm_get('/indices');
    if (!$d || empty($d['items'])) return $fallback;
    $out = [];
    foreach ($d['items'] as $i) {
        if (($i['grp'] ?? '') === 'sector') continue;   // macro indices only
        $out[] = ['n' => $i['name'], 'p' => $i['value'],
                  'c' => $i['pct_change'], 'up' => (bool) $i['is_up']];
    }
    return $out ?: $fallback;
});

// ── Homepage "Markets Pulse" sector heatmap → live NSE sector indices ─────────
add_filter('aiv_heatmap', function ($fallback) {
    $d = pb_mm_get('/indices');
    if (!$d || empty($d['items'])) return $fallback;
    $sectors = array_values(array_filter($d['items'], fn($i) => ($i['grp'] ?? '') === 'sector'));
    if (!$sectors) return $fallback;
    return array_map(function ($i, $n) {
        $cell = [
            'name' => $i['name'],
            'pct'  => $i['pct_change'],
            'up'   => (bool) $i['is_up'],
        ];
        if ($n === 0) { $cell['large'] = true; $cell['sub'] = $i['name'] . ' · ' . $i['value']; }
        return $cell;
    }, $sectors, array_keys($sectors));
});

/** /indices rows keyed by symbol (macro + sector). */
function pb_mm_indices(): array {
    $d = pb_mm_get('/indices');
    $out = [];
    foreach (($d['items'] ?? []) as $i) $out[$i['symbol']] = $i;
    return $out;
}

// ── Dateline: SENSEX / NIFTY % and USD/INR level ─────────────────────────────
add_filter('aiv_dateline', function ($d) {
    $ix = pb_mm_indices();
    if (isset($ix['SENSEX']))    $d['sensex'] = $ix['SENSEX']['pct_change'];
    if (isset($ix['NIFTY']))     $d['nifty']  = $ix['NIFTY']['pct_change'];
    if (isset($ix['USDINR']))    $d['rupee']  = ltrim((string) $ix['USDINR']['value'], '₹');
    return $d;
});

// ── Index strip: live level + the newest published story on that topic ──────
add_filter('aiv_index_stories', function ($fallback) {
    $ix = pb_mm_indices();
    if (!$ix) return $fallback;
    // index symbol => [label, category label, WP category slugs to try]
    $map = [
        'NIFTY'     => ['NIFTY 50',   'Markets',     ['markets', 'stocks']],
        'BANKNIFTY' => ['BANK NIFTY', 'Banking',     ['banking']],
        'USDINR'    => ['USD/INR',    'Currency',    ['currency', 'economy']],
        'GOLD'      => ['GOLD',       'Commodities', ['commodities', 'markets']],
        'CRUDEOIL'  => ['CRUDE OIL',  'Energy',      ['energy', 'commodities']],
    ];
    $out = []; $used = [];
    foreach ($map as $sym => [$label, $cat, $slugs]) {
        if (empty($ix[$sym])) continue;
        $i = $ix[$sym];
        $cell = ['symbol' => $label, 'value' => $i['value'], 'chg' => $i['pct_change'],
                 'up' => (bool) $i['is_up'], 'cat' => $cat, 'title' => '', 'url' => home_url('/markets')];
        foreach ($slugs as $slug) {
            if (!get_category_by_slug($slug)) continue;
            $p = get_posts(['numberposts' => 1, 'category_name' => $slug, 'post_status' => 'publish',
                            'post__not_in' => $used, 'date_query' => [['after' => '3 days ago']]]);
            if ($p) {
                $used[] = $p[0]->ID;
                $cell['title'] = get_the_title($p[0]);
                $cell['url']   = get_permalink($p[0]);
                break;
            }
        }
        $out[] = $cell;
    }
    return $out ?: $fallback;
});

/** Is the NSE regular session open now? (weekdays 09:15–15:30 IST; holidays not modelled) */
function pb_mm_nse_open(): bool {
    $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
    if ((int) $now->format('N') >= 6) return false;
    $m = (int) $now->format('G') * 60 + (int) $now->format('i');
    return $m >= 555 && $m < 930;
}

// ── Freshness note: inject "As of HH:MM IST" (+ Delayed badge) after the
// homepage LIVE tag, without editing the theme (matches the existing
// output-buffer pattern used by paisabot-activate-theme.php). ────────────────
add_action('template_redirect', function () {
    if (!(is_home() && !is_paged())) return;
    ob_start(function ($html) {
        if (strpos($html, 'class="live-tag"') === false) return $html;
        $d = pb_mm_get('/status');
        $label = '';
        if (!pb_mm_nse_open() && !empty($d['sessions']['IN'])) {
            // Market closed: no pulsing LIVE badge, and say which session the numbers are from.
            $day   = wp_date('D j M', strtotime($d['sessions']['IN'] . ' 12:00:00 UTC'));
            $live  = '<span class="live-tag"><span class="dot"></span>LIVE</span>';
            $pos   = strpos($html, $live);
            if ($pos === false) return $html;
            $html  = substr_replace($html, '<span class="live-tag pb-closed">NSE closed</span>', $pos, strlen($live));
            return preg_replace('/(<span class="live-tag pb-closed">.*?<\/span>)/s',
                                '$1 <span class="pb-asof">Close of ' . esc_html($day) . '</span>', $html, 1);
        }
        if ($d && !empty($d['last_updated'])) {
            $ts    = strtotime($d['last_updated']);
            $stale = (time() - $ts) > PB_MM_STALE;
            $ist   = gmdate('H:i', $ts + 5 * 3600 + 1800);   // IST = UTC+5:30
            $label = ' <span class="pb-asof' . ($stale ? ' pb-stale' : '') . '">'
                   . 'As of ' . esc_html($ist) . ' IST'
                   . ($stale ? ' · Delayed' : '') . '</span>';
        }
        // insert right after the first LIVE tag
        return preg_replace('/(<span class="live-tag">.*?<\/span>)/s', '$1' . $label, $html, 1);
    });
}, 1);

add_action('wp_head', function () {
    echo '<style id="pb-mm-css">'
        . '.pb-asof{font-size:11px;font-weight:600;color:#6b7280;margin-left:8px;'
        . 'letter-spacing:.02em;text-transform:none;white-space:nowrap}'
        . '.pb-asof.pb-stale{color:#b45309}'
        . '.live-tag.pb-closed{background:#6b7280}'
        . '</style>';
}, 100);
