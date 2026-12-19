<?php
// мини-загрузчик .env из корня репо
$env = parse_ini_file(__DIR__ . '/../.env');
$token   = $env['TELEGRAM_TOKEN'] ?? '';
$chat_id = $env['CHAT_ID'] ?? '';

// --- отправка обычного сообщения ---
function api_send($chat, $text, $mode = null) {
    global $token;
    $url = "https://api.telegram.org/bot{$token}/sendMessage";

    $payload = ['chat_id' => $chat, 'text' => $text];
    if ($mode !== null) {
        $payload['parse_mode'] = $mode;
    }

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => json_encode($payload),
        ]
    ]);
    return @file_get_contents($url, false, $ctx);
}

// --- отправка rich-сообщения (Bot API 10.1+) ---
function api_send_rich($chat, $html) {
    global $token;
    $url = "https://api.telegram.org/bot{$token}/sendRichMessage";

    $payload = [
        'chat_id'      => $chat,
        'rich_message' => ['html' => $html],
    ];

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => json_encode($payload),
        ]
    ]);
    return @file_get_contents($url, false, $ctx);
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

$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    $chat = $update['message']['chat']['id'];
    $text = trim($update['message']['text'] ?? '');

    if ($chat_id === '' || (string)$chat === (string)$chat_id) {

        if ($text === '/start') {
            $reply = "Привет! Я бот твоего каталога 🎮\n\n"
                   . "Команды:\n"
                   . "/start — показать это меню\n"
                   . "/event — топ ивента BrawlTools";
            api_send($chat, $reply);

        } elseif ($text === '/event' || $text === '/brawl') {
            $eventId = (int)($env['BRAWL_EVENT_ID'] ?? 223);
            $data = btBoard($eventId);

            if ($data === null) {
                api_send($chat, '⚠️ API ивента недоступен или отказал в доступе.');
            } else {
                $items = $data['players'] ?? [];
                $ev    = $data['event'] ?? [];

                if (!count($items)) {
                    api_send($chat, '⚠️ В ивенте пока нет участников.');
                } else {
                    $evName = htmlspecialchars((string)($ev['eventName'] ?? 'Ивент'));

                    $rich = "<h2>🏆 {$evName} — топ</h2>"
                          . "<table bordered>"
                          . "<tr><th>#</th><th>Игрок</th><th>Трофеи</th><th>Пуш</th><th>🔥</th></tr>";

                    $i = 1;
                    foreach (array_slice($items, 0, 10) as $p) {
                        $name   = htmlspecialchars((string)($p['playerName'] ?? '?'));
                        $tr     = number_format($p['playerTrophies'] ?? 0, 0, '', ' ');
                        $push   = '+' . number_format($p['pushedTrophies'] ?? 0, 0, '', ' ');
                        $streak = $p['winstreak'] ?? 0;

                        $rich .= '<tr><td>' . ($i === 1 ? "<mark>{$i}</mark>" : $i)
                               . "</td><td>{$name}</td><td>{$tr}</td><td>{$push}</td><td>{$streak}</td></tr>";
                        $i++;
                    }

                    $rich .= '</table>'
                           . '<footer>Обновление каждые 10 минут · Данные: BrawlTools Events</footer>';

                    api_send_rich($chat, $rich);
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