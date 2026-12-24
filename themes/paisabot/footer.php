  </div><!-- /.wrap -->
</main><!-- /.site-body -->

<!-- ▸ NEWSLETTER BAND (full-bleed, home only) -->
<?php if (is_home() || is_front_page()): get_template_part('template-parts/newsletter-band'); endif; ?>

<!-- ▸ FOOTER -->
<footer class="site-footer">
  <div class="footer-top">
    <div class="wrap">
      <div class="footer-cols">

        <div class="footer-logo-block">
          <span class="footer-logo-name"><span class="paisa-pill">Paisa</span><em>Bot</em></span>
          <p class="footer-desc"><?php echo esc_html(get_bloginfo('description') ?: 'Trusted economic and financial news in your language, written and translated with AI from named sources.'); ?></p>
          <div class="footer-socials">
            <a href="<?php bloginfo('rss2_url'); ?>" aria-label="RSS Feed"><?php echo aiv_icon('i-rss'); ?></a>
          </div>
        </div>

        <div>
          <p class="footer-col-title">Sections</p>
          <nav class="footer-links">
            <a href="https://markets.paisabot.com"><?php echo aiv_icon('i-arrow-r'); ?> Markets</a>
            <a href="https://analyse.paisabot.com"><?php echo aiv_icon('i-arrow-r'); ?> Stocks</a>
            <?php
            foreach (pb_menu_sections(['policy' => 'Policy', 'banking' => 'Banking', 'economy' => 'Economy', 'global' => 'Global',
                'global-markets' => 'Global Markets', 'personal-finance' => 'Personal Finance', 'foreign-policy' => 'Foreign Policy',
                'technology' => 'Technology', 'opinion' => 'Opinion']) as $pb_m):
            ?>
            <a href="<?php echo esc_url($pb_m['url']); ?>"><?php echo aiv_icon('i-arrow-r'); ?> <?php echo esc_html($pb_m['label']); ?></a>
            <?php endforeach; ?>
          </nav>
        </div>

        <div>
          <p class="footer-col-title">Products</p>
          <nav class="footer-links">
            <a href="<?php echo esc_url(home_url('/subscribe')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> Newsletter</a>
            <a href="https://markets.paisabot.com"><?php echo aiv_icon('i-arrow-r'); ?> Markets Dashboard</a>
            <a href="https://analyse.paisabot.com"><?php echo aiv_icon('i-arrow-r'); ?> Stock Analysis</a>
          </nav>
        </div>

        <div>
          <p class="footer-col-title">About</p>
          <nav class="footer-links">
            <a href="<?php echo esc_url(home_url('/about')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> About PaisaBot</a>
            <a href="<?php echo esc_url(home_url('/editorial-policy')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> Editorial Policy</a>
            <a href="<?php echo esc_url(home_url('/corrections/')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> Corrections</a>
            <a href="<?php echo esc_url(home_url('/contact')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> Contact</a>
            <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> Privacy Policy</a>
            <a href="<?php echo esc_url(home_url('/terms/')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> Terms of Use</a>
            <a href="<?php echo esc_url(home_url('/disclaimer')); ?>"><?php echo aiv_icon('i-arrow-r'); ?> Disclaimer</a>
          </nav>
        </div>

      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="wrap">
      <span>&copy; <?php echo date('Y'); ?> <a href="https://www.paisabot.com/">PaisaBot</a>. All rights reserved.</span>
      <nav class="footer-editions" aria-label="Editions">Editions:
        <?php foreach (pb_editions() as $pb_code => $pb_e): ?>
          <a href="<?php echo esc_url($pb_e['home'] . '/'); ?>" lang="<?php echo esc_attr($pb_code); ?>" hreflang="<?php echo esc_attr($pb_code); ?>"><?php echo esc_html($pb_e['native']); ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>
</footer>

<!-- ▸ STICKY BOTTOM AD (loaded from widget area) -->
<?php if (is_active_sidebar('ad-sticky')): ?>
<div class="sticky-ad is-visible" id="sticky-ad">
  <div class="wrap">
    <div class="sticky-ad-content"><?php dynamic_sidebar('ad-sticky'); ?></div>
    <button class="sticky-ad-close" id="sticky-ad-close" aria-label="Close ad"><?php echo aiv_icon('i-close'); ?></button>
  </div>
</div>
<?php endif; ?>

<button class="back-top" id="back-top" aria-label="Back to top"><?php echo aiv_icon('i-arrow-up'); ?></button>

<?php get_template_part('template-parts/analytics-consent'); ?>
<?php wp_footer(); ?>
</body>
</html>
