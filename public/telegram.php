<?php
// мини-загрузчик .env из корня репо
$env = parse_ini_file(__DIR__ . '/../.env');
$token   = $env['TELEGRAM_TOKEN'] ?? '';
$chat_id = $env['CHAT_ID'] ?? '';

$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    $chat = $update['message']['chat']['id'];
    $text = trim($update['message']['text'] ?? '');

    if ($chat_id === '' || (string)$chat === (string)$chat_id) {

        // --- выбор ответа по тексту ---
        if ($text === '/start') {
            $reply = "Привет! Я бот твоего каталога 🎮\n\n"
                   . "Команды:\n"
                   . "/start — показать это меню\n"
                   . "/products — список товаров (скоро)";
        } elseif ($text === '/products') {
            $reply = 'Команда /products в разработке — скоро здесь будет список товаров.';
        } elseif (mb_strtolower($text) === 'привет' || mb_strtolower($text) === 'hello') {
            $reply = 'Привет! Напиши /start, чтобы увидеть, что я умею.';
        } else {
            $reply = 'Эхо: ' . $text;   // пока оставляем эхо для всего остального
        }

        $url = "https://api.telegram.org/bot{$token}/sendMessage?chat_id={$chat}&text="
            . urlencode($reply);
        $resp = @file_get_contents($url);
        file_put_contents(__DIR__ . '/../tg_log.txt',
            date('c') . " chat={$chat} text={$text} resp=" . var_export($resp, true) . "\n",
            FILE_APPEND);

    } else {
        file_put_contents(__DIR__ . '/../tg_log.txt',
            date('c') . " чужой chat={$chat} — промолчал\n", FILE_APPEND);
    }
}

http_response_code(200);
echo 'ok';