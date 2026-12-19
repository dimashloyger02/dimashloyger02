<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

echo '<pre>';
echo 'GET: '; print_r($_GET);
echo 'ENV-ключи: '; print_r(array_keys($_ENV));
echo 'SERVER (части): ';
foreach ($_SERVER as $k => $v) {
    if (stripos($k, 'YHUB') !== false || stripos($k, 'BOT') !== false || stripos($k, 'TELEGRAM') !== false) {
        echo "$k = " . (stripos($k, 'TOKEN') !== false ? substr($v, 0, 5) . '…' : $v) . "\n";
    }
}
echo '</pre>';