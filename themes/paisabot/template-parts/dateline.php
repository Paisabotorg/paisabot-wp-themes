<?php $d = aiv_dateline_data(); ?>
<div class="dateline-strip">
  <div class="wrap">
    <div class="dateline-left">
      <span class="vol"><?php echo esc_html($d['vol']); ?></span>
      <span class="sep">·</span>
      <span><?php echo wp_date('l, d F Y'); ?></span>
      <span class="sep">·</span>
      <span><?php echo esc_html($d['edition']); ?></span>
    </div>
    <?php if (!empty($d['sensex']) || !empty($d['nifty']) || !empty($d['rupee'])): ?>
    <div class="dateline-right">
      <?php if (!empty($d['weather'])): ?><span><?php echo esc_html($d['weather']); ?></span><span class="sep">·</span><?php endif; ?>
      <?php if (!empty($d['sensex'])): ?><span>SENSEX <?php echo esc_html($d['sensex']); ?></span><?php endif; ?>
      <?php if (!empty($d['nifty'])): ?><span>NIFTY <?php echo esc_html($d['nifty']); ?></span><?php endif; ?>
      <?php if (!empty($d['rupee'])): ?><span>USD/INR <?php echo esc_html($d['rupee']); ?></span><?php endif; ?>
      <?php if (!empty($d['asof'])): ?><span class="pb-asof"><?php echo esc_html($d['asof']); ?></span><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
