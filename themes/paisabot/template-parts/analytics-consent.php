<?php /* The analytics question. Hidden until analytics.js finds no answer yet; page caches serve everyone the same HTML. */
$pb_ga = pb_analytics_id(); if (!$pb_ga) return; ?>
<div class="pb-analytics" id="pb-analytics" role="region" aria-label="Analytics cookies" data-id="<?php echo esc_attr($pb_ga); ?>" hidden>
  <p><?php echo esc_html(pb_page_text('ui')['analytics'] ?? ''); ?>
    <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a></p>
  <div class="pb-analytics-btns">
    <button type="button" data-pb-analytics="no">Decline</button>
    <button type="button" data-pb-analytics="yes">Accept</button>
  </div>
</div>
