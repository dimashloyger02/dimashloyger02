<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

try {
    Bot::serveFromYhub();
} catch (Throwable $e) {
    $msg = date('c') . ' ' . $e->getMessage() . "\n";
    file_put_contents(__DIR__ . '/bot_error.log', $msg, FILE_APPEND);
    echo 'Ошибка: ' . htmlspecialchars($e->getMessage());
}