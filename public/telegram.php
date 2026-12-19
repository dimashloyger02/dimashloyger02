<?php
// конфиг из public/config.php (в .gitignore!)
$env = require __DIR__ . '/config.php';

$token   = $env['TELEGRAM_TOKEN'] ?? '';
$chat_id = $env['CHAT_ID'] ?? '';
$admin_id = $env['ADMIN_ID'] ?? '';
$channel_id = $env['CHANNEL_ID'] ?? '';
$group_id = $env['GROUP_ID'] ?? '';

// --- универсальный вызов метода Bot API ---
function api_call($method, $payload = []) {
    global $token;
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => json_encode($payload),
        ]
    ]);
    return @file_get_contents("https://api.telegram.org/bot{$token}/{$method}", false, $ctx);
}

// --- отправка обычного сообщения ---
function api_send($chat, $text) {
    return api_call('sendMessage', ['chat_id' => $chat, 'text' => $text]);
}

// --- отправка rich-сообщения (Bot API 10.1+) ---
function api_send_rich($chat, $html) {
    return api_call('sendRichMessage', [
        'chat_id'      => $chat,
        'rich_message' => ['html' => $html],
    ]);
}

// --- счёт на звёзды (Telegram Stars, XTR) ---
function api_send_invoice($chat, $tag, $stars = 10) {
    return api_call('sendInvoice', [
        'chat_id'     => $chat,
        'title'       => 'Регистрация тега',
        'description' => "Регистрация тега #{$tag}",
        'payload'     => 'reg_' . $tag,
        'currency'    => 'XTR',
        'prices'      => [['label' => 'Регистрация', 'amount' => $stars]],
    ]);
}

// --- запрос лидерборда ивента BrawlTools ---
function btBoard($eventId) {
    $url = "https://events.brawltools.net/pushevents/{$eventId}/leaderboard";

    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36\r\n"
                      . "Accept: application/json\r\n"
                      . "Referer: https://events.brawltools.net/event-{$eventId}\r\n",
            'timeout' => 10,
        ]
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        return null;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

// --- сборка rich-таблицы из ответа BrawlTools ---
function buildTopRich($data) {
    $items = $data['players'] ?? [];
    $ev    = $data['event'] ?? [];
    if (!count($items)) return null;

    $evName = htmlspecialchars((string)($ev['eventName'] ?? 'Ивент'));

    $rich = "<h2>🏆 {$evName} — топ</h2>"
          . "<table bordered>"
          . "<tr><th>#</th><th>Игрок</th><th>Пуш</th><th>🔥</th></tr>";

    $i = 1;
    foreach ($items as $p) {
        $name   = htmlspecialchars((string)($p['playerName'] ?? '?'));
        $push   = '+' . number_format($p['pushedTrophies'] ?? 0, 0, '', ' ');
        $streak = $p['winstreak'] ?? 0;

        $rich .= '<tr><td>' . ($i === 1 ? "<mark>{$i}</mark>" : $i)
               . "</td><td>{$name}</td><td>{$push}</td><td>{$streak}</td></tr>";
        $i++;
    }

    return $rich . '</table>'
         . '<footer>Обновление каждые 10 минут · Данные: BrawlTools Events</footer>';
}

$update = json_decode(file_get_contents('php://input'), true);

// --- подтверждение платежа перед списанием ---
if (isset($update['pre_checkout_query'])) {
    api_call('answerPreCheckoutQuery', [
        'pre_checkout_query_id' => $update['pre_checkout_query']['id'],
        'ok' => true,
    ]);
    http_response_code(200);
    echo 'ok';
    return;
}

// --- нажатия inline-кнопок (не используются, но пусть будут) ---
if (isset($update['callback_query'])) {
    api_call('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id']]);
    http_response_code(200);
    echo 'ok';
    return;
}

$msg = $update['message'] ?? null;

// только обычные текстовые сообщения, служебные игнорируем
if ($msg && isset($msg['text'])) {
    $chat = $msg['chat']['id'];
    $text = trim($msg['text']);

    if ($chat_id === '' || (string)$chat === (string)$chat_id) {

        // оплата прошла
        if (isset($msg['successful_payment'])) {
            $sp  = $msg['successful_payment'];
            $tag = preg_replace('/^reg_/', '', $sp['invoice_payload']);

            // здесь позже пишем тег в БД
            api_send($chat, "✅ Оплата получена: {$sp['total_amount']} ⭐\n"
                          . "Тег: #{$tag} — зарегистрирован.");
        } elseif ($text === '/start') {
            api_send($chat, "Привет! Я бот твоего каталога 🎮\n\n"
                          . "Команды:\n"
                          . "/start — показать это меню\n"
                          . "/event — топ ивента BrawlTools\n"
                          . "/reg ТЕГ — регистрация тега");

        } elseif (preg_match('/^\/reg\s+(\S+)$/i', $text, $m)) {
            $tag = htmlspecialchars($m[1]);
            api_send($chat, "Тег: {$tag}\nСчёт на 10 ⭐ создан:");
            api_send_invoice($chat, $tag, 10);

        } elseif ($text === '/reg') {
            api_send($chat, 'Формат: /reg ТЕГ — например, /reg 29F');

        } elseif ($text === '/event' || $text === '/brawl') {
            $eventId = (int)($env['BRAWL_EVENT_ID'] ?? 223);
            $data = btBoard($eventId);
            $rich = $data ? buildTopRich($data) : null;

            if (!$rich) {
                api_send($chat, '⚠️ API ивента недоступен или участников нет.');
            } else {
                api_send_rich($chat, $rich);
            }

        } elseif (preg_match('/^\/admin\s+refresh\s+top\s+event$/i', $text)) {
            if ($admin_id === '' || (string)$chat !== (string)$admin_id) {
                api_send($chat, '⛔ Команда только для админа.');
            } else {
                $eventId = (int)($env['BRAWL_EVENT_ID'] ?? 223);
                $data = btBoard($eventId);
                $rich = $data ? buildTopRich($data) : null;

                if (!$rich) {
                    api_send($chat, '⚠️ API ивента недоступен или участников нет.');
                } else {
                    // публикуем свежий топ в канал
                    if ($channel_id !== '') {
                        api_send_rich($channel_id, $rich);
                    }
                    // копию — в комментарии
                    if ($group_id !== '') {
                        api_send_rich($group_id, $rich);
                    }
                    api_send($chat, '✅ Топ обновлён');
                }
            }

        } elseif (mb_strtolower($text) === 'привет' || mb_strtolower($text) === 'hello') {
            api_send($chat, 'Привет! Напиши /start, чтобы увидеть, что я умею.');

        } else {
            api_send($chat, 'Эхо: ' . $text);
        }
    }
}

http_response_code(200);
echo 'ok';
