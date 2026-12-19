<?php
$token = '8318160592:AAEz8WBliu1gE9wp7solUfpp22mlvzFrdOY';           // вставить токен на время теста, потом удалить
$chat_id = '1763784339';         // твой Telegram ID: только тебе бот отвечает

$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    $chat = $update['message']['chat']['id'];
    $text = $update['message']['text'] ?? '';

    if ($chat_id === '' || (string)$chat === $chat_id) {
        $url = "https://api.telegram.org/bot{$token}/sendMessage?chat_id={$chat}&text="
            . urlencode('Эхо: ' . $text);
        $resp = @file_get_contents($url);
        file_put_contents(__DIR__ . '/tg_log.txt',
            date('c') . " chat={$chat} resp=" . var_export($resp, true) . "\n",
            FILE_APPEND);
    } else {
        file_put_contents(__DIR__ . '/tg_log.txt',
            date('c') . " чужой chat={$chat} — промолчал\n", FILE_APPEND);
    }
}

http_response_code(200);
echo 'ok';