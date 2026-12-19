<?php
Bot::serveFromYhub();

$resp = @file_get_contents($url);          // URL с sendMessage
file_put_contents(__DIR__ . '/tg_log.txt',
    date('c') . " -> " . var_export($resp, true) . "\n", FILE_APPEND);
