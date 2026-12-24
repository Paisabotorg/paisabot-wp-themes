<aside class="site-sidebar" role="complementary" aria-label="Sidebar">

  <!-- Trending / Most Recent -->
  <section class="widget widget-trending">
    <div class="widget-hd"><?php echo aiv_icon('i-trend-up'); ?> Latest</div>
    <div class="widget-body">
      <?php
      $trending = pb_pick([], 6, ['hours' => PB_FRESH_HOURS, 'mark' => false]) ?: pb_pick([], 6, ['mark' => false]);
      foreach ($trending as $i => $p):
      ?>
      <div class="sidebar-post">
        <span class="sp-num"><?php echo $i + 1; ?></span>
        <div class="sp-body">
          <?php
          $thumb = has_post_thumbnail($p) ? get_the_post_thumbnail_url($p->ID, 'aiv-thumb') : '';
          if ($thumb): ?>
          <a href="<?php echo esc_url(get_permalink($p->ID)); ?>" class="sp-img">
            <img src="<?php echo esc_url($thumb); ?>" alt="" loading="lazy" width="70" height="53">
          </a>
          <?php endif; ?>
          <div class="sp-text">
            <a href="<?php echo esc_url(get_permalink($p->ID)); ?>" class="sp-title">
              <?php echo esc_html(wp_trim_words(get_the_title($p->ID), 9, '…')); ?>
            </a>
            <div class="meta">
              <span class="meta-i"><?php echo aiv_icon('calendar'); ?> <?php echo get_the_date('d M Y', $p->ID); ?></span>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; wp_reset_postdata(); ?>
    </div>
  </section>

  <!-- Categories -->
  <section class="widget widget-cats">
    <div class="widget-hd">Sections</div>
    <div class="widget-body">
      <ul class="cat-list">
        <?php
        $cats = get_categories(['hide_empty' => true]);
        foreach ($cats as $cat):
        ?>
        <li>
          <a href="<?php echo esc_url(get_category_link($cat->term_id)); ?>">
            <?php echo aiv_icon('i-arrow-r'); ?>
            <span><?php echo esc_html($cat->name); ?></span>
            <span class="cat-count"><?php echo intval($cat->count); ?></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <!-- Market Snapshot -->
  <section class="widget widget-market">
    <div class="widget-hd"><?php echo aiv_icon('i-trend-up'); ?> Market Snapshot</div>
    <div class="widget-body">
      <table class="mkt-table">
        <?php foreach (aiv_market_items() as $m): ?>
        <tr data-pb-row="<?php echo esc_attr($m['s'] ?? ''); ?>">
          <td class="mkt-name"><?php echo esc_html($m['n']); ?></td>
          <td class="mkt-price" data-pb="value"><?php echo esc_html($m['p']); ?></td>
          <td class="<?php echo $m['up'] ? 't-up' : 't-dn'; ?>" data-pb-dir="t-up t-dn">
            <?php echo aiv_icon($m['up'] ? 'i-trend-up' : 'i-trend-dn'); ?>
            <span data-pb="chg"><?php echo esc_html($m['c']); ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </section>

  <!-- Newsletter -->
  <section class="widget widget-newsletter">
    <div class="widget-hd">Stay Informed</div>
    <div class="widget-body">
      <p>Get the latest economic insights delivered to your inbox.</p>
      <a class="nl-btn" href="<?php echo esc_url(home_url('/subscribe/')); ?>">Subscribe <?php echo aiv_icon('i-arrow-r'); ?></a>
    </div>
  </section>

  <?php get_template_part('template-parts/ads/skyscraper'); ?>

</aside>
