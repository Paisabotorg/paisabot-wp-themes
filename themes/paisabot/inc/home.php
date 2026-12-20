<?php
/**
 * Which stories the homepage may show.
 *
 * One place decides, so no block can break the rules (QA R16, R19, R21, R27, R28, CC-5):
 *   - lead and Briefing: business, markets, economy, policy, banking, personal finance only
 *   - sport, celebrity and entertainment: one slot on the whole page, never the lead
 *   - section bands: the last 48 hours, or a "no new stories" note; nothing over 30 days anywhere
 *   - a story appears once, and "-2" copies of it never do
 *   - regional editions never show an English story
 *   - a story written while its event was still running leaves the homepage after 12 hours
 */
defined('ABSPATH') || exit;

const PB_LEAD_SECTIONS = ['markets', 'stocks', 'economy', 'policy', 'banking', 'personal-finance'];
const PB_FRESH_HOURS   = 48;
const PB_MAX_AGE_HOURS = 30 * 24;
const PB_LIVE_HOURS    = 12;

/* Slugs are English on every edition, so this works on all ten. */
const PB_OFFBEAT = '/(^|-)(cricket|ipl|t20|odi|football|fifa|tennis|olympics?|psl|match|tournament|bollywood|actor|actress|film|movie|'
                 . 'box-office|celebrity|singer|horoscope|zodiac|rape|murder|wedding|viral|temple|recipe|lottery)(-|$)/';

function pb_is_offbeat(WP_Post $p): bool {
    return (bool) preg_match(PB_OFFBEAT, $p->post_name);
}

/** The same story whatever copy of it this is: the slug without WordPress's "-2". */
function pb_story_key(WP_Post $p): string {
    return preg_replace('/-\d{1,2}$/', '', $p->post_name);
}

function pb_age_hours(WP_Post $p): float {
    return (time() - (int) get_post_time('U', true, $p)) / 3600;
}

function pb_is_live_event(int $id): bool {
    return get_post_meta($id, '_pb_live_event', true) === '1';
}

/** On a regional edition: a title with no letters of that script was never translated. */
function pb_is_untranslated(WP_Post $p): bool {
    if (pb_current_edition() === 'en') return false;
    preg_match_all('/[A-Za-z]/', $p->post_title, $latin);
    preg_match_all('/[\x{0900}-\x{0D7F}]/u', $p->post_title, $native);
    return count($native[0]) < count($latin[0]) / 2;
}

/** Stories already placed on this page, and how many off-beat ones. */
function pb_home_state(?WP_Post $add = null): array {
    static $state = ['keys' => [], 'offbeat' => 0];
    if ($add) {
        $state['keys'][pb_story_key($add)] = true;
        if (pb_is_offbeat($add)) $state['offbeat']++;
    }
    return $state;
}

/**
 * Up to $n newest allowed stories, marked as used.
 * $sections: category slugs (any of), empty = all. $opt: hours, offbeat (allow), mark.
 */
function pb_pick(array $sections, int $n, array $opt = []): array {
    $opt += ['hours' => PB_MAX_AGE_HOURS, 'offbeat' => true, 'mark' => true];
    $args = [
        'posts_per_page'      => max(40, $n * 6),
        'post_status'         => 'publish',
        'ignore_sticky_posts' => 1,
        'no_found_rows'       => true,
        'date_query'          => [['column' => 'post_date_gmt', 'after' => gmdate('Y-m-d H:i:s', time() - $opt['hours'] * 3600)]],
    ];
    if ($sections) {
        $ids = array_filter(array_map(fn($s) => get_category_by_slug($s)->term_id ?? 0, $sections));
        if (!$ids) return [];
        $args['category__in'] = $ids;
    }
    $out = $seen = [];
    $cap = pb_home_state()['offbeat'];
    foreach ((new WP_Query($args))->posts as $p) {
        if (count($out) >= $n) break;
        $key = pb_story_key($p);
        if (isset(pb_home_state()['keys'][$key]) || isset($seen[$key])) continue;
        if (pb_is_untranslated($p)) continue;
        if (pb_is_live_event($p->ID) && pb_age_hours($p) > PB_LIVE_HOURS) continue;
        if (pb_is_offbeat($p)) {
            if (!$opt['offbeat'] || $cap >= 1) continue;
            $cap++;
        }
        $seen[$key] = true;
        $out[] = $p;
    }
    if ($opt['mark']) foreach ($out as $p) pb_home_state($p);
    return $out;
}

/** Section band: the last 48 hours, or [] so the template can say there is nothing new. */
function pb_section_posts(array $sections, int $n): array {
    return pb_pick($sections, $n, ['hours' => PB_FRESH_HOURS]);
}

function pb_no_new_stories(string $section, string $url): void {
    printf('<p class="pb-no-new">No new %s stories in the last 48 hours. <a href="%s">See earlier stories</a></p>',
        esc_html($section), esc_url($url));
}

/** First of these sections that exists on this edition and has stories. */
function pb_section_url(array $slugs): string {
    foreach ($slugs as $s) {
        $c = get_category_by_slug($s);
        if ($c && $c->count) return get_category_link($c->term_id);
    }
    return home_url('/?pb_view=news');
}

/* Listings (News, sections, search): one copy of each story per page. */
add_filter('the_posts', function ($posts, $q) {
    if (is_admin() || !$q->is_main_query() || $q->is_singular()) return $posts;
    $seen = [];
    return array_values(array_filter($posts, function ($p) use (&$seen) {
        $k = pb_story_key($p);
        if ($p->post_type === 'post' && isset($seen[$k])) return false;
        return $seen[$k] = true;
    }));
}, 10, 2);

/* ── Stories written during a live event (CC-5) ──────────────────────── */
add_action('init', function () {
    register_post_meta('post', '_pb_live_event', [
        'type' => 'string', 'single' => true, 'show_in_rest' => true,
        'auth_callback'     => fn($allowed, $key, $id) => current_user_can('edit_post', $id),
        'sanitize_callback' => fn($v) => $v === '1' ? '1' : '',
    ]);
});

add_filter('the_content', function ($content) {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) return $content;
    $p = get_post();
    if (!pb_is_live_event($p->ID) || pb_age_hours($p) <= PB_LIVE_HOURS) return $content;
    return '<p class="pb-live-note" lang="en">This report was written while the event was in progress.</p>' . $content;
}, 5);

/* ── Pictures (R27) ──────────────────────────────────────────────────────
   The pipeline used to attach one drawn card per category ("paisabot-markets.png"), so the same few
   pictures repeated across every page. Those count as "no picture": the story gets a text-only card. */
add_filter('has_post_thumbnail', function ($has, $post, $thumb) {
    if (!$has || !$thumb) return $has;
    return !preg_match('/^paisabot-(markets|stocks|economy-and-policy|global-markets|personal-finance|corporate|finance)(-\d+)*\.(png|webp|jpe?g)$/',
        wp_basename((string) get_attached_file($thumb)));
}, 10, 3);
