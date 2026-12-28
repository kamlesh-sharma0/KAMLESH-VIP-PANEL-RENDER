<?php
// Simple standalone "message forward" bot (@LOADERR0_bot).
// Every incoming message is forwarded to both owner Chat IDs; /start also
// asks the user to send which loader/mod is working well.

header('Content-Type: application/json');

$TOKEN  = '9259789645:AAGepdjzJyXNUTw4fRJx53zzbuLVuG1iUaI';
$SECRET = 'loaderr0_fwd_9f8a7c6b';
$OWNERS = ['8491502594', '8607810430'];

if (($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '') !== $SECRET) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

$raw = file_get_contents('php://input');
$update = json_decode($raw ?: '{}', true);
if (! is_array($update)) { echo json_encode(['ok' => true]); exit; }

$m = $update['message'] ?? $update['edited_message'] ?? $update['channel_post'] ?? null;
if (! is_array($m) || empty($m['chat']['id'])) { echo json_encode(['ok' => true]); exit; }

function tg_api(string $method, array $payload): array
{
    global $TOKEN;
    $ch = curl_init('https://api.telegram.org/bot' . $TOKEN . '/' . $method);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($res ?: '{}', true);
    return is_array($data) ? $data : ['ok' => false];
}

$chatId  = (string) $m['chat']['id'];
$from    = $m['from'] ?? [];
$fromId  = (string) ($from['id'] ?? '');
$isOwner = in_array($fromId, $OWNERS, true);
$name    = trim(((string) ($from['first_name'] ?? '')) . ' ' . ((string) ($from['last_name'] ?? ''))) ?: 'Unknown';
$uname   = ! empty($from['username']) ? '@' . $from['username'] : '❌ nahi hai';
$text    = (string) ($m['text'] ?? $m['caption'] ?? '[media]');
$isStart = (bool) preg_match('/^\/start\b/i', trim($text));

// Owner replies to a forwarded "NEW MESSAGE" prompt -> DM that one user only.
$replyTo = is_array($m['reply_to_message'] ?? null) ? $m['reply_to_message'] : null;
if ($isOwner && is_array($replyTo) && ! empty($replyTo['from']['is_bot'])) {
    $prompt = (string) ($replyTo['text'] ?? '');
    if (stripos($prompt, 'NEW MESSAGE') !== false
        && preg_match('/<code>(\d{5,20})<\/code>/', $prompt, $rm)) {
        $target = $rm[1];
        $body = trim($text);
        if ($body !== '') {
            $res = tg_api('sendMessage', [
                'chat_id' => $target,
                'text' => $body,
            ]);
            tg_api('sendMessage', [
                'chat_id' => $chatId,
                'text' => ! empty($res['ok'])
                    ? '✅ Reply bhej diya: <code>' . $target . '</code>'
                    : '❌ Reply fail: ' . (string) ($res['description'] ?? 'Telegram error'),
                'parse_mode' => 'HTML',
            ]);
        }
        echo json_encode(['ok' => true, 'owner_reply' => true, 'target' => $target]);
        exit;
    }
}

// Owner manual command: /reply <chatId> <message>
if ($isOwner && preg_match('/^\/reply\s+(\d{5,20})\s+(.+)$/isu', trim($text), $rm)) {
    $res = tg_api('sendMessage', ['chat_id' => $rm[1], 'text' => trim($rm[2])]);
    tg_api('sendMessage', [
        'chat_id' => $chatId,
        'text' => ! empty($res['ok'])
            ? '✅ Reply bhej diya: <code>' . $rm[1] . '</code>'
            : '❌ Reply fail: ' . (string) ($res['description'] ?? 'Telegram error'),
        'parse_mode' => 'HTML',
    ]);
    echo json_encode(['ok' => true, 'owner_reply' => true, 'target' => $rm[1]]);
    exit;
}

// Owner ke apne messages kabhi wapas owners ko forward nahi — loop/self-forward rokne ke liye.
if ($isOwner) {
    $replied = false;
    if ($isStart) {
        $r = tg_api('sendMessage', [
            'chat_id' => $chatId,
            'text' => 'Bhejo jo loader ya mod acha chal raha hai 👇',
        ]);
        $replied = ! empty($r['ok']);
    }
    echo json_encode(['ok' => true, 'owner' => true, 'forwarded' => 0, 'replied' => $replied]);
    exit;
}

$forwarded = 0;
foreach ($OWNERS as $owner) {
    tg_api('sendMessage', [
        'chat_id' => $owner,
        'text' => "📩 <b>NEW MESSAGE</b>\n👤 " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
            . "\n🧑‍💻 " . htmlspecialchars($uname, ENT_QUOTES, 'UTF-8')
            . "\n🆔 <code>" . $chatId . '</code>'
            . "\n💬 " . htmlspecialchars(mb_substr($text, 0, 800), ENT_QUOTES, 'UTF-8')
            . "\n\n↩️ <b>Is message ka reply karke isi user ko private reply bhejo.</b>",
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
        'reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Reply to this user'],
    ]);
    if (! empty($m['message_id'])) {
        $cp = tg_api('copyMessage', [
            'chat_id' => $owner,
            'from_chat_id' => $chatId,
            'message_id' => (int) $m['message_id'],
        ]);
        if (! empty($cp['ok'])) { $forwarded++; }
    }
}

$replied = false;
if ($isStart) {
    $r = tg_api('sendMessage', [
        'chat_id' => $chatId,
        'text' => 'Bhejo jo loader ya mod acha chal raha hai 👇',
    ]);
    $replied = ! empty($r['ok']);
}

echo json_encode(['ok' => true, 'forwarded' => $forwarded, 'replied' => $replied]);
