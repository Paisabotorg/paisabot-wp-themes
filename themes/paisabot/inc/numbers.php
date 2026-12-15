<?php
/**
 * "By the Numbers" (QA R8): figures come from a dated table,
 * data/by-the-numbers.json, never from template literals. A row is shown only
 * while it is current: from its release date until its next scheduled release.
 */
defined('ABSPATH') || exit;

function pb_numbers_rows(?DateTimeImmutable $today = null): array {
    $f = get_template_directory() . '/data/by-the-numbers.json';
    $d = is_readable($f) ? json_decode((string) file_get_contents($f), true) : null;
    $today = ($today ?: new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
    $lang  = function_exists('pb_current_edition') ? pb_current_edition() : 'en';
    $out = [];
    foreach (($d['rows'] ?? []) as $r) {
        foreach (['label', 'figure', 'as_of', 'next_release', 'source'] as $k) {
            if (empty($r[$k])) continue 2;                 // incomplete rows never show
        }
        if ($r['as_of'] > $today || $r['next_release'] <= $today) continue;   // not out yet / superseded
        $out[] = [
            'figure' => (string) $r['figure'],
            'unit'   => (string) ($r['unit'] ?? ''),
            'label'  => (string) ($r['label_' . $lang] ?? $r['label']),
            'accent' => in_array($r['accent'] ?? '', ['up', 'down'], true) ? $r['accent'] : '',
            'as_of'  => wp_date('j M Y', strtotime($r['as_of'] . ' 12:00:00 UTC')),
            'source' => (string) $r['source'],
        ];
    }
    return $out;
}

add_filter('aiv_numbers', fn($rows) => $rows ?: pb_numbers_rows());
