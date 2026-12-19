<?php
// мини-загрузчик .env из корня репо
$env = parse_ini_file(__DIR__ . '/../.env');
$token   = $env['TELEGRAM_TOKEN'] ?? '';
$chat_id = $env['CHAT_ID'] ?? '';

// --- отправка сообщения в Telegram ---
function api_send($chat, $text) {
    global $token;
    $url = "https://api.telegram.org/bot{$token}/sendMessage?chat_id={$chat}&text="
        . urlencode($text);
    return @file_get_contents($url);
}

// --- лог: пробуем корень, затем public; если никуда нельзя — просто молчим ---
function log_write($line) {
    foreach ([__DIR__ . '/../tg_log.txt', __DIR__ . '/tg_log.txt'] as $f) {
        if (@file_put_contents($f, $line, FILE_APPEND) !== false) {
            return true;
        }
    }
    return false;
}

$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    $chat = $update['message']['chat']['id'];
    $text = trim($update['message']['text'] ?? '');

    if ($chat_id === '' || (string)$chat === (string)$chat_id) {

        if ($text === '/start') {
            $reply = "Привет! Я бот твоего каталога 🎮\n\n"
                   . "Команды:\n"
                   . "/start — показать это меню\n"
                   . "/brawl — BrawlTools (скоро)";
        } elseif ($text === '/brawl') {
            $reply = 'Команда /brawl в разработке — скоро здесь будет топ из BrawlTools.';
        } elseif (mb_strtolower($text) === 'привет' || mb_strtolower($text) === 'hello') {
            $reply = 'Привет! Напиши /start, чтобы увидеть, что я умею.';
        } else {
            $reply = 'Эхо: ' . $text;
        }

        api_send($chat, $reply);
        log_write(date('c') . " chat={$chat} text={$text}\n");

    } else {
        log_write(date('c') . " чужой chat={$chat} — промолчал\n");
    }
}

http_response_code(200);
echo 'ok';