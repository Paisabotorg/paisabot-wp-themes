<?php
/**
 * Template: Category — Markets. /category/markets/ goes to the Markets
 * dashboard (markets.paisabot.com), with the reader's edition.
 *
 * Until theme 4.3.8 this file also carried an unused copy of the dashboard
 * with 2024 sample prices (NIFTY 22,450.20, Reliance 2,940.55, ...); removed
 * so no template holds a literal market figure (QA R8).
 */
defined('ABSPATH') || exit;

$pb_ed = function_exists('pb_current_edition') ? pb_current_edition() : 'en';
wp_redirect('https://markets.paisabot.com/?view=indian' . ($pb_ed !== 'en' ? '&from=' . rawurlencode($pb_ed) : ''), 302);
exit;
