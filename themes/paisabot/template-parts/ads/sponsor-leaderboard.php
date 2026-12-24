<?php
/**
 * Full-width ad between sections. Renders only what is placed in the named widget area: no sold ad,
 * no box (QA R8, R24, round 3 Q19).
 *
 * Usage: get_template_part('template-parts/ads/sponsor-leaderboard', null, ['slot' => 'ad-leaderboard-pulse', 'kind' => 'sponsor']);
 */
$args = wp_parse_args($args ?? [], ['slot' => 'ad-leaderboard', 'kind' => 'sponsor']);

// If the named widget area is active, render that instead (advertiser GAM/AdSense)
if (!empty($args['slot']) && is_active_sidebar($args['slot'])): ?>
<aside class="leaderboard-ad lb-<?php echo esc_attr($args['kind']); ?>" aria-label="Advertisement">
  <div class="lb-rule"></div>
  <div class="lb-inner">
    <span class="ad-tag">Advertisement</span>
    <div class="lb-content lb-content-widget">
      <?php dynamic_sidebar($args['slot']); ?>
    </div>
  </div>
  <div class="lb-rule"></div>
</aside>
<?php endif; ?>
