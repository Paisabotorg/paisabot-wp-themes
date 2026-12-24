<?php if (!aiv_heatmap_data() && !aiv_pulse_indices()) return; // no data: no empty box ?>
<?php
$hm      = aiv_heatmap_data();
$idx     = aiv_pulse_indices();
$stocks  = aiv_stock_list();
$sa_page  = 'https://analyse.paisabot.com';
$from_url = home_url();

$hm_periods = ['1d' => '1D', '5d' => '5D', '1m' => '1M', '1y' => '1Y'];
// A tab is offered only if at least one sector has a figure for it.
$hm_periods = array_filter($hm_periods, function ($k) use ($hm) {
    foreach ($hm as $c) if (isset($c['periods'][$k]) && $c['periods'][$k] !== null) return true;
    return false;
}, ARRAY_FILTER_USE_KEY);
$hm_badge = $hm ? [$hm[0]['status'] ?? '', $hm[0]['label'] ?? ''] : ['', ''];
$hm_asof  = $hm[0]['asof'] ?? '';
?>
<section class="pulse-band">
  <div class="pulse-hd">
    <div class="pulse-hd-left">
      <?php if ($hm_badge[0] === 'live'): ?>
        <span class="live-tag" data-pb="sector-badge"><span class="dot"></span>LIVE</span>
      <?php elseif ($hm_badge[0]): ?>
        <span class="live-tag pb-<?php echo esc_attr($hm_badge[0]); ?>" data-pb="sector-badge"><?php echo esc_html($hm_badge[0] === 'closed' ? 'Close' : $hm_badge[1]); ?></span>
      <?php endif; ?>
      <h2>Markets Pulse · Sector Heatmap</h2>
      <?php if ($hm_asof): ?><span class="pb-asof" data-pb="sector-asof"><?php echo esc_html($hm_asof); ?></span><?php endif; ?>
    </div>
    <?php if (count($hm_periods) > 1): ?>
    <div class="pulse-tabs" role="tablist" aria-label="Period">
      <?php $first = true; foreach ($hm_periods as $k => $t): ?>
        <button type="button" role="tab" data-period="<?php echo esc_attr($k); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" class="<?php echo $first ? 'active' : ''; ?>"><?php echo esc_html($t); ?></button>
      <?php $first = false; endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="pulse-body">
    <div>
      <div class="heatmap" id="pb-heatmap">
        <?php foreach ($hm as $c):
          $per = $c['periods'] ?? ['1d' => (float) str_replace(['%', '+', '−'], ['', '', '-'], $c['pct'])];
          $data = '';
          foreach ($hm_periods as $k => $_) {
            $v = $per[$k] ?? null;
            $data .= ' data-pct-' . $k . '="' . esc_attr(pb_hm_fmt($v === null ? null : (float) $v)) . '"'
                   . ' data-bg-' . $k . '="' . esc_attr(pb_hm_color($v === null ? null : (float) $v)) . '"';
          }
          $v1 = isset($per['1d']) ? (float) $per['1d'] : null;
        ?>
        <div class="heatmap-cell<?php echo !empty($c['large']) ? ' lg' : ''; ?>" data-pb-sector="<?php echo esc_attr($c['s'] ?? ''); ?>"<?php echo $data; ?>
             style="background: <?php echo esc_attr(pb_hm_color($v1)); ?>">
          <span class="hm-name"><?php echo esc_html($c['name']); ?></span>
          <div>
            <div class="hm-pct" data-pb="chg"><?php echo esc_html(pb_hm_fmt($v1)); ?></div>
            <?php if (!empty($c['large']) && !empty($c['sub'])): ?>
            <div class="hm-sub" data-pb="sub"><?php echo esc_html($c['sub']); ?></div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <ul class="hm-legend" aria-label="Colour scale">
        <?php foreach (pb_hm_scale() as [$col, $txt]): ?>
          <li><span style="background:<?php echo esc_attr($col); ?>"></span><?php echo esc_html($txt); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="pulse-side">
      <h3>Key Indices</h3>
      <div class="pulse-indices">
        <?php foreach ($idx as $m): ?>
        <div class="pulse-index" data-pb-row="<?php echo esc_attr($m['s'] ?? ''); ?>">
          <div class="pulse-index-left">
            <span class="pulse-index-name"><?php echo esc_html($m['name']); ?></span>
            <span class="pulse-index-value" data-pb="value"><?php echo esc_html($m['value']); ?></span>
          </div>
          <span class="pulse-index-chg <?php echo $m['up'] ? 'up' : 'down'; ?>" data-pb-dir="up down">
            <span data-pb="arrow"><?php echo $m['up'] ? '▲' : '▼'; ?></span> <span data-pb="chg"><?php echo esc_html($m['chg']); ?></span>
          </span>
          <?php if (!empty($m['asof'])): ?><span class="pb-asof pulse-index-asof" data-pb="asof"><?php echo esc_html($m['asof']); ?></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ▸ STOCK PANELS WITH ANALYSE BUTTONS -->
  <?php if ($stocks): ?>
  <div class="pulse-stocks">
    <div class="pulse-stocks-hd">
      <h3>Top Stocks</h3>
      <a href="<?php echo esc_url(add_query_arg('from', $from_url, $sa_page)); ?>" class="pulse-see-all">View All Analysis →</a>
    </div>
    <div class="pulse-stock-grid">
      <?php foreach ($stocks as $s): ?>
      <div class="pulse-stock-card" data-pb-stock>
        <div class="pulse-stock-top">
          <div>
            <span class="pulse-stock-ticker" data-pb="ticker"><?php echo esc_html($s['ticker']); ?></span>
            <span class="pulse-stock-name" data-pb="name"><?php echo esc_html($s['name']); ?></span>
          </div>
          <span class="pulse-stock-sector" data-pb="market"><?php echo esc_html($s['sector']); ?></span>
        </div>
        <div class="pulse-stock-bottom">
          <div class="pulse-stock-price">
            <span class="pulse-stock-val" data-pb="value"><?php echo esc_html($s['price']); ?></span>
            <span class="pulse-stock-chg <?php echo $s['up'] ? 'up' : 'down'; ?>" data-pb-dir="up down">
              <span data-pb="arrow"><?php echo $s['up'] ? '▲' : '▼'; ?></span> <span data-pb="chg"><?php echo esc_html($s['chg']); ?></span>
            </span>
          </div>
          <a href="<?php echo esc_url(add_query_arg(['ticker' => $s['ticker'], 'from' => $from_url], $sa_page)); ?>"
             class="btn-analyse">Analyse</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</section>

<?php if (count($hm_periods) > 1): ?>
<script>
/* Heatmap period tabs (QA R9): swap each cell's % and colour. */
(function () {
  var tabs = document.querySelectorAll('.pulse-tabs [data-period]');
  var cells = document.querySelectorAll('#pb-heatmap .heatmap-cell');
  tabs.forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.getAttribute('data-period');
      tabs.forEach(function (t) { var on = t === b; t.classList.toggle('active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
      cells.forEach(function (c) {
        var p = c.querySelector('.hm-pct');
        if (p) p.textContent = c.getAttribute('data-pct-' + k) || '—';
        c.style.background = c.getAttribute('data-bg-' + k) || '#4B5563';
      });
    });
  });
})();
</script>
<?php endif; ?>
