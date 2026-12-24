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

defined('PB_MM_API') || define('PB_MM_API', 'https://api.paisabot.com');   // overridable for local tests
const PB_MM_TTL   = 30;     // transient seconds (the API labels freshness itself)

const PB_MM_KEEP  = 600;    // an older copy may stand in this long while a new one is fetched

/**
 * GET a JSON path from the API, cached. Returns array|null.
 *
 * A reader never waits for a refresh (QA round 3, Q20): a copy older than PB_MM_TTL is used as it is and a
 * new one is fetched after the page has been sent. live-data.js puts today's figures on the page anyway.
 */
function pb_mm_get(string $path): ?array {
    $hit = get_transient('pb_mm2_' . md5($path));
    if (!is_array($hit) || !isset($hit['at'])) return pb_mm_fetch($path);      // nothing yet: ask now
    if (time() - $hit['at'] > ($hit['data'] ? PB_MM_TTL : 20)) pb_mm_refresh_later($path);
    return $hit['data'] ?: null;
}

function pb_mm_fetch(string $path): ?array {
    $res  = wp_remote_get(PB_MM_API . $path, ['timeout' => 3, 'headers' => ['Accept' => 'application/json']]);
    $ok   = !is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200;
    $data = $ok ? json_decode(wp_remote_retrieve_body($res), true) : null;
    $data = is_array($data) ? $data : [];
    set_transient('pb_mm2_' . md5($path), ['at' => time(), 'data' => $data], PB_MM_KEEP);   // a failure is kept too: no retry on every page
    return $data ?: null;
}

function pb_mm_refresh_later(string $path): void {
    static $paths = [];
    if (!$paths) add_action('shutdown', function () use (&$paths) {
        $todo = array_filter(array_keys($paths), function ($p) {          // one page refreshes it, not all at once
            $lock = 'pb_mm_l_' . md5($p);
            return get_transient($lock) ? false : set_transient($lock, 1, 15);
        });
        if (!$todo) return;
        if (function_exists('litespeed_finish_request')) litespeed_finish_request();
        elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        array_map('pb_mm_fetch', $todo);
    }, 1000);
    $paths[$path] = true;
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

/**
 * As-of text for one API row (QA R5/R15): "15 Dec 15:30 IST · Close",
 * "15 Dec 11:02 IST · Delayed 4 min" or "… · Real-time". The API decides the
 * label; rows from an API without labels fall back to their store time.
 */
function pb_mm_asof(array $i): string {
    $word = ($i['status'] ?? '') === 'closed' ? 'Close' : ($i['label'] ?? '');
    $when = $i['as_of_local'] ?? '';
    if (!$when && !empty($i['updated_at'])) {
        $when = wp_date('d M H:i', strtotime($i['updated_at']), new DateTimeZone('Asia/Kolkata')) . ' IST';
    }
    return trim($when . ($word ? ' · ' . $word : ''), ' ·');
}

/** The status word for a badge: LIVE only when the API says real-time. */
function pb_mm_badge(array $i): array {
    switch ($i['status'] ?? '') {
        case 'live':    return ['LIVE', 'live'];
        case 'delayed': return [$i['label'], 'delayed'];
        case 'closed':  return ['Close', 'closed'];
        default:        return ['', ''];
    }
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
            's'     => $i['symbol'],
            'name'  => $i['name'],
            'value' => $i['value'],
            'chg'   => $i['pct_change'],
            'up'    => (bool) $i['is_up'],
            'asof'  => pb_mm_asof($i),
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
        $out[] = ['s' => $i['symbol'], 'n' => $i['name'], 'p' => $i['value'],
                  'c' => $i['pct_change'], 'up' => (bool) $i['is_up'], 'asof' => pb_mm_asof($i)];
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
            's'    => $i['symbol'],
            'name' => $i['name'],
            'pct'  => $i['pct_change'],
            'up'   => (bool) $i['is_up'],
            // numeric % per tab (QA R9); null = no figure for that period
            'periods' => ['1d' => isset($i['pct']) ? (float) $i['pct'] : null,
                          '5d' => $i['pct_5d'] ?? null, '1m' => $i['pct_1m'] ?? null,
                          '1y' => $i['pct_1y'] ?? null],
            'asof' => pb_mm_asof($i),
            'status' => $i['status'] ?? '',
            'label'  => $i['label'] ?? '',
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
    if (isset($ix['NIFTY']))     $d['asof']   = pb_mm_asof($ix['NIFTY']);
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
        'CRUDEOIL'  => ['WTI CRUDE',  'Energy',      ['energy', 'commodities']],
    ];
    $out = []; $used = [];
    foreach ($map as $sym => [$label, $cat, $slugs]) {
        if (empty($ix[$sym])) continue;
        $i = $ix[$sym];
        $cell = ['s' => $sym, 'symbol' => $label, 'value' => $i['value'], 'chg' => $i['pct_change'],
                 'up' => (bool) $i['is_up'], 'cat' => $cat, 'title' => '', 'url' => home_url('/markets'),
                 'asof' => pb_mm_asof($i)];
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

/* The homepage badge and as-of line are rendered by the theme from the API's
   own labels (theme 4.3.7+); the output-buffer injection that used to sit here
   guessed NSE hours and said "LIVE" for data up to 15 min old. */
