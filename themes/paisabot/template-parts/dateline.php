<?php $d = aiv_dateline_data(); ?>
<div class="dateline-strip">
  <div class="wrap">
    <div class="dateline-left">
      <span class="vol"><?php echo esc_html($d['vol']); ?><span data-pb-date="day"><?php echo wp_date('z'); ?></span></span>
      <span class="sep">·</span>
      <span data-pb-date="long"><?php echo wp_date('l, d F Y'); ?></span>
      <span class="sep">·</span>
      <span><?php echo esc_html($d['edition']); ?></span>
    </div>
    <?php if (!empty($d['sensex']) || !empty($d['nifty']) || !empty($d['rupee'])): ?>
    <div class="dateline-right">
      <?php if (!empty($d['weather'])): ?><span><?php echo esc_html($d['weather']); ?></span><span class="sep">·</span><?php endif; ?>
      <?php if (!empty($d['sensex'])): ?><span data-pb-row="SENSEX">SENSEX <span data-pb="chg"><?php echo esc_html($d['sensex']); ?></span></span><?php endif; ?>
      <?php if (!empty($d['nifty'])): ?><span data-pb-row="NIFTY">NIFTY <span data-pb="chg"><?php echo esc_html($d['nifty']); ?></span></span><?php endif; ?>
      <?php if (!empty($d['rupee'])): ?><span data-pb-row="USDINR" data-pb-plain>USD/INR <span data-pb="value"><?php echo esc_html($d['rupee']); ?></span></span><?php endif; ?>
      <?php if (!empty($d['asof'])): ?><span data-pb-row="NIFTY"><span class="pb-asof" data-pb="asof"><?php echo esc_html($d['asof']); ?></span></span><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
