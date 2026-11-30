<?php
// Lists the student-message screenshots in assets/reviews so the home carousel shows every image in that folder.
// Alt text per file comes from assets/reviews/alts.json. Add or remove an image in the folder (sorted by file name) and the carousel follows, no code change needed.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex');

$dir = __DIR__ . '/assets/reviews';
$alts = json_decode((string)@file_get_contents($dir . '/alts.json'), true) ?: [];
$out = [];
foreach (glob($dir . '/*.{jpg,jpeg,png,webp,avif,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $f) {
    $s = @getimagesize($f);
    if (!$s) continue;
    $out[] = ['src' => 'assets/reviews/' . rawurlencode(basename($f)), 'w' => $s[0], 'h' => $s[1], 'alt' => $alts[basename($f)] ?? 'צילום מסך של הודעה מתלמידה של שחר'];
}
usort($out, fn($a, $b) => strnatcasecmp($a['src'], $b['src']));
echo json_encode($out, JSON_UNESCAPED_UNICODE);
