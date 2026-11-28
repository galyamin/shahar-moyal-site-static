<?php
header('Content-Type: text/plain');
$p = dirname(__DIR__);
echo 'parent:', $p, ' writable:', is_writable($p) ? 'yes' : 'no', "\n";
echo 'self writable:', is_writable(__DIR__) ? 'yes' : 'no', "\n";
echo 'user:', function_exists('posix_geteuid') ? posix_getpwuid(posix_geteuid())['name'] : '?', "\n";
echo 'tmp:', sys_get_temp_dir(), ' ', is_writable(sys_get_temp_dir()) ? 'w' : 'ro', "\n";
echo 'mb:', function_exists('mb_substr') ? 'yes' : 'no', "\n";
echo 'git:', is_dir(__DIR__ . '/.git') ? 'yes' : 'no', "\n";
