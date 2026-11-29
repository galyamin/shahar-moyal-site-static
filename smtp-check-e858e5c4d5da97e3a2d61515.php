<?php
// Temporary SMTP diagnosis: prints each step and the server's reply code, never the password. Removed right after use.
header('Content-Type: text/plain; charset=utf-8'); header('X-Robots-Tag: noindex');
$home = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : '';
$f = $home . '/mail-config.php';
echo "config: " . (is_file($f) ? "found" : "missing") . "\n";
$c = is_file($f) ? include $f : [];
echo "host={$c['host']} port={$c['port']} secure={$c['secure']} user={$c['user']} from={$c['from']} passlen=" . strlen($c['pass'] ?? '') . "\n";
$s = @stream_socket_client('tcp://' . $c['host'] . ':' . $c['port'], $no, $er, 10);
if (!$s) { echo "connect FAIL: $no $er\n"; exit; }
stream_set_timeout($s, 10);
$rd = function () use ($s) { $r=''; while (($l = fgets($s, 1024)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $r; };
$say = function ($cmd, $label) use ($s, $rd) { if ($cmd !== null) fwrite($s, $cmd . "\r\n"); $r = $rd(); echo "$label: " . trim(strtok($r, "\n")) . "\n"; return $r; };
$say(null, 'greet'); $say("EHLO shaharmoyal.co.il", 'ehlo');
$say('STARTTLS', 'starttls');
echo "tls: " . (stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT) ? "ok" : "FAIL") . "\n";
$say("EHLO shaharmoyal.co.il", 'ehlo2');
$say('AUTH LOGIN', 'auth'); $say(base64_encode($c['user']), 'user'); $say(base64_encode($c['pass']), 'pass');
$say("MAIL FROM:<{$c['from']}>", 'mailfrom');
$say('QUIT', 'quit');
