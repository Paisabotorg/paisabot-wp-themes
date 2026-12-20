<section class="newsletter-band">
  <div class="wrap">
    <div>
      <span class="nb-eyebrow">The Brief · Free Newsletter</span>
      <h2>The five things that <em>matter</em> in Indian economy — every morning at 7am.</h2>
      <p>Curated by our newsroom. No paid placements, no clickbait. Markets, policy, banking, and a single contrarian opinion — read in under five minutes with your first coffee.</p>
      <div class="nb-stats">
        <div class="nb-stat">
          <div class="num">10</div>
          <div class="lbl">Languages</div>
        </div>
      </div>
    </div>
    <div class="nb-form">
      <h3><?php esc_html_e('Subscribe Free', 'aivartha'); ?></h3>
      <form action="<?php echo esc_url(home_url('/subscribe/')); ?>" method="post">
        <input class="nb-input" type="email" name="email" required placeholder="<?php esc_attr_e('Your email address', 'aivartha'); ?>">
        <div class="nb-select">
          <label class="nb-option active"><input type="radio" name="freq" value="daily" checked hidden> Daily</label>
          <label class="nb-option"><input type="radio" name="freq" value="markets" hidden> Markets</label>
          <label class="nb-option"><input type="radio" name="freq" value="weekend" hidden> Weekend</label>
        </div>
        <label class="pb-consent"><input type="checkbox" name="consent" value="1" required>
          <?php $pb_ui = pb_page_text('ui'); echo esc_html($pb_ui['consent'] ?? ''); ?>
          <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a></label>
        <input type="text" name="website" tabindex="-1" autocomplete="off" class="pb-hp" aria-hidden="true">
        <button type="submit" class="nb-cta"><?php esc_html_e('Send me The Brief', 'aivartha'); ?> →</button>
        <p class="nb-fineprint"><?php esc_html_e('We never spam · Unsubscribe in one click', 'aivartha'); ?></p>
      </form>
    </div>
  </div>
</section>
