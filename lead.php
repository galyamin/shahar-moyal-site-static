<?php
// Course fit form: sends the lead to Shahar by email (WhatsApp still opens in the browser).
// SMTP settings live outside the repo and the web root, in ~/mail-config.php of the site user
// (returns ['host','port','secure','user','pass','from','from_name']). Nothing is stored on the server.
// The lead also goes to Shahar's RightLeads CRM when ~/rightleads-config.php (or .rightleads-config.php here, git-ignored and blocked in .htaccess) exists (returns
// ['url' => 'https://.../api/in/', 'key' => '<site key>']), signed like the WordPress plugin. Either
// channel reaching her is enough for the visitor to see success.

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

const TO = 'Shaharmoyal25@gmail.com';
const SITE_HOST = 'shaharmoyal.co.il';
// Cloudflare's published ranges (cloudflare.com/ips): only these may tell us the visitor's address
const CF = ['173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32'];
const WHERE = ['מתחילה מאפס', 'כבר עובדת בלק ג׳ל', 'כבר בונה', 'רוצה להוסיף פדיקור'];

function out($code, $ok) { http_response_code($code); echo json_encode(['ok' => $ok]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, false);

// same origin only
$host = SITE_HOST;
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin === '' || parse_url($origin, PHP_URL_HOST) !== $host) out(403, false);

// honeypot and fill time: bots get a quiet "ok"
if (trim($_POST['company'] ?? '') !== '') out(200, true);
if ((int)($_POST['t'] ?? 0) < 2500) out(200, true);

$clean = function ($v, $max) {
    $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$v);
    return mb_substr(trim($v), 0, $max);
};
$name  = $clean($_POST['name'] ?? '', 80);
$phone = preg_replace('/[^\d+]/', '', (string)($_POST['phone'] ?? ''));
$where = (string)($_POST['where'] ?? '');
if (mb_strlen($name) < 2 || !preg_match('/^(\+?972|0)5\d{8}$|^0[2-9]\d{7,8}$/', $phone)
    || !in_array($where, WHERE, true)) out(422, false);

// rate limit: 5 leads per address per hour
$ip = visitor_ip();
$rl = sys_get_temp_dir() . '/sm-lead-' . hash('sha256', $ip . __DIR__);
$hits = array_filter(explode(',', (string)@file_get_contents($rl)), fn($t) => $t !== '' && (int)$t > time() - 3600);
if (count($hits) >= 5) out(429, false);
$hits[] = time();
@file_put_contents($rl, implode(',', $hits), LOCK_EX);

$cfg = null;
$home = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : '';
foreach ([$home . '/mail-config.php', dirname(__DIR__) . '/mail-config.php', __DIR__ . '/.mail-config.php'] as $f) {
    if (is_file($f)) { $cfg = include $f; break; }
}
if (!is_array($cfg) || empty($cfg['host'])) $cfg = null; // no mail settings: the CRM alone may still take it

$tz = new DateTimeZone('Asia/Jerusalem');
$at = (new DateTime('now', $tz))->format('d/m/Y H:i');
$tel = preg_replace('/^(\+?972)/', '0', $phone);
$body = "פנייה חדשה מטופס הקורסים באתר\n\n"
      . "שם: $name\n"
      . "טלפון: $tel\n"
      . "איפה היא היום: $where\n\n"
      . "נשלח בתאריך $at\n"
      . "הפונה התבקשה לשלוח גם הודעת וואטסאפ, ייתכן שכבר קיבלת אותה.\n";

$crm = crm_send($home, ['name' => $name, 'phone' => $tel, 'where' => $where, 'form_name' => 'קורסים באתר', 'page_url' => 'https://' . $host . '/academy.html']);
$ok = $cfg ? smtp_send($cfg, TO, 'פנייה חדשה מהאתר: ' . $name, $body) : false;
out($ok || $crm ? 200 : 502, $ok || $crm);

function visitor_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $cf = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
    if (!filter_var($cf, FILTER_VALIDATE_IP)) return $ip;
    $b = @inet_pton($ip);
    if ($b === false) return $ip;
    foreach (CF as $range) {
        [$net, $bits] = explode('/', $range);
        $n = inet_pton($net);
        if (strlen($n) !== strlen($b)) continue;
        $full = intdiv((int)$bits, 8);
        $rest = (int)$bits % 8;
        if (substr($n, 0, $full) !== substr($b, 0, $full)) continue;
        if ($rest === 0 || ((ord($n[$full]) ^ ord($b[$full])) & (0xFF << (8 - $rest)) & 0xFF) === 0) return $cf;
    }
    return $ip;
}

function crm_send(string $home, array $lead): bool {
    $c = null;
    foreach ([$home . '/rightleads-config.php', __DIR__ . '/.rightleads-config.php', __DIR__ . '/rightleads-config.php'] as $f) {
        if (is_file($f)) { $c = include $f; break; }
    }
    if (!is_array($c) || empty($c['url']) || empty($c['key'])) return false;
    $json = json_encode($lead, JSON_UNESCAPED_UNICODE);
    $ts = (string)time();
    $sig = 'sha256=' . hash_hmac('sha256', $ts . '.' . $json, $c['key']);
    $ch = curl_init(rtrim($c['url'], '/') . '/' . rawurlencode($c['key']));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-RightLeads-Timestamp: ' . $ts, 'X-RightLeads-Signature: ' . $sig]]);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code === 200;
}

function smtp_send(array $c, string $to, string $subject, string $body): bool {
    $port = (int)($c['port'] ?? 587);
    $secure = strtolower($c['secure'] ?? ($port === 465 ? 'ssl' : 'tls'));
    $target = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $s = @stream_socket_client($target, $errno, $err, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) return false;
    stream_set_timeout($s, 15);
    $read = function () use ($s) {
        $r = '';
        while (($l = fgets($s, 1024)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $r;
    };
    $cmd = function ($line, $want) use ($s, $read) {
        if ($line !== null) fwrite($s, $line . "\r\n");
        $r = $read();
        return in_array(substr($r, 0, 3), (array)$want, true);
    };
    $me = SITE_HOST;
    if (!$cmd(null, '220') || !$cmd("EHLO $me", '250')) return false;
    if ($secure === 'tls') {
        if (!$cmd('STARTTLS', '220')) return false;
        if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) return false;
        if (!$cmd("EHLO $me", '250')) return false;
    }
    if (!empty($c['user'])) {
        if (!$cmd('AUTH LOGIN', '334') || !$cmd(base64_encode($c['user']), '334') || !$cmd(base64_encode($c['pass']), '235')) return false;
    }
    $from = $c['from'];
    if (!$cmd("MAIL FROM:<$from>", '250') || !$cmd("RCPT TO:<$to>", ['250', '251']) || !$cmd('DATA', '354')) return false;
    $enc = fn($t) => '=?UTF-8?B?' . base64_encode($t) . '?=';
    $headers = [
        'Date: ' . date('r'),
        'From: ' . $enc($c['from_name'] ?? 'אתר שחר מויאל') . " <$from>",
        "To: <$to>",
        'Subject: ' . $enc($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@'), 1) . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $msg = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
    if (!$cmd($msg . "\r\n.", '250')) return false;
    $cmd('QUIT', '221');
    fclose($s);
    return true;
}
