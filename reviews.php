<?php
// Lists the student-message screenshots in assets/reviews so the home carousel shows every image in that folder.
// Add or remove an image in the folder (sorted by file name) and the carousel follows, no code change needed.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Robots-Tag: noindex');

$dir = __DIR__ . '/assets/reviews';
$out = [];
foreach (glob($dir . '/*.{jpg,jpeg,png,webp,avif,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $f) {
    $s = @getimagesize($f);
    if (!$s) continue;
    $out[] = ['src' => 'assets/reviews/' . rawurlencode(basename($f)), 'w' => $s[0], 'h' => $s[1]];
}
usort($out, fn($a, $b) => strnatcasecmp($a['src'], $b['src']));
echo json_encode($out);
