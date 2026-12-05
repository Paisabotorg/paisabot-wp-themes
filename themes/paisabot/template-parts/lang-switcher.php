<?php
/**
 * Edition (language) switcher — the same 10 editions on every site.
 *
 * On an article it links to the same story in the other language when the
 * pipeline has published it there (the article's _pb_hreflang map); otherwise
 * to that edition's front page. $args['variant'] = 'header' | 'drawer'.
 */
$variant  = $args['variant'] ?? 'header';
$editions = pb_editions();
$current  = pb_current_edition();
$targets  = [];
foreach ($editions as $code => $e) $targets[$code] = $e['home'] . '/';
if (is_singular('post')) {
    $map = get_post_meta(get_the_ID(), '_pb_hreflang', true);
    $map = is_string($map) ? json_decode($map, true) : $map;
    if (is_array($map)) {
        foreach ($map as $code => $href) {
            if (isset($targets[$code]) && preg_match('#^https://([a-z]+\.)?paisabot\.com/#', (string)$href)) {
                $targets[$code] = $href;
            }
        }
    }
}
$cur = $editions[$current];
?>
<?php if ($variant === 'drawer'): ?>
<div class="lang-drawer" aria-label="Choose language">
  <div class="lang-drawer-title"><?php echo aiv_icon('globe'); ?> Language · भाषा</div>
  <ul class="lang-drawer-list">
    <?php foreach ($editions as $code => $e): ?>
    <li><a href="<?php echo esc_url($targets[$code]); ?>" lang="<?php echo esc_attr($code); ?>" hreflang="<?php echo esc_attr($code); ?>"<?php echo $code === $current ? ' class="is-current" aria-current="true"' : ''; ?>>
      <?php echo esc_html($e['native']); ?></a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php else: ?>
<div class="lang-switch" id="lang-switch">
  <button class="lang-btn" id="lang-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="lang-menu">
    <?php echo aiv_icon('globe'); ?>
    <span class="lang-btn-label" lang="<?php echo esc_attr($current); ?>"><?php echo esc_html($cur['native']); ?></span>
    <svg class="lang-caret" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
  </button>
  <ul class="lang-menu" id="lang-menu" role="menu" hidden>
    <?php foreach ($editions as $code => $e): ?>
    <li role="none"><a role="menuitem" href="<?php echo esc_url($targets[$code]); ?>" lang="<?php echo esc_attr($code); ?>" hreflang="<?php echo esc_attr($code); ?>"<?php echo $code === $current ? ' class="is-current" aria-current="true"' : ''; ?>>
      <span class="lang-native"><?php echo esc_html($e['native']); ?></span>
      <span class="lang-en"><?php echo esc_html($e['english']); ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>
