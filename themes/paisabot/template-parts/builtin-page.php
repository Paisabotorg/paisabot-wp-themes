<?php
/**
 * Renders a built-in page (see inc/pages.php). Text comes from
 * inc/pages/<edition>.json; buttons and form captions stay in English.
 */
defined('ABSPATH') || exit;

$key  = $GLOBALS['pb_builtin_key'] ?? '';
$page = pb_page_text($key);
$ui   = pb_page_text('ui');

/* My Account: the auth plugin's [pb_account] block when it is installed
   (sessions, settings, DPDP erasure). Run it before the header so its
   CSS/JS are enqueued in time. */
$account_html = '';
if ($key === 'account' && shortcode_exists('pb_account')) {
    $account_html = do_shortcode('[pb_account]');
}

$signin_url = 'https://auth.paisabot.com/login/google?return=' . rawurlencode(home_url('/account/'));

get_header();
?>
<div class="home-grid">
  <div>
    <article class="page-article pb-builtin pb-builtin-<?php echo esc_attr($key); ?>">
      <header class="page-art-head">
        <h1 class="page-art-title"><?php echo esc_html($page['title'] ?? ''); ?></h1>
      </header>
      <div class="page-art-body">
        <?php if ($account_html): echo $account_html; else:

        foreach ($page['blocks'] ?? [] as $b):
          if (isset($b['h'])):      ?><h2><?php echo esc_html($b['h']); ?></h2><?php
          elseif (isset($b['p'])):  ?><p><?php echo esc_html($b['p']); ?></p><?php
          elseif (isset($b['li'])): ?><ul><?php foreach ($b['li'] as $li): ?><li><?php echo esc_html($li); ?></li><?php endforeach; ?></ul><?php
          elseif (isset($b['email'])): ?><p><a href="mailto:<?php echo esc_attr($b['email']); ?>"><?php echo esc_html($b['email']); ?></a></p><?php
          elseif (isset($b['company']) || isset($b['grievance'])):
            $co   = pb_company();
            $rows = isset($b['company']) ? ['company' => 'Company', 'address' => 'Address', 'editor' => 'Responsible editor'] : [];
            $rows += ['grievance_officer' => 'Grievance officer', 'grievance_email' => 'Grievance email'];
            $rows = array_intersect_key($rows, $co);
            if ($rows): ?><dl class="pb-company"><?php foreach ($rows as $k => $label): ?>
              <dt><?php echo esc_html($label); ?></dt>
              <dd><?php if ($k === 'grievance_email'): ?><a href="mailto:<?php echo esc_attr($co[$k]); ?>"><?php echo esc_html($co[$k]); ?></a><?php else: echo nl2br(esc_html($co[$k])); endif; ?></dd>
            <?php endforeach; ?></dl><?php endif;
          elseif (isset($b['corrections'])): $day = ''; ?>
            <div class="pb-corrections" lang="en"><?php foreach (pb_corrections() as $c):
              if ($c['date'] !== $day): $day = $c['date']; ?><h2><time datetime="<?php echo esc_attr($day); ?>"><?php echo esc_html(date('j F Y', strtotime($day))); ?></time></h2><?php endif; ?>
              <p><strong><?php echo esc_html(pb_editions()[$c['lang']]['english']); ?> edition.</strong> <?php echo esc_html($c['what']); ?>
                <a href="<?php echo esc_url($c['url']); ?>">Read the story</a></p>
            <?php endforeach; ?></div><?php
          elseif (isset($b['analytics_choice'])): if (pb_analytics_id()): ?>
            <p><button type="button" class="pb-btn-primary" data-pb-analytics="ask">Change analytics choice</button></p>
          <?php endif;
          elseif (isset($b['signin'])): ?>
            <p><a class="pb-btn-primary" href="<?php echo esc_url($signin_url); ?>">Sign in</a></p>
          <?php elseif (isset($b['form'])):
            $state = $_GET['subscribed'] ?? null;
            if ($state === '1'): ?><p class="pb-form-ok" role="status"><?php echo esc_html($ui['subscribed'] ?? ''); ?></p><?php
            elseif ($state === '0'): ?><p class="pb-form-err" role="alert"><?php echo esc_html($ui['subscribe_error'] ?? ''); ?></p><?php
            endif; ?>
            <form class="pb-newsletter-form" action="<?php echo esc_url(home_url('/subscribe/')); ?>" method="post">
              <label for="pb-nl-email">Email</label>
              <input id="pb-nl-email" class="nb-input" type="email" name="email" required autocomplete="email">
              <fieldset class="nb-select">
                <legend>Newsletter</legend>
                <label class="nb-option"><input type="radio" name="freq" value="daily" checked> Daily</label>
                <label class="nb-option"><input type="radio" name="freq" value="markets"> Markets</label>
                <label class="nb-option"><input type="radio" name="freq" value="weekend"> Weekend</label>
              </fieldset>
              <label class="pb-consent"><input type="checkbox" name="consent" value="1" required>
                <?php echo esc_html($ui['consent'] ?? ''); ?>
                <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a></label>
              <input type="text" name="website" tabindex="-1" autocomplete="off" class="pb-hp" aria-hidden="true">
              <button type="submit" class="nb-cta">Subscribe</button>
            </form>
          <?php endif;
        endforeach;

        if (!empty($page['email'])): ?>
          <p><a href="mailto:<?php echo esc_attr($page['email']); ?>"><?php echo esc_html($page['email']); ?></a></p>
        <?php endif;

        if (in_array($key, ['privacy-policy', 'terms'], true)): ?>
          <p class="pb-updated"><?php echo esc_html($ui['updated'] ?? 'Last updated'); ?>: <?php echo esc_html(PB_PAGES_UPDATED); ?></p>
        <?php endif;

        endif; ?>
      </div>
    </article>
  </div>
  <?php get_sidebar(); ?>
</div>
<?php get_footer();
