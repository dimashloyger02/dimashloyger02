<?php
$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    $chat = $update['message']['chat']['id'];
    $text = $update['message']['text'] ?? '';
    file_get_contents("https://api.telegram.org/bot" . getenv('BOT_TOKEN') .
        "/sendMessage?chat_id={$chat}&text=" . urlencode('Эхо: ' . $text));
}

http_response_code(200);
echo 'ok';