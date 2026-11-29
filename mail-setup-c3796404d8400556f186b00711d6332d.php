<?php
// One-time page: Gal pastes the SMTP password, it is saved to ~/mail-config.php (outside the web root, mode 600) and this file deletes itself.
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = trim((string)($_POST['p'] ?? ''));
    if (strlen($p) < 10) { $msg = 'הסיסמה ריקה או קצרה מדי. נסה שוב.'; }
    else {
        $home = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : '';
        $f = $home . '/mail-config.php';
        $c = ['host' => 'smtp.elasticemail.com', 'port' => 2525, 'secure' => 'tls', 'user' => 'team_25534@xcloud.email', 'pass' => $p, 'from' => 'galyamin57@xcloud.email', 'from_name' => 'Shahar Moyal Website'];
        $ok = $home !== '' && file_put_contents($f, "<?php return " . var_export($c, true) . ";\n") !== false;
        if ($ok) { @chmod($f, 0600); @unlink(__FILE__); $msg = 'נשמר. אורך הסיסמה: ' . strlen($p) . ' תווים. הדף הזה נמחק עכשיו, אפשר לסגור אותו.'; }
        else { $msg = 'השמירה נכשלה.'; }
    }
}
?><!doctype html><html lang="he" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>הגדרת מייל</title>
<body style="font:18px/1.5 system-ui;max-width:520px;margin:60px auto;padding:0 16px">
<h1 style="font-size:22px">סיסמת SMTP לאתר</h1>
<?php if ($msg) echo '<p style="padding:12px;background:#f3efe9">' . htmlspecialchars($msg) . '</p>'; ?>
<?php if (!$msg || strpos($msg, 'נשמר') === false): ?>
<form method="post" autocomplete="off">
<label>הדבק כאן את הסיסמה מ-xCloud (SMTP Configuration, שורת Password):<br>
<input name="p" type="password" style="width:100%;padding:10px;font-size:16px;margin-top:8px" required></label>
<button style="margin-top:14px;padding:10px 22px;font-size:16px">שמור</button>
</form>
<?php endif; ?>
</body></html>
