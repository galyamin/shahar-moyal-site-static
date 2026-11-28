<?php
header('Content-Type: text/plain');
echo 'mail:', function_exists('mail') ? 'yes' : 'no', "\n";
echo 'sendmail_path:', ini_get('sendmail_path'), "\n";
echo 'SMTP:', ini_get('SMTP'), "\n";
echo 'disabled:', ini_get('disable_functions'), "\n";
echo 'sendmail_bin:', (is_executable('/usr/sbin/sendmail') ? 'yes' : 'no'), "\n";
echo 'php:', PHP_VERSION, "\n";
echo 'fsock:', function_exists('fsockopen') ? 'yes':'no', ' curl:', function_exists('curl_init')?'yes':'no', "\n";
echo 'home:', getenv('HOME'), ' dir:', __DIR__, "\n";
