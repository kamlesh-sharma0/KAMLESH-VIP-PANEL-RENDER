<?php
// KAMLESH VIP PANEL — full Telegram bot engine.
// Ported from the working KAMLESH VIP LOADER board (commit 1e63fac) so a bot
// created from the panel actually WORKS on Telegram (webhook + commands).
// Public endpoint: /v2/bot.php?bot_id=<id>   (Telegram calls this)

declare(strict_types=1);
date_default_timezone_set('UTC');

// ==================== KAMLESHMODZZ ALL-ID USERINFO BOT ====================
// Webhook: /v2/bot.php?userinfo=1
// Env: USERINFO_BOT_TOKEN (Telegram Bot API token)
// Extracts every ID visible in an update: user, chat, channel, forwarded
// origin, anonymous sender_chat, replies, service/chat-member events.
function kamleshmodzz_userinfo_token(): string
{
    $v = getenv('USERINFO_BOT_TOKEN');
    if ($v === false || $v === '') $v = $_SERVER['USERINFO_BOT_TOKEN'] ?? '';
    return trim((string) $v);
}

function kamleshmodzz_userinfo_api(string $token, string $method, array $payload = []): array
{
    $ch = curl_init('https://api.telegram.org/bot' . $token . '/' . $method);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($data) ? $data : [];
}

function kamleshmodzz_userinfo_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function kamleshmodzz_userinfo_user(array $u): string
{
    $out = [];
    $out[] = 'ID: <code>' . kamleshmodzz_userinfo_h($u['id'] ?? '?') . '</code>';
    $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
    if ($name !== '') $out[] = 'Name: ' . kamleshmodzz_userinfo_h($name);
    if (!empty($u['username'])) $out[] = 'Username: @' . kamleshmodzz_userinfo_h($u['username']);
    $flags = [];
    if (!empty($u['is_bot'])) $flags[] = 'BOT';
    if (!empty($u['is_premium'])) $flags[] = 'PREMIUM';
    if (isset($u['language_code'])) $flags[] = 'lang=' . $u['language_code'];
    if ($flags) $out[] = 'Info: ' . kamleshmodzz_userinfo_h(implode(' · ', $flags));
    return implode("\n", $out);
}

function kamleshmodzz_userinfo_chat(array $c): string
{
    $out = ['Chat ID: <code>' . kamleshmodzz_userinfo_h($c['id'] ?? '?') . '</code>'];
    $out[] = 'Type: <code>' . kamleshmodzz_userinfo_h($c['type'] ?? '?') . '</code>';
    if (!empty($c['title'])) $out[] = 'Title: ' . kamleshmodzz_userinfo_h($c['title']);
    if (!empty($c['username'])) $out[] = 'Username: @' . kamleshmodzz_userinfo_h($c['username']);
    if (isset($c['member_count'])) $out[] = 'Members: ' . kamleshmodzz_userinfo_h($c['member_count']);
    return implode("\n", $out);
}

function kamleshmodzz_userinfo_origin(array $o): string
{
    $type = (string) ($o['type'] ?? 'unknown');
    $lines = ['Forward origin: <code>' . kamleshmodzz_userinfo_h($type) . '</code>'];
    $walk = function ($node, string $prefix = '') use (&$walk, &$lines): void {
        if (!is_array($node)) return;
        foreach ($node as $k => $v) {
            if (is_array($v)) {
                $walk($v, $prefix . $k . '.');
                continue;
            }
            if ($k === 'id' || $k === 'message_id' || $k === 'channel_post_message_id'
                || $k === 'user_id' || $k === 'sender_user_id' || $k === 'sender_name' || $k === 'username') {
                $lines[] = '  ' . $prefix . $k . ': <code>' . kamleshmodzz_userinfo_h($v) . '</code>';
            }
        }
    };
    $walk($o);
    return implode("\n", $lines);
}

function kamleshmodzz_userinfo_message(array $m, int $depth = 0): string
{
    $blocks = [];
    if (!empty($m['chat'])) $blocks[] = "📌 CHAT\n" . kamleshmodzz_userinfo_chat($m['chat']);
    if (!empty($m['from'])) $blocks[] = "👤 FROM USER\n" . kamleshmodzz_userinfo_user($m['from']);
    if (!empty($m['sender_chat'])) $blocks[] = "📣 SENDER CHAT (anonymous admin / channel)\n" . kamleshmodzz_userinfo_chat($m['sender_chat']);
    if (!empty($m['forward_from'])) $blocks[] = "↪️ FORWARDED FROM USER\n" . kamleshmodzz_userinfo_user($m['forward_from']);
    if (!empty($m['forward_from_chat'])) {
        $f = "↪️ FORWARDED FROM CHANNEL\n" . kamleshmodzz_userinfo_chat($m['forward_from_chat']);
        if (isset($m['forward_from_message_id'])) $f .= "\nOriginal message ID: <code>" . kamleshmodzz_userinfo_h($m['forward_from_message_id']) . '</code>';
        if (!empty($m['forward_from_sender_name'])) $f .= "\nSender name: " . kamleshmodzz_userinfo_h($m['forward_from_sender_name']);
        $blocks[] = $f;
    }
    if (!empty($m['forward_sender_name'])) $blocks[] = '↪️ Forward sender name: ' . kamleshmodzz_userinfo_h($m['forward_sender_name']);
    if (!empty($m['forward_origin'])) $blocks[] = "↪️ " . kamleshmodzz_userinfo_origin($m['forward_origin']);
    if (!empty($m['via_bot'])) $blocks[] = "🤖 VIA BOT\n" . kamleshmodzz_userinfo_user($m['via_bot']);
    if (!empty($m['left_chat_member'])) $blocks[] = "🚪 LEFT CHAT MEMBER\n" . kamleshmodzz_userinfo_user($m['left_chat_member']);
    if (!empty($m['new_chat_members']) && is_array($m['new_chat_members'])) {
        foreach ($m['new_chat_members'] as $nu) {
            if (is_array($nu)) $blocks[] = "➕ NEW CHAT MEMBER\n" . kamleshmodzz_userinfo_user($nu);
        }
    }
    if (isset($m['message_id'])) $blocks[] = 'Message ID: <code>' . kamleshmodzz_userinfo_h($m['message_id']) . '</code>';
    if ($depth < 2 && !empty($m['reply_to_message']) && is_array($m['reply_to_message'])) {
        $blocks[] = "💬 REPLIED TO\n" . kamleshmodzz_userinfo_message($m['reply_to_message'], $depth + 1);
    }
    return implode("\n\n", $blocks);
}

function kamleshmodzz_userinfo_extract(array $u): string
{
    $lines = [];
    $events = [
        'message' => '💬 MESSAGE', 'edited_message' => '✏️ EDITED MESSAGE',
        'channel_post' => '📢 CHANNEL POST', 'edited_channel_post' => '✏️ EDITED CHANNEL POST',
        'my_chat_member' => '🛠 BOT CHAT MEMBER', 'chat_member' => '👥 CHAT MEMBER',
    ];
    foreach ($events as $key => $label) {
        if (empty($u[$key]) || !is_array($u[$key])) continue;
        $data = $u[$key];
        $lines[] = $label;
        if (isset($data['old_chat_member']['status'], $data['new_chat_member']['status'])) {
            $lines[] = 'Status: <code>' . kamleshmodzz_userinfo_h($data['old_chat_member']['status']) . '</code> → <code>' . kamleshmodzz_userinfo_h($data['new_chat_member']['status']) . '</code>';
            if (!empty($data['old_chat_member']['user'])) $lines[] = "OLD MEMBER USER\n" . kamleshmodzz_userinfo_user($data['old_chat_member']['user']);
            if (!empty($data['new_chat_member']['user'])) $lines[] = "NEW MEMBER USER\n" . kamleshmodzz_userinfo_user($data['new_chat_member']['user']);
        }
        $msgLike = (isset($data['message']) && is_array($data['message'])) ? $data['message'] : $data;
        $body = kamleshmodzz_userinfo_message($msgLike, 0);
        if ($body !== '') $lines[] = $body;
    }
    if (!empty($u['callback_query']) && is_array($u['callback_query'])) {
        $cq = $u['callback_query'];
        $lines[] = "🔘 CALLBACK QUERY";
        if (!empty($cq['from'])) $lines[] = "👤 FROM USER\n" . kamleshmodzz_userinfo_user($cq['from']);
        if (!empty($cq['message'])) $lines[] = kamleshmodzz_userinfo_message($cq['message']);
        if (!empty($cq['inline_message_id'])) $lines[] = 'Inline message ID: <code>' . kamleshmodzz_userinfo_h($cq['inline_message_id']) . '</code>';
        if (isset($cq['id'])) $lines[] = 'Callback ID: <code>' . kamleshmodzz_userinfo_h($cq['id']) . '</code>';
    }
    if (!empty($u['inline_query']) && is_array($u['inline_query'])) {
        $iq = $u['inline_query'];
        $lines[] = "⌨️ INLINE QUERY";
        if (!empty($iq['from'])) $lines[] = "👤 FROM USER\n" . kamleshmodzz_userinfo_user($iq['from']);
        if (isset($iq['id'])) $lines[] = 'Inline query ID: <code>' . kamleshmodzz_userinfo_h($iq['id']) . '</code>';
    }
    if (!empty($u['chosen_inline_result']) && is_array($u['chosen_inline_result'])) {
        $ci = $u['chosen_inline_result'];
        $lines[] = "✅ CHOSEN INLINE RESULT";
        if (!empty($ci['from'])) $lines[] = "👤 FROM USER\n" . kamleshmodzz_userinfo_user($ci['from']);
        if (isset($ci['inline_message_id'])) $lines[] = 'Inline message ID: <code>' . kamleshmodzz_userinfo_h($ci['inline_message_id']) . '</code>';
    }
    return implode("\n\n", $lines);
}

function kamleshmodzz_userinfo_send(string $token, $chatId, string $text, $replyTo = null, bool $plain = false): void
{
    if (!$chatId) return;
    $payload = [
        'chat_id' => $chatId,
        'text' => $text,
        'disable_web_page_preview' => true,
    ];
    if (!$plain) $payload['parse_mode'] = 'HTML';
    if ($replyTo) $payload['reply_to_message_id'] = $replyTo;
    @kamleshmodzz_userinfo_api($token, 'sendMessage', $payload);
}

// Classic @userinfobot style: show @username, Id, First, Last, Lang for a user
// or @username, Id, Title, t.me link for a channel. Handles both legacy
// forward_from_chat and Bot API 7.x forward_origin.
function kamleshmodzz_userinfo_classic(array $m): string
{
    $user = $m['forward_from'] ?? null;
    $channel = null;
    $channelMsgId = 0;
    $hiddenName = null;
    $origin = $m['forward_origin'] ?? null;

    if (!is_array($user) && is_array($origin)) {
        $t = (string) ($origin['type'] ?? '');
        if ($t === 'user') $user = $origin['sender_user'] ?? null;
        elseif ($t === 'channel') {
            $channel = $origin['chat'] ?? null;
            $channelMsgId = (int) ($origin['channel_post_message_id'] ?? 0);
        } elseif ($t === 'hidden') $hiddenName = $origin['sender_name'] ?? null;
        elseif ($t === 'chat' || $t === 'giveaway' || $t === 'giveaway_winners') {
            $channel = $origin['chat'] ?? ($origin['sender_chat'] ?? null);
        }
    }
    if (!is_array($user) && !is_array($channel) && $hiddenName === null) {
        if (!empty($m['forward_from_chat']) && is_array($m['forward_from_chat'])) {
            $channel = $m['forward_from_chat'];
            $channelMsgId = (int) ($m['forward_from_message_id'] ?? 0);
        } elseif (!empty($m['sender_chat']) && is_array($m['sender_chat'])) {
            $channel = $m['sender_chat'];
        } else {
            $user = $m['from'] ?? null;
        }
    }

    $lines = [];
    if (is_array($user)) {
        if (!empty($user['username'])) $lines[] = '@' . $user['username'];
        $lines[] = 'Id: ' . ($user['id'] ?? '?');
        $lines[] = 'First: ' . ($user['first_name'] ?? '');
        if (!empty($user['last_name'])) $lines[] = 'Last: ' . $user['last_name'];
        if (!empty($user['language_code'])) $lines[] = 'Lang: ' . $user['language_code'];
    } elseif (is_array($channel)) {
        if (!empty($channel['username'])) $lines[] = '@' . $channel['username'];
        $lines[] = 'Id: ' . ($channel['id'] ?? '?');
        if (!empty($channel['title'])) $lines[] = 'Title: ' . $channel['title'];
        if (!empty($channel['username']) && $channelMsgId > 0) {
            $lines[] = 'https://t.me/' . $channel['username'] . '/' . $channelMsgId;
        }
    } elseif ($hiddenName !== null) {
        $lines[] = 'Sender: ' . $hiddenName;
        $lines[] = 'Id: hidden (forwarded messages are hidden)';
    } else {
        return '';
    }
    return implode("\n", $lines);
}

function kamleshmodzz_userinfo_getchat(string $token, string $target): string
{
    $res = kamleshmodzz_userinfo_api($token, 'getChat', ['chat_id' => $target]);
    if (empty($res['ok']) || empty($res['result'])) {
        return '❌ getChat failed: ' . kamleshmodzz_userinfo_h($res['description'] ?? 'unknown error');
    }
    $c = $res['result'];
    $lines = ['🏷 CHAT / CHANNEL INFO', kamleshmodzz_userinfo_chat($c)];
    foreach (['description' => 'Description', 'invite_link' => 'Invite link', 'business_message' => 'Business msg'] as $k => $label) {
        if (!empty($c[$k])) $lines[] = $label . ': ' . kamleshmodzz_userinfo_h($c[$k]);
    }
    if (!empty($c['pinned_message']['message_id'])) $lines[] = 'Pinned message ID: <code>' . kamleshmodzz_userinfo_h($c['pinned_message']['message_id']) . '</code>';
    return implode("\n", $lines);
}

function kamleshmodzz_userinfo_handle(array $u, string $token): void
{
    $raw = file_get_contents('php://input');
    $updateId = $u['update_id'] ?? 0;

    if (!empty($u['callback_query']) && is_array($u['callback_query'])) {
        @kamleshmodzz_userinfo_api($token, 'answerCallbackQuery', ['callback_query_id' => $u['callback_query']['id'] ?? '']);
    }

    $main = $u['message'] ?? $u['edited_message'] ?? $u['channel_post'] ?? $u['edited_channel_post'] ?? $u['my_chat_member'] ?? $u['chat_member'] ?? [];
    $chat = $main['chat'] ?? ($u['callback_query']['message']['chat'] ?? []);
    $from = $main['from'] ?? ($u['callback_query']['from'] ?? ($u['inline_query']['from'] ?? []));
    $chatId = $chat['id'] ?? null;
    $userId = $from['id'] ?? null;
    $replyTo = $main['message_id'] ?? null;
    $text = trim((string) ($main['text'] ?? ($u['callback_query']['data'] ?? '')));
    $cmd = strtolower(explode(' ', $text)[0]);
    $cmd = explode('@', $cmd)[0];

    // Bot added/promoted in a channel or group -> immediately show the chat ID there.
    if (!empty($u['my_chat_member']) && is_array($u['my_chat_member'])) {
        $newStatus = $u['my_chat_member']['new_chat_member']['status'] ?? '';
        if (in_array($newStatus, ['administrator', 'member', 'creator'], true) && $chatId) {
            kamleshmodzz_userinfo_send($token, $chatId,
                "✅ <b>Bot connected!</b>\n" . kamleshmodzz_userinfo_chat($chat)
                . "\n\nChannel ID: <code>" . kamleshmodzz_userinfo_h($chatId) . '</code>');
        }
    }

    // /start behaves exactly like @userinfobot: just show your own ID.
    if ($cmd === '/start') {
        $classic = kamleshmodzz_userinfo_classic($main);
        if ($classic !== '') kamleshmodzz_userinfo_send($token, $userId ?: $chatId, $classic, null, true);
        return;
    }
    if ($cmd === '/help') {
        $help = "🤖 <b>KAMLESHMODZZ — User Info Bot</b> (like @userinfobot)\n\n"
            . "Koi bhi message ya post <b>Forward</b> karo → us user/channel ka ID aa jayega.\n\n"
            . "<b>Commands:</b>\n"
            . "/start — apna ID\n"
            . "/all — saare IDs (chat, forward, reply, origin)\n"
            . "/chat — current chat/channel ki full info\n"
            . "/channel &lt;@username ya -100id&gt; — kisi bhi channel ka ID\n"
            . "/raw — poora raw update JSON\n"
            . "/me — bot ka own ID\n\n"
            . "Channel ID nikalne ke liye bot ko channel me Administrator banao ya koi post forward karo (<code>-100...</code>).";
        kamleshmodzz_userinfo_send($token, $userId ?: $chatId, $help);
        return;
    }
    if ($cmd === '/me') {
        $me = kamleshmodzz_userinfo_api($token, 'getMe', []);
        $r = $me['result'] ?? [];
        kamleshmodzz_userinfo_send($token, $userId ?: $chatId,
            "🤖 <b>BOT ID</b>\n" . kamleshmodzz_userinfo_user($r));
        return;
    }
    if ($cmd === '/chat') {
        if (!$chatId) return;
        kamleshmodzz_userinfo_send($token, $chatId, kamleshmodzz_userinfo_getchat($token, (string) $chatId), $replyTo);
        return;
    }
    if ($cmd === '/channel') {
        $target = trim(substr($text, strlen('/channel')));
        if ($target === '') {
            kamleshmodzz_userinfo_send($token, $userId ?: $chatId, 'Usage: <code>/channel @username</code> ya <code>/channel -1001234567890</code>');
            return;
        }
        kamleshmodzz_userinfo_send($token, $userId ?: $chatId, kamleshmodzz_userinfo_getchat($token, $target));
        return;
    }
    if ($cmd === '/raw') {
        $pretty = is_string($raw) ? json_encode(json_decode($raw, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        $pretty = (string) $pretty;
        if (function_exists('mb_substr')) $pretty = mb_substr($pretty, 0, 3500);
        else $pretty = substr($pretty, 0, 3500);
        kamleshmodzz_userinfo_send($token, $userId ?: $chatId,
            "🧾 <b>RAW UPDATE (IDs highlighted)</b>\n<pre>" . kamleshmodzz_userinfo_h($pretty) . '</pre>');
        return;
    }
    // Ignore messages from bots to avoid feedback loops.
    if (!empty($from['is_bot'])) return;

    // In a channel, /id or /all prints the channel's own ID right there.
    if (!empty($u['channel_post']) && $chatId && in_array($cmd, ['/id', '/all'], true)) {
        kamleshmodzz_userinfo_send($token, $chatId, kamleshmodzz_userinfo_chat($chat));
        return;
    }

    // Default = exact @userinfobot behaviour: DM the sender with the ID of
    // the forwarded user/channel, or their own ID if nothing was forwarded.
    if ($cmd !== '/all') {
        $classic = kamleshmodzz_userinfo_classic($main);
        if ($classic !== '' && $userId) {
            kamleshmodzz_userinfo_send($token, $userId, $classic, null, true);
        }
        return;
    }

    $info = kamleshmodzz_userinfo_extract($u);
    if ($info === '') return;
    $msg = "🆔 <b>SAB IDs — KAMLESHMODZZ</b>\n\n" . $info
        . "\n\n<code>update_id: " . kamleshmodzz_userinfo_h($updateId) . '</code>';

    // Reply in the same chat (works for private, group, and channel where bot is admin).
    if ($chatId && ($chat['type'] ?? '') !== 'channel') {
        kamleshmodzz_userinfo_send($token, $chatId, $msg, $replyTo);
    } elseif ($chatId && ($chat['type'] ?? '') === 'channel') {
        kamleshmodzz_userinfo_send($token, $chatId, $msg);
    }
    // Also DM the sender when the message came from a group/channel.
    if ($userId && $chatId && (string) $userId !== (string) $chatId && ($chat['type'] ?? '') !== 'private') {
        kamleshmodzz_userinfo_send($token, $userId, $msg);
    }
}

function kamleshmodzz_userinfo_entry(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    $token = kamleshmodzz_userinfo_token();
    if ($token === '') {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'USERINFO_BOT_TOKEN missing']);
        exit;
    }
    $raw = file_get_contents('php://input');
    $u = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($u)) {
        echo json_encode(['ok' => true, 'note' => 'KAMLESHMODZZ All-ID UserInfo Bot endpoint']);
        exit;
    }
    try {
        kamleshmodzz_userinfo_handle($u, $token);
    } catch (Throwable $e) {
        error_log('KAMLESHMODZZ userinfo bot error: ' . $e->getMessage());
    }
    echo json_encode(['ok' => true]);
    exit;
}

if (($_GET['userinfo'] ?? '') === '1') {
    kamleshmodzz_userinfo_entry();
}
// ==================== END KAMLESHMODZZ ALL-ID USERINFO BOT ====================

function kvl_env(string $key, string $default = ''): string
{
    $v = getenv($key);
    if ($v !== false && $v !== '') return (string) $v;
    if (isset($_SERVER[$key]) && (string) $_SERVER[$key] !== '') return (string) $_SERVER[$key];
    return $default;
}

function kvl_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $url = kvl_env('DATABASE_URL');
    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) throw new RuntimeException('DATABASE_URL missing/invalid');
    $host = (string) $parts['host'];
    $port = (int) ($parts['port'] ?? 5432);
    $db = ltrim((string) ($parts['path'] ?? '/neondb'), '/');
    $dsn = 'pgsql:host=' . $host . ';port=' . $port . ';dbname=' . $db . ';sslmode=require';
    $pdo = new PDO($dsn, urldecode((string) ($parts['user'] ?? '')), urldecode((string) ($parts['pass'] ?? '')), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function kvl_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function kvl_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function kvl_http_json(string $url, array $payload): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 10,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) return ['ok' => false, 'error' => $err ?: 'curl error', 'status' => $code];
    $data = json_decode($raw, true);
    return ['ok' => $code >= 200 && $code < 300 && is_array($data) && !empty($data['ok']), 'status' => $code, 'data' => $data, 'raw' => $raw];
}

function kvl_bot_webhook_url(string $botId): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $scheme = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) ? (string)$_SERVER['HTTP_X_FORWARDED_PROTO'] : 'https';
    return $scheme . '://' . $host . '/v2/bot.php?bot_id=' . rawurlencode($botId);
}


function kvl_bot_send(string $token, $chatId, string $text, array $extra = []): array
{
    $payload = array_merge([
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
    ], $extra);
    $res = @kvl_http_json('https://api.telegram.org/bot' . $token . '/sendMessage', $payload);
    return is_array($res) ? $res : [];
}
function kvl_bot_pin(string $token, $chatId, $messageId): void
{
    if (!$messageId) return;
    @kvl_http_json('https://api.telegram.org/bot' . $token . '/pinChatMessage', [
        'chat_id' => $chatId,
        'message_id' => $messageId,
        'disable_notification' => true,
    ]);
}
function kvl_bot_answer_cb(string $token, string $id, string $text=''): void
{
    if ($id === '') return;
    @kvl_http_json('https://api.telegram.org/bot' . $token . '/answerCallbackQuery', ['callback_query_id'=>$id,'text'=>$text,'cache_time'=>0]);
}
function kvl_bot_send_pin(string $token, $chatId, string $text, array $extra = []): void
{
    $payload = array_merge([
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
    ], $extra);
    $res = @kvl_http_json('https://api.telegram.org/bot' . $token . '/sendMessage', $payload);
    $msgId = $res['result']['message_id'] ?? null;
    if ($msgId) kvl_bot_pin($token, $chatId, $msgId);
}
function kvl_bot_owner_user(): ?array
{
    $pdo = kvl_db();
    $st = $pdo->prepare("SELECT * FROM kvl_users WHERE role='owner' ORDER BY id ASC LIMIT 1");
    $st->execute();
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if (!$u) {
        $st = $pdo->prepare("SELECT id_users,username,fullname,email,password,level,saldo FROM users WHERE level=1 ORDER BY id_users ASC LIMIT 1");
        $st->execute();
        $v = $st->fetch(PDO::FETCH_ASSOC);
        if ($v) {
            $pdo->prepare('INSERT INTO kvl_users (id,username,fullname,email,password_hash,role,status,saldo,created_at) VALUES (?,?,?,?,?,?,1,?,?)')
                ->execute([(int)$v['id_users'],$v['username'],$v['fullname'] ?: $v['username'],$v['email'] ?: '',$v['password'],'owner',(int)$v['saldo'],gmdate('c')]);
            $st = $pdo->prepare("SELECT * FROM kvl_users WHERE role='owner' ORDER BY id ASC LIMIT 1");
            $st->execute(); $u = $st->fetch(PDO::FETCH_ASSOC);
        }
    }
    return $u ?: null;
}
function kvl_bot_settings(): array
{
    $settings = [];
    foreach (kvl_db()->query('SELECT skey,svalue FROM kvl_settings') as $row) $settings[(string)$row['skey']] = (string)$row['svalue'];
    return $settings;
}
function kvl_bot_set_setting(string $k, string $v): void
{
    $pdo = kvl_db();
    $sql = (function_exists('kvl_driver') && kvl_driver()==='mysql')
        ? "INSERT INTO kvl_settings (skey,svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)"
        : "INSERT INTO kvl_settings (skey,svalue) VALUES (?,?) ON CONFLICT(skey) DO UPDATE SET svalue=excluded.svalue";
    $st = $pdo->prepare($sql);
    try { $st->execute([$k,$v]); }
    catch (Throwable $e) {
        try { $pdo->prepare('DELETE FROM kvl_settings WHERE skey=?')->execute([$k]); } catch(Throwable $e2){}
        $pdo->prepare('INSERT INTO kvl_settings (skey,svalue) VALUES (?,?)')->execute([$k,$v]);
    }
}
function kvl_bot_get_json_setting(string $k, $default) {
    $s = kvl_bot_settings();
    $v = json_decode((string)($s[$k] ?? ''), true);
    return is_array($v) ? $v : $default;
}
function kvl_bot_save_json_setting(string $k, $v): void { kvl_bot_set_setting($k, json_encode($v, JSON_UNESCAPED_UNICODE)); }
function kvl_bot_plans(): array { $plans=[]; foreach (kvl_db()->query('SELECT * FROM kvl_plans ORDER BY sort_order ASC, id ASC') as $p) $plans[]=$p; return $plans; }
function kvl_bot_fmt_money($n): string { return '$' . number_format((float)$n, 0, '.', ','); }
function kvl_bot_h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function kvl_bot_parse_hours(string $text): ?int
{
    $t = mb_strtolower($text);
    if (preg_match('/(\d+)\s*(hour|hr|hrs|ghanta|ghante|h)\b/u', $t, $m)) return max(1,(int)$m[1]);
    if (preg_match('/(\d+)\s*(day|days|din|d)\b/u', $t, $m)) return max(1,(int)$m[1]) * 24;
    if (preg_match('/(\d+)\s*(week|weeks|hafta|hafte|w)\b/u', $t, $m)) return max(1,(int)$m[1]) * 168;
    if (preg_match('/(\d+)\s*(month|months|mahina|mahine)\b/u', $t, $m)) return max(1,(int)$m[1]) * 720;
    return null;
}
function kvl_bot_parse_devices(string $text): int
{
    $t = mb_strtolower($text);
    if (preg_match('/(\d+)\s*(device|devices|user|users|log|logo|logon|logos)\b/u', $t, $m)) return max(1, (int)$m[1]);
    return 1;
}
function kvl_bot_find_plan_by_hours(int $hours): ?array { foreach (kvl_bot_plans() as $p) { if ((int)$p['hours']===$hours) return $p; } return null; }

function kvl_bot_make_key(array $user, int $hours, int $maxDevices, string $game = 'BGMI', string $customCode=''): array
{
    $pdo = kvl_db();
    $plan = kvl_bot_find_plan_by_hours($hours);
    $label = $plan ? (string)$plan['label'] : ($hours . 'H');
    $per = $plan ? (int)$plan['per'] : 0;
    $cost = $per * max(1, $maxDevices);
    if (($user['role'] ?? '') !== 'owner') {
        $saldo = (int)($user['saldo'] ?? 0);
        if ($cost > 0 && $saldo < $cost) return ['ok'=>false,'error'=>"LOW BALANCE\nNEED: ".kvl_bot_fmt_money($cost)."\nYOUR BALANCE: ".kvl_bot_fmt_money($saldo)];
        if ($cost > 0) $pdo->prepare('UPDATE kvl_users SET saldo = saldo - ? WHERE id = ?')->execute([$cost,(int)$user['id']]);
    } else { $cost = 0; }

    // Panel-compatible format: USERNAME-DAYS-RANDOM4 (e.g. KAMLESH-1D-A3F9)
    $uname = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($user['username'] ?? 'KAMLESH')));
    if ($uname === '') $uname = 'KAMLESH';
    $days = $hours >= 24 ? (int)round($hours / 24) : 0;
    $dayTag = $days >= 1 ? ($days . 'D') : ($hours . 'H');
    $code = $customCode !== ''
        ? strtoupper(trim($customCode))
        : ($uname . '-' . $dayTag . '-' . strtoupper(bin2hex(random_bytes(2))));
    $code = preg_replace('/[^A-Z0-9_-]/', '', $code);
    if ($code === '') return ['ok'=>false,'error'=>'INVALID KEY CODE'];
    $exists = $pdo->prepare('SELECT id FROM kvl_keys WHERE code=? LIMIT 1'); $exists->execute([$code]);
    if ($exists->fetch()) return ['ok'=>false,'error'=>'KEY CODE ALREADY EXISTS'];

    $now = gmdate('c');
    // Timer starts only on first device connect (panel behaviour).
    $expires = null;
    $id = (int)(microtime(true) * 1000) + random_int(1,999);
    $pdo->prepare('INSERT INTO kvl_keys (id, code, game, plan_label, devices, max_devices, status, created_label, owner_id, expires_at, created_at, updated_at) VALUES (?,?,?,?,?,?,?, ?,?,?,?,?)')
        ->execute([$id,$code,$game,$label,0,max(1,$maxDevices),'unused','Just now',(int)$user['id'],$expires,$now,$now]);
    // Mirror into the panel's keys_code table so the Bot Board / Dashboard show the same key.
    try {
        $exists = $pdo->prepare('SELECT id_keys FROM keys_code WHERE user_key=? LIMIT 1'); $exists->execute([$code]);
        if (!$exists->fetch()) {
            $expirySql = null; // starts on first connect
            $pdo->prepare('INSERT INTO keys_code (game,user_key,duration,expired_date,max_devices,devices,status,registrator,created_at,updated_at) VALUES (?,?,?,?,?,NULL,1,?,?,?)')
                ->execute([$game,$code,$hours,$expirySql,max(1,$maxDevices),(string)($user['username'] ?? 'KAMLESH'),$now,$now]);
        }
    } catch (Throwable $e) {}
    return ['ok'=>true,'code'=>$code,'plan'=>$label,'devices'=>max(1,$maxDevices),'expires'=>$expires,'cost'=>$cost,'hours'=>$hours];
}

function kvl_bot_is_key_request(string $text): bool
{
    $t = mb_strtolower($text);
    if (preg_match('/^\/(key|gen)\b/u', $t)) return true;
    $hasKey = preg_match('/\b(key|generate|nikal|bana|banado|chahiye)\b/u', $t);
    $hasTime = kvl_bot_parse_hours($text) !== null;
    return (bool)($hasKey && $hasTime);
}

function kvl_bot_keyboard(bool $isOwner, bool $allowBroadcast = true): array
{
    $rows = [
        [['text'=>'🔑 KEY GENERATE','callback_data'=>'key'], ['text'=>'📋 MY KEYS','callback_data'=>'mykeys']],
        [['text'=>'💰 BALANCE','callback_data'=>'balance'], ['text'=>'💵 PRICE LIST','callback_data'=>'prices']],
        [['text'=>'✏️ CUSTOM KEY','callback_data'=>'customkey'], ['text'=>'✏️ USERNAME CHANGE','callback_data'=>'setuser']],
        [['text'=>'👑 OWNER','callback_data'=>'owner'], ['text'=>'❓ HELP','callback_data'=>'help']],
    ];
    if ($isOwner) {
        $rows[] = [['text'=>'👥 USERS','callback_data'=>'users']];
        if ($allowBroadcast) $rows[] = [['text'=>'📢 BROADCAST','callback_data'=>'broadcast']];
    }
    return ['inline_keyboard' => $rows];
}

function kvl_bot_help_text(bool $isOwner, string $name, string $chatId, bool $allowBroadcast = true): string
{
    $brand = (string)(kvl_bot_settings()['brand'] ?? 'KAMLESH');
    $txt = "👋 <b>WELCOME, " . kvl_bot_h(mb_strtoupper($name ?: 'USER')) . "!</b>\n\n"
        . "🆔 CHAT ID: <code>" . kvl_bot_h($chatId) . "</code>\n"
        . "✅ BOT ACCOUNT: <b>" . kvl_bot_h($isOwner ? 'OWNER' : 'USER') . "</b>\n\n";
    if ($isOwner) {
        $txt .= $allowBroadcast
            ? "OWNER CONTROLS: 👥 USERS, 📢 BROADCAST.\n"
            : "OWNER CONTROLS: 👥 USERS (broadcast sirf main owner ke liye).\n";
    }
    $txt .= "✏️ CUSTOM KEY AUR USERNAME CHANGE KE BUTTONS BHI HAIN.\n\n"
        . "👇 NICHE BUTTON USE KARO.";
    return $txt;
}

function kvl_bot_prices_text(): string
{
    $lines = ["💵 <b>PRICE LIST</b>", "━━━━━━━━━━━━━━━━━━━━"];
    foreach (kvl_bot_plans() as $p) $lines[] = "• <b>".kvl_bot_h($p['label'] ?? '')."</b> — ".kvl_bot_fmt_money((int)($p['per'] ?? 0))." / DEVICE";
    if (count($lines)==2) $lines[] = "NO PLANS FOUND";
    $lines[] = "━━━━━━━━━━━━━━━━━━━━";
    $lines[] = "👑 @KAMLESHMODZZ";
    return implode("\n", $lines);
}
function kvl_bot_recent_keys_text(int $ownerId): string
{
    $st = kvl_db()->prepare('SELECT code, plan_label, status, expires_at FROM kvl_keys WHERE owner_id = ? ORDER BY id DESC LIMIT 10');
    $st->execute([$ownerId]); $rows = $st->fetchAll();
    if (!$rows) return "📋 <b>MY KEYS</b>\n━━━━━━━━━━━━━━━━━━━━\nNO KEYS FOUND";
    $lines = ["📋 <b>MY KEYS</b>", "━━━━━━━━━━━━━━━━━━━━"];
    foreach ($rows as $r) {
        $lines[] = "<code>".kvl_bot_h($r['code'] ?? '')."</code>\n".kvl_bot_h($r['plan_label'] ?? '')." | ".kvl_bot_h(strtoupper((string)($r['status'] ?? '')));
        $lines[] = "";
    }
    $lines[] = "━━━━━━━━━━━━━━━━━━━━";
    $lines[] = "👆 TAP KEY TO COPY";
    return implode("\n", $lines);
}
function kvl_bot_add_user_by_chat(string $chatId, int $saldo, array $actor, string $role='reseller'): array
{
    if (! preg_match('/^\d{5,20}$/', $chatId)) return ['ok'=>false,'error'=>'INVALID CHAT ID'];
    if ($saldo < 0 || $saldo > 2000000000) return ['ok'=>false,'error'=>'BALANCE OUT OF RANGE'];
    $isOwnerRole = ($role === 'owner');
    $level = $isOwnerRole ? 1 : 3;
    $roleName = $isOwnerRole ? 'owner' : 'reseller';
    $pdo = kvl_db();
    $st = $pdo->prepare('SELECT id_users FROM telegram_links WHERE telegram_id=? LIMIT 1');
    $st->execute([$chatId]);
    $linkedId = (int)$st->fetchColumn();
    $now = gmdate('Y-m-d H:i:s');
    if ($linkedId > 0) {
        $u = $pdo->prepare('SELECT username, level FROM users WHERE id_users=? LIMIT 1'); $u->execute([$linkedId]);
        $row = $u->fetch(PDO::FETCH_ASSOC);
        if ($row && (string)($row['username'] ?? '') !== '') {
            $curLevel = (int)($row['level'] ?? 3);
            $newLevel = $isOwnerRole ? 1 : min($curLevel, 3);
            $pdo->prepare('UPDATE users SET saldo=GREATEST(0,COALESCE(saldo,0)+?), status=1, level=? WHERE id_users=?')->execute([$saldo,$newLevel,$linkedId]);
            try { $pdo->prepare('UPDATE kvl_users SET role=?, saldo=GREATEST(0,COALESCE(saldo,0)+?) WHERE id=?')->execute([$newLevel===1?'owner':'reseller',$saldo,$linkedId]); } catch (Throwable $e) {}
            return ['ok'=>true,'username'=>$row['username'],'id'=>$linkedId,'existing'=>true,'role'=>$newLevel===1?'owner':'reseller'];
        }
    }
    $base = 'tg'.substr($chatId, -12);
    if (strlen($base) < 4) $base = 'TGUSER';
    $username = $base;
    for ($i=0; $i<10; $i++) {
        $chk=$pdo->prepare('SELECT id_users FROM users WHERE username=? LIMIT 1'); $chk->execute([$username]);
        if (!$chk->fetch()) break;
        $username = substr($base,0,18).random_int(10,99);
    }
    $hash = md5('XquxmymXDtWRA66D'.bin2hex(random_bytes(12)));
    try {
        $pdo->prepare("INSERT INTO users (username,fullname,email,level,password,saldo,status,expiration_date,created_at,updated_at) VALUES (?,?,?,?,?,?,1,'2099-12-31 23:59:59',?,?)")
            ->execute([$username,$username,'',$level,$hash,$saldo,$now,$now]);
    } catch (Throwable $e) {
        try {
            $pdo->prepare("INSERT INTO users (username,fullname,email,level,password,saldo,status,expiration_date) VALUES (?,?,?,?,?,?,1,'2099-12-31 23:59:59')")
                ->execute([$username,$username,'',$level,$hash,$saldo]);
        } catch (Throwable $e2) { return ['ok'=>false,'error'=>'USER INSERT FAILED']; }
    }
    $q = $pdo->prepare('SELECT id_users FROM users WHERE username=? LIMIT 1'); $q->execute([$username]);
    $uid = (int)$q->fetchColumn();
    $ph = password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT);
    try { $pdo->prepare("INSERT INTO kvl_users (id,username,fullname,email,password_hash,role,status,saldo,created_at,created_by) VALUES (?,?,?,?,?,?,1,?,?,?)")
        ->execute([$uid,$username,$username,'',$ph,$roleName,$saldo,$now,(int)($actor['id']??0)]); }
    catch (Throwable $e) {
        try { $pdo->prepare("INSERT INTO kvl_users (username,fullname,email,password_hash,role,status,saldo,created_at,created_by) VALUES (?,?,?,?,?,1,?,?,?)")
            ->execute([$username,$username,'',$ph,$roleName,$saldo,$now,(int)($actor['id']??0)]); } catch (Throwable $e2) {}
    }
    try { $pdo->prepare('INSERT INTO telegram_links (telegram_id,id_users,username,linked_at) VALUES (?,?,?,?)')
        ->execute([$chatId,$uid,$username,$now]); }
    catch (Throwable $e) {
        try { $pdo->prepare('UPDATE telegram_links SET id_users=?, username=?, linked_at=? WHERE telegram_id=?')
            ->execute([$uid,$username,$now,$chatId]); } catch (Throwable $e2) {}
    }
    return ['ok'=>true,'username'=>$username,'id'=>$uid,'role'=>$roleName];
}

function kvl_bot_finish_add_user(string $token, string $chatId, array $state, array $actor, string $role): void
{
    $newChatId = (string)($state['newChatId'] ?? '');
    $saldo = (int)($state['saldo'] ?? 0);
    kvl_bot_state_set($chatId,null);
    $res = kvl_bot_add_user_by_chat($newChatId, $saldo, $actor, $role);
    if (! empty($res['ok'])) {
        $roleLabel = ($res['role'] ?? $role) === 'owner' ? '👑 OWNER' : '🧑‍💼 RESELLER';
        kvl_bot_send($token,$chatId,"✅ <b>USER ADDED</b>\n━━━━━━━━━━━━━━━━━━━━\n🆔 Chat ID: <code>".kvl_bot_h($newChatId)."</code>\n👤 Username: <code>".kvl_bot_h($res['username'])."</code>\n🏅 Role: <b>".$roleLabel."</b>\n💵 Balance: ".kvl_bot_fmt_money($saldo)."\n━━━━━━━━━━━━━━━━━━━━");
    } else {
        kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
    }
}

function kvl_bot_users_text(): string
{
    $rows = kvl_db()->query("SELECT username, role, saldo, status FROM kvl_users ORDER BY id DESC LIMIT 20")->fetchAll();
    $lines = ["👥 <b>USERS</b>", "━━━━━━━━━━━━━━━━━━━━"];
    foreach ($rows as $r) {
        $bal = ($r['role'] === 'owner') ? 'UNLIMITED' : kvl_bot_fmt_money($r['saldo']);
        $st = ((int)$r['status'] === 1) ? 'ACTIVE' : 'BANNED';
        $lines[] = "<b>".kvl_bot_h($r['username'])."</b>\n".kvl_bot_h(strtoupper((string)$r['role']))." | ".$bal." | ".$st;
    }
    $lines[] = "━━━━━━━━━━━━━━━━━━━━";
    return implode("\n", $lines);
}
function kvl_bot_add_ref(string $text, array $actor): string
{
    $parts = preg_split('/\s+/', trim($text));
    // formats:
    // /addref CODE ROLE DAYS BALANCE
    // /addref CODE DAYS BALANCE  (role defaults reseller)
    // /addref CODE ROLE SALDO DAYS (legacy)
    $code = strtoupper(trim($parts[1] ?? ''));
    $p2 = strtolower(trim($parts[2] ?? ''));
    $p3 = $parts[3] ?? null;
    $p4 = $parts[4] ?? null;
    $role = 'reseller'; $days = 30; $saldo = 0;

    if ($code==='' || !preg_match('/^[A-Z0-9_-]{3,30}$/',$code)) {
        return "❌ FORMAT GALAT\n\nFORMAT: <code>CODE ROLE DAYS BALANCE</code>\nEXAMPLE: <code>VIP10 reseller 60 99999</code>";
    }

    if (in_array($p2, ['reseller','admin','owner'], true)) {
        $role = $p2;
        // detect if p3 is days and p4 is balance (new) or saldo then days (legacy)
        $n3 = is_numeric($p3) ? (int)$p3 : 0;
        $n4 = is_numeric($p4) ? (int)$p4 : 30;
        // Heuristic: if 4th arg is big (>=1000) or 3rd arg <= 366 and 4th >= 0, treat as DAYS BALANCE
        // But also support legacy CODE ROLE SALDO DAYS
        if ($p4 !== null && is_numeric($p3) && is_numeric($p4)) {
            // if third looks like days (<= 999) and fourth looks like balance (>=100 or 0) prefer DAYS BALANCE
            if ($n3 <= 999 && ($n4 >= 100 || $n4 == 0 || $n3 <= 366)) {
                $days = max(1, $n3);
                $saldo = max(0, $n4);
            } else {
                // legacy: saldo days
                $saldo = max(0, $n3);
                $days = max(1, $n4);
            }
        } else {
            $days = is_numeric($p3) ? max(1,(int)$p3) : 30;
            $saldo = 0;
        }
    } elseif (is_numeric($p2)) {
        // CODE DAYS BALANCE
        $days = max(1, (int)$p2);
        $saldo = is_numeric($p3) ? max(0,(int)$p3) : 0;
        $role = 'reseller';
    } else {
        return "❌ FORMAT GALAT\n\nFORMAT: <code>CODE ROLE DAYS BALANCE</code>\nEXAMPLE: <code>VIP10 reseller 60 99999</code>";
    }

    // permission rules
    $actorRole = strtolower((string)($actor['role'] ?? 'reseller'));
    $actorUser = strtolower((string)($actor['username'] ?? ''));
    $isMainOwner = ($actorUser === 'kamlesh');
    if ($actorRole === 'reseller') return "❌ RESELLER REFERRAL NAHI BANA SAKTA";
    if ($actorRole === 'admin' && $role !== 'reseller') return "❌ ADMIN SIRF RESELLER REFERRAL BANA SAKTA HAI";
    if ($actorRole === 'owner' && !$isMainOwner) {
        // owner-role created via referral: allow same as owner for referral creation
    }

    $pdo=kvl_db(); $st=$pdo->prepare('SELECT id FROM kvl_refs WHERE code=? LIMIT 1'); $st->execute([$code]);
    if ($st->fetch()) return "❌ REFERRAL CODE ALREADY EXISTS";
    $id=(int)(microtime(true)*1000)+random_int(1,999);
    $pdo->prepare('INSERT INTO kvl_refs (id, code, role, saldo, days, used, max_uses, created_label, created_by, created_at) VALUES (?,?,?,?,?,0,1,?,?,?)')
        ->execute([$id,$code,$role,$saldo,max(1,$days),'Just now',(int)$actor['id'], gmdate('c')]);
    try {
        $lvl = $role === 'owner' ? 1 : ($role === 'admin' ? 2 : 3);
        $hash = md5('XquxmymXDtWRA66D' . $code);
        $exp = gmdate('Y-m-d H:i:s', time() + max(1,$days) * 86400);
        $pdo->prepare('INSERT INTO referral_code (code,"Referral",set_saldo,level,unlimited,used_count,created_by,acc_expiration) VALUES (?,?,?,?,0,0,?,?)')
            ->execute([$hash,$code,$saldo,$lvl,(string)($actor['username'] ?? 'KAMLESH'),$exp]);
    } catch (Throwable $e) {}
    return "✅ <b>REFERRAL ADDED</b>\n━━━━━━━━━━━━━━━━━━━━\nCODE: <code>".kvl_bot_h($code)."</code>\nROLE: ".kvl_bot_h(strtoupper($role))."\nDAYS: ".max(1,$days)."\nBALANCE: ".kvl_bot_fmt_money($saldo)."\n━━━━━━━━━━━━━━━━━━━━";
}
function kvl_bot_del_ref(string $text): string
{
    $parts=preg_split('/\s+/', trim($text)); $code=strtoupper(trim($parts[1] ?? ''));
    if ($code==='') return "❌ FORMAT: <code>VIP10</code>";
    $pdo=kvl_db(); $st=$pdo->prepare('DELETE FROM kvl_refs WHERE code=?'); $st->execute([$code]);
    try { $pdo->prepare('DELETE FROM referral_code WHERE code=?')->execute([md5('XquxmymXDtWRA66D'.$code)]); } catch (Throwable $e) {}
    return $st->rowCount() ? "✅ REFERRAL DELETED: <code>".kvl_bot_h($code)."</code>" : "❌ REFERRAL NOT FOUND";
}
function kvl_bot_add_user(string $text, array $owner): string
{
    $parts=preg_split('/\s+/', trim($text));
    $username=strtolower(trim($parts[1] ?? '')); $pass=(string)($parts[2] ?? ''); $role=strtolower(trim($parts[3] ?? 'reseller')); $saldo=(int)($parts[4] ?? 0);
    if ($username==='' || $pass==='') return "❌ FORMAT: <code>username password reseller 0</code>";
    if (!preg_match('/^[a-z0-9_]{4,25}$/',$username)) return "❌ USERNAME INVALID (4-25, a-z 0-9 _)";
    if (strlen($pass) < 6) return "❌ PASSWORD MIN 6 CHARS";
    if (!in_array($role,['reseller','admin','owner'],true)) $role='reseller';
    $pdo=kvl_db(); $st=$pdo->prepare('SELECT id FROM kvl_users WHERE username=? LIMIT 1'); $st->execute([$username]);
    if ($st->fetch()) return "❌ USERNAME ALREADY EXISTS";
    $pdo->prepare('INSERT INTO kvl_users (username, fullname, email, password_hash, role, status, saldo, created_at, created_by) VALUES (?,?,?,?,?,1,?,?,?)')
        ->execute([$username,$username,'',password_hash($pass,PASSWORD_DEFAULT),$role,$saldo,gmdate('c'),(int)$owner['id']]);
    try {
        $lvl = $role === 'owner' ? 1 : ($role === 'admin' ? 2 : 3);
        $ph = password_hash(md5('XquxmymXDtWRA66D' . $pass), PASSWORD_DEFAULT, ['cost' => 8]);
        $exp = gmdate('Y-m-d H:i:s', time() + 30 * 86400);
        $pdo->prepare('INSERT INTO users (username,fullname,email,level,password,saldo,status,expiration_date) VALUES (?,?,?,?,?,?,1,?)')
            ->execute([$username,$username,'',$lvl,$ph,$saldo,$exp]);
    } catch (Throwable $e) {}
    return "✅ <b>USER ADDED</b>\n━━━━━━━━━━━━━━━━━━━━\nUSERNAME: <code>".kvl_bot_h($username)."</code>\nROLE: ".kvl_bot_h(strtoupper($role))."\nBALANCE: ".kvl_bot_fmt_money($saldo)."\n━━━━━━━━━━━━━━━━━━━━";
}
function kvl_bot_del_user(string $text): string
{
    $parts=preg_split('/\s+/', trim($text)); $username=strtolower(trim($parts[1] ?? ''));
    if ($username==='') return "❌ FORMAT: <code>username</code>";
    if ($username==='kamlesh') return "❌ MAIN OWNER CANNOT BE DELETED";
    $pdo=kvl_db(); $st=$pdo->prepare("DELETE FROM kvl_users WHERE username=? AND role <> 'owner'"); $st->execute([$username]);
    try { $pdo->prepare("DELETE FROM users WHERE username=? AND level <> 1")->execute([$username]); } catch (Throwable $e) {}
    return $st->rowCount() ? "✅ USER DELETED: <code>".kvl_bot_h($username)."</code>" : "❌ USER NOT FOUND";
}

function kvl_bot_state_get(string $chatId): array { $all=kvl_bot_get_json_setting('bot_states',[]); $v=$all[$chatId] ?? []; return is_array($v)?$v:[]; }
function kvl_bot_state_set(string $chatId, ?array $state): void { $all=kvl_bot_get_json_setting('bot_states',[]); if($state===null||$state===[]) unset($all[$chatId]); else $all[$chatId]=$state; kvl_bot_save_json_setting('bot_states',$all); }
function kvl_bot_remember_chat(string $chatId, string $name): void {
    $all=kvl_bot_get_json_setting('bot_chats',[]);
    $all[$chatId] = ['id'=>$chatId,'name'=>$name,'seen'=>gmdate('c')];
    if (count($all) > 500) $all = array_slice($all, -500, 500, true);
    kvl_bot_save_json_setting('bot_chats',$all);
}

function kvl_bot_duration_buttons(string $prefix): array {
    return ['inline_keyboard'=>[
        [['text'=>'1 HOUR','callback_data'=>$prefix.':1'],['text'=>'6 HOUR','callback_data'=>$prefix.':6'],['text'=>'12 HOUR','callback_data'=>$prefix.':12']],
        [['text'=>'1 DAY','callback_data'=>$prefix.':24'],['text'=>'3 DAY','callback_data'=>$prefix.':72'],['text'=>'7 DAY','callback_data'=>$prefix.':168']],
        [['text'=>'30 DAY','callback_data'=>$prefix.':720'],['text'=>'60 DAY','callback_data'=>$prefix.':1440']],
        [['text'=>'❌ CANCEL','callback_data'=>'cancel']],
    ]];
}
function kvl_bot_device_buttons(string $prefix): array {
    return ['inline_keyboard'=>[
        [['text'=>'1 DEVICE','callback_data'=>$prefix.':1'],['text'=>'2 DEVICE','callback_data'=>$prefix.':2'],['text'=>'3 DEVICE','callback_data'=>$prefix.':3']],
        [['text'=>'5 DEVICE','callback_data'=>$prefix.':5'],['text'=>'10 DEVICE','callback_data'=>$prefix.':10']],
        [['text'=>'❌ CANCEL','callback_data'=>'cancel']],
    ]];
}

function kvl_bot_account_text(array $owner): string
{
    $pdo = kvl_db();
    $st = $pdo->prepare('SELECT COUNT(*) FROM kvl_keys WHERE owner_id = ?');
    $st->execute([(int)$owner['id']]);
    $keys = (int)$st->fetchColumn();
    $role = strtoupper((string)$owner['role']);
    $bal = ($owner['role'] === 'owner') ? 'Unlimited' : kvl_bot_fmt_money($owner['saldo']);
    return "💰 <b>ACCOUNT</b>\n━━━━━━━━━━━━━━━━━━━━\n"
        ."👤 ".kvl_bot_h($owner['username'])." (".kvl_bot_h($role).")\n"
        ."💵 Balance: ".kvl_bot_h($bal)."\n"
        ."📅 Expires: Lifetime\n"
        ."🔑 Keys: ".$keys."\n"
        ."━━━━━━━━━━━━━━━━━━━━\n"
        ."👑 @KAMLESHMODZZ";
}

function kvl_bot_key_success_text(array $res, array $owner, string $game='BGMI'): string
{
    $bal = ($owner['role'] === 'owner') ? 'Unlimited' : kvl_bot_fmt_money($owner['saldo']);
    $dur = $res['plan'] ?? (($res['hours'] ?? 0) . 'H');
    return "━━━━━━━━━━━━━━━━━━━━\n"
        ."✅ <b>KEY GENERATED SUCCESSFULLY</b>\n"
        ."━━━━━━━━━━━━━━━━━━━━\n"
        ."🎮 Game: ".kvl_bot_h($game)."\n"
        ."⏱ Duration: ".kvl_bot_h($dur)."\n"
        ."📱 Limit: ".(int)($res['devices'] ?? 1)." Device\n\n"
        ."🔑 License Key:\n"
        ."<code>".kvl_bot_h($res['code'])."</code>\n"
        ."👆 Tap key to copy\n"
        ."━━━━━━━━━━━━━━━━━━━━\n"
        ."💸 Cost: ".kvl_bot_fmt_money($res['cost'] ?? 0)."\n"
        ."💰 Remaining Balance: ".kvl_bot_h($bal)."\n"
        ."━━━━━━━━━━━━━━━━━━━━\n"
        ."📲 Timer starts on the first device connect.";
}

function kvl_bot_handle_owner_command(string $token, string $chatId, string $text, array $owner, string $fromName='', bool $isMainOwner=true): bool
{
    $lower = mb_strtolower(trim($text));
    $ownerId = (int)$owner['id'];
    $state = kvl_bot_state_get($chatId);

    if (!empty($state['mode'])) {
        $mode = $state['mode'];
        if ($lower === 'cancel' || $lower === '/cancel') { kvl_bot_state_set($chatId,null); kvl_bot_send($token,$chatId,"✅ CANCELLED"); return true; }

        if ($mode === 'gen_name') {
            $name = trim($text);
            $name = preg_replace('/[^a-zA-Z0-9 _-]/', '', $name);
            $name = trim($name);
            if ($name === '' || strlen($name) < 2) { kvl_bot_send($token,$chatId,"❌ NAME SAHI BHEJO (MIN 2 CHAR)\n\nEXAMPLE: <code>rahul</code>"); return true; }
            $state['name'] = substr($name, 0, 20);
            $state['mode'] = 'gen_duration';
            kvl_bot_state_set($chatId,$state);
            kvl_bot_send($token,$chatId,"✅ NAME: <b>".kvl_bot_h($state['name'])."</b>\n\n⏱ AB DURATION SELECT KARO:", ['reply_markup'=>kvl_bot_duration_buttons('gdur')]);
            return true;
        }
        if ($mode === 'gen_duration') {
            $hours = kvl_bot_parse_hours($text);
            if ($hours===null && is_numeric(trim($text))) $hours = max(1,(int)trim($text));
            if ($hours===null) { kvl_bot_send($token,$chatId,"❌ DURATION SAMJH NAHI AAYA\n\nNICHE BUTTON SE SELECT KARO", ['reply_markup'=>kvl_bot_duration_buttons('gdur')]); return true; }
            $state['hours'] = $hours; $state['mode']='gen_devices';
            kvl_bot_state_set($chatId,$state);
            $plan = kvl_bot_find_plan_by_hours($hours);
            $label = $plan ? $plan['label'] : ($hours.'H');
            kvl_bot_send($token,$chatId,"⏱ DURATION: <b>".kvl_bot_h($label)."</b>\n\n📱 AB DEVICE SELECT KARO:", ['reply_markup'=>kvl_bot_device_buttons('gdev')]);
            return true;
        }
        if ($mode === 'gen_devices') {
            $devices = kvl_bot_parse_devices($text);
            if (preg_match('/\b(\d{1,3})\b/', $text, $m)) $devices = max(1,(int)$m[1]);
            $hours = (int)($state['hours'] ?? 24);
            $name = (string)($state['name'] ?? 'USER');
            $res = kvl_bot_make_key($owner, $hours, $devices, 'BGMI');
            kvl_bot_state_set($chatId,null);
            if (!empty($res['ok'])) {
                // refresh owner balance
                $fresh = kvl_bot_refresh_user($owner);
                kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,$fresh,'BGMI'));
            } else {
                kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
            }
            return true;
        }

        if ($mode === 'adduser') {
            $newChatId = trim($text);
            if (! preg_match('/^\d{5,20}$/', $newChatId)) { kvl_bot_send($token,$chatId,"❌ CHAT ID GALAT\n\nSIRF NUMBERS BHEJO (5-20 digits)\nEXAMPLE: <code>8607810430</code>"); return true; }
            $state['newChatId'] = $newChatId; $state['mode']='adduser_balance'; kvl_bot_state_set($chatId,$state);
            kvl_bot_send($token,$chatId,"✅ CHAT ID: <code>".kvl_bot_h($newChatId)."</code>\n\n💵 AB BALANCE BHEJO (number)\nEXAMPLE: <code>500</code>");
            return true;
        }
        if ($mode === 'adduser_balance') {
            $balRaw = trim($text);
            if (! preg_match('/^\d{1,12}$/', $balRaw)) { kvl_bot_send($token,$chatId,"❌ BALANCE NUMBER ME BHEJO\nEXAMPLE: <code>500</code>"); return true; }
            $state['saldo'] = (int)$balRaw;
            $state['mode'] = 'adduser_role';
            kvl_bot_state_set($chatId,$state);
            kvl_bot_send($token,$chatId,"🏅 <b>ROLE SELECT KARO</b>\n━━━━━━━━━━━━━━━━━━━━\nChat ID: <code>".kvl_bot_h((string)$state['newChatId'])."</code>\nBalance: ".kvl_bot_fmt_money((int)$state['saldo']), ['reply_markup'=>['inline_keyboard'=>[
                [['text'=>'👑 OWNER','callback_data'=>'adduser_role:owner'],['text'=>'🧑‍💼 RESELLER','callback_data'=>'adduser_role:reseller']],
                [['text'=>'❌ CANCEL','callback_data'=>'cancel']]
            ]]]);
            return true;
        }
        if ($mode === 'deluser') { $u=trim($text); if(strpos($u,'/')!==0)$u='/deluser '.$u; $res=kvl_bot_del_user($u); kvl_bot_state_set($chatId,null); kvl_bot_send($token,$chatId,$res); return true; }
        if ($mode === 'broadcast') {
            if (! $isMainOwner) { kvl_bot_state_set($chatId,null); kvl_bot_send($token,$chatId,"❌ BROADCAST SIRF MAIN OWNER KAR SAKTA HAI."); return true; }
            $msg=trim($text); $chats=kvl_bot_get_json_setting('bot_chats',[]); $sent=0;
            foreach($chats as $cid=>$info){ if((string)$cid===(string)$chatId) continue; kvl_bot_send($token,$cid,kvl_bot_h($msg)); $sent++; }
            try { 
                $pdo=kvl_db(); $ann=json_encode(['text'=>$msg,'style'=>'Info','active'=>true], JSON_UNESCAPED_UNICODE); 
                $sql = (function_exists('kvl_driver') && kvl_driver()==='mysql')
                    ? "INSERT INTO kvl_settings (skey,svalue) VALUES ('announcement',?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)"
                    : "INSERT INTO kvl_settings (skey,svalue) VALUES ('announcement',?) ON CONFLICT(skey) DO UPDATE SET svalue=excluded.svalue";
                $stmt=$pdo->prepare($sql); 
                try{$stmt->execute([$ann]);}catch(Throwable $e){ $pdo->prepare('DELETE FROM kvl_settings WHERE skey=?')->execute(['announcement']); $pdo->prepare('INSERT INTO kvl_settings (skey,svalue) VALUES (?,?)')->execute(['announcement',$ann]); } 
            } catch(Throwable $e){}
            kvl_bot_state_set($chatId,null); kvl_bot_send($token,$chatId,"✅ <b>BROADCAST SENT</b>\n━━━━━━━━━━━━━━━━━━━━\nUSERS: ".$sent."\nPANEL ANNOUNCEMENT: UPDATED\n━━━━━━━━━━━━━━━━━━━━"); return true;
        }
        if ($mode === 'customkey') {
            $parts=preg_split('/\s+/', trim($text));
            $code=strtoupper(trim($parts[0] ?? '')); $rest=implode(' ', array_slice($parts,1));
            $hours=kvl_bot_parse_hours($rest); if($hours===null && isset($parts[1]) && is_numeric($parts[1])) $hours=max(1,(int)$parts[1]);
            $devices=kvl_bot_parse_devices($rest); if(isset($parts[2]) && is_numeric($parts[2])) $devices=max(1,(int)$parts[2]);
            if($code===''||$hours===null){ kvl_bot_send($token,$chatId,"❌ FORMAT: <code>MYKEY123 1day 1</code>"); return true; }
            $res=kvl_bot_make_key($owner,$hours,$devices,'BGMI',$code); kvl_bot_state_set($chatId,null);
            if(!empty($res['ok'])) { $fresh=kvl_bot_refresh_user($owner); kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,$fresh,'BGMI')); }
            else kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
            return true;
        }
        if ($mode === 'setuser') {
            $parts=preg_split('/\s+/', trim($text)); $old=strtolower(trim($parts[0]??'')); $new=strtolower(trim($parts[1]??''));
            if($old===''||$new===''){ kvl_bot_send($token,$chatId,"❌ FORMAT: <code>oldusername newusername</code>"); return true; }
            if(!preg_match('/^[a-z0-9_]{4,25}$/',$new)){ kvl_bot_send($token,$chatId,"❌ NEW USERNAME INVALID"); return true; }
            $pdo=kvl_db(); $st=$pdo->prepare('SELECT id FROM kvl_users WHERE username=? LIMIT 1'); $st->execute([$new]); if($st->fetch()){ kvl_bot_send($token,$chatId,"❌ USERNAME ALREADY EXISTS"); return true; }
            $st=$pdo->prepare('UPDATE kvl_users SET username=? WHERE username=?'); $st->execute([$new,$old]);
            try { $pdo->prepare('UPDATE users SET username=? WHERE username=?')->execute([$new,$old]); } catch (Throwable $e) {}
            kvl_bot_state_set($chatId,null);
            kvl_bot_send($token,$chatId, $st->rowCount() ? "✅ USERNAME UPDATED\n━━━━━━━━━━━━━━━━━━━━\n".$old." → ".$new : "❌ USER NOT FOUND");
            return true;
        }
    }

    if ($lower === '/start' || $lower === 'help' || $lower === 'menu') {
        kvl_bot_send_pin($token, $chatId, kvl_bot_help_text(true, $fromName ?: (string)($owner['fullname'] ?: 'Owner'), $chatId, $isMainOwner), ['reply_markup'=>kvl_bot_keyboard(true,$isMainOwner)]);
        return true;
    }

    // natural key request: "1 din ka key de 10 logo ke liye" / "1 3" / "24h 2"
    $hours = kvl_bot_parse_hours($text);
    $looksLikeKey = (bool)preg_match('/\b(key|generate|nikal|bana|banado|chahiye|logo|logon|device|din|day|hour|week|month)\b/u', $lower);
    $shortPair = false;
    $pairDays = 0; $pairDevices = 1;
    if (preg_match('/^\s*(\d{1,3})\s+(\d{1,3})\s*$/', $text, $pm)) {
        // interpret as: <days> <devices> (common: "1 3")
        $pairDays = max(1,(int)$pm[1]); $pairDevices = max(1,(int)$pm[2]); $shortPair = true;
        $hours = $pairDays * 24;
    }
    if ($hours !== null && ($looksLikeKey || $shortPair || preg_match('/\b(\d+)\b/', $text))) {
        $devices = $shortPair ? $pairDevices : kvl_bot_parse_devices($text);
        if ($devices < 1) $devices = 1;
        $name = 'USER';
        $res = kvl_bot_make_key($owner, $hours, $devices, 'BGMI');
        if (!empty($res['ok'])) {
            $fresh = kvl_bot_refresh_user($owner);
            kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,$fresh,'BGMI'));
        } else {
            kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
        }
        return true;
    }

    if (preg_match('/\b(key|generate|nikal|bana|banado|chahiye)\b/u', $lower)) {
        kvl_bot_state_set($chatId,['mode'=>'gen_name']);
        kvl_bot_send($token,$chatId,"🔑 <b>KEY GENERATE</b>\n━━━━━━━━━━━━━━━━━━━━\n👤 PEHLE CUSTOMER / USER NAME BHEJO\n\nEXAMPLE: <code>rahul</code>", ['reply_markup'=>['inline_keyboard'=>[[['text'=>'❌ CANCEL','callback_data'=>'cancel']]]]]);
        return true;
    }

    return false;
}

function kvl_bot_linked_user(string $chatId): ?array
{
    $pdo = kvl_db();
    try {
        $st = $pdo->prepare('SELECT id_users, username FROM telegram_links WHERE telegram_id=? LIMIT 1');
        $st->execute([$chatId]);
        $link = $st->fetch(PDO::FETCH_ASSOC);
        if (!$link) return null;
        $uid = (int)($link['id_users'] ?? 0);
        $lname = (string)($link['username'] ?? '');
        if ($lname !== '') {
            $st2 = $pdo->prepare('SELECT * FROM kvl_users WHERE LOWER(username)=LOWER(?) LIMIT 1');
            $st2->execute([$lname]);
            $u = $st2->fetch(PDO::FETCH_ASSOC);
            if ($u && (int)($u['status'] ?? 1) === 1) return $u;
        }
        if ($uid > 0) {
            $st3 = $pdo->prepare('SELECT * FROM kvl_users WHERE id=? LIMIT 1');
            $st3->execute([$uid]);
            $u = $st3->fetch(PDO::FETCH_ASSOC);
            if ($u && (int)($u['status'] ?? 1) === 1) return $u;
            $st4 = $pdo->prepare('SELECT id_users AS id, username, fullname, level, saldo, status FROM users WHERE id_users=? LIMIT 1');
            $st4->execute([$uid]);
            $v = $st4->fetch(PDO::FETCH_ASSOC);
            if ($v && (int)($v['status'] ?? 1) === 1) {
                return ['id'=>(int)$v['id'],'username'=>$v['username'],'fullname'=>$v['fullname'],
                    'role'=>((int)$v['level']===1?'owner':((int)$v['level']===2?'admin':'reseller')),
                    'saldo'=>(int)$v['saldo'],'status'=>(int)$v['status']];
            }
        }
    } catch (Throwable $e) {}
    return null;
}

function kvl_bot_refresh_user(array $user): array
{
    try {
        $st = kvl_db()->prepare('SELECT * FROM kvl_users WHERE id=? LIMIT 1');
        $st->execute([(int)($user['id'] ?? 0)]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
    } catch (Throwable $e) {}
    return $user;
}

function kvl_bot_handle_linked_user_command(string $token, string $chatId, string $text, array $user, string $fromName=''): bool
{
    $lower = mb_strtolower(trim($text));
    $state = kvl_bot_state_get($chatId);

    if (!empty($state['mode'])) {
        $state = kvl_bot_handle_linked_state($token, $chatId, $text, $user, $state);
        if ($state === null) return true;
    }

    if ($lower === '/start' || $lower === 'help' || $lower === 'menu') {
        kvl_bot_send_pin($token, $chatId, kvl_bot_help_text(false, $fromName ?: (string)($user['username'] ?: 'User'), $chatId), ['reply_markup'=>kvl_bot_keyboard(false)]);
        return true;
    }
    if ($lower === 'balance' || $lower === '/balance') { kvl_bot_send($token,$chatId,kvl_bot_account_text($user)); return true; }
    if ($lower === 'prices' || $lower === '/prices') { kvl_bot_send($token,$chatId,kvl_bot_prices_text()); return true; }
    if ($lower === 'mykeys' || $lower === '/mykeys') { kvl_bot_send($token,$chatId,kvl_bot_recent_keys_text((int)$user['id'])); return true; }

    $hours = kvl_bot_parse_hours($text);
    $looksLikeKey = (bool)preg_match('/\b(key|generate|nikal|bana|banado|chahiye|logo|logon|device|din|day|hour|week|month)\b/u', $lower);
    $shortPair = false; $pairDevices = 1;
    if (preg_match('/^\s*(\d{1,3})\s+(\d{1,3})\s*$/', $text, $pm)) {
        $hours = max(1,(int)$pm[1]) * 24; $pairDevices = max(1,(int)$pm[2]); $shortPair = true;
    }
    if ($hours !== null && ($looksLikeKey || $shortPair || preg_match('/\b(\d+)\b/', $text))) {
        $devices = $shortPair ? $pairDevices : kvl_bot_parse_devices($text);
        if ($devices < 1) $devices = 1;
        $res = kvl_bot_make_key($user, $hours, $devices, 'BGMI');
        if (!empty($res['ok'])) {
            kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,kvl_bot_refresh_user($user),'BGMI'));
        } else {
            kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
        }
        return true;
    }
    if (preg_match('/\b(key|generate|nikal|bana|banado|chahiye)\b/u', $lower)) {
        kvl_bot_state_set($chatId,['mode'=>'gen_name']);
        kvl_bot_send($token,$chatId,"🔑 <b>KEY GENERATE</b>\n━━━━━━━━━━━━━━━━━━━━\n👤 PEHLE CUSTOMER / USER NAME BHEJO\n\nEXAMPLE: <code>rahul</code>", ['reply_markup'=>['inline_keyboard'=>[[['text'=>'❌ CANCEL','callback_data'=>'cancel']]]]]);
        return true;
    }
    return false;
}

function kvl_bot_handle_linked_state(string $token, string $chatId, string $text, array $user, array $state): ?array
{
    $lower = mb_strtolower(trim($text));
    $mode = (string)($state['mode'] ?? '');
    if ($lower === 'cancel' || $lower === '/cancel') { kvl_bot_state_set($chatId,null); kvl_bot_send($token,$chatId,"✅ CANCELLED"); return null; }
    if ($mode === 'gen_name') {
        $name = preg_replace('/[^a-zA-Z0-9 _-]/','',trim($text)); $name = trim($name);
        if ($name === '' || strlen($name) < 2) { kvl_bot_send($token,$chatId,"❌ NAME SAHI BHEJO (MIN 2 CHAR)\n\nEXAMPLE: <code>rahul</code>"); return null; }
        $state['name']=substr($name,0,20); $state['mode']='gen_duration'; kvl_bot_state_set($chatId,$state);
        kvl_bot_send($token,$chatId,"✅ NAME: <b>".kvl_bot_h($state['name'])."</b>\n\n⏱ AB DURATION SELECT KARO:", ['reply_markup'=>kvl_bot_duration_buttons('gdur')]);
        return null;
    }
    if ($mode === 'gen_duration' || $mode === 'gen_devices') {
        // duration/device are handled by inline buttons; text fallback below.
        if ($mode === 'gen_duration') {
            $hours = kvl_bot_parse_hours($text);
            if ($hours === null && is_numeric(trim($text))) $hours = max(1,(int)trim($text));
            if ($hours === null) { kvl_bot_send($token,$chatId,"❌ DURATION SAMJH NAHI AAYA\n\nNICHE BUTTON SE SELECT KARO", ['reply_markup'=>kvl_bot_duration_buttons('gdur')]); return null; }
            $state['hours']=$hours; $state['mode']='gen_devices'; kvl_bot_state_set($chatId,$state);
            $plan=kvl_bot_find_plan_by_hours($hours); $label=$plan?$plan['label']:($hours.'H');
            kvl_bot_send($token,$chatId,"⏱ DURATION: <b>".kvl_bot_h($label)."</b>\n\n📱 AB DEVICE SELECT KARO:", ['reply_markup'=>kvl_bot_device_buttons('gdev')]);
            return null;
        }
        $devices = kvl_bot_parse_devices($text);
        if (preg_match('/\b(\d{1,3})\b/',$text,$m)) $devices = max(1,(int)$m[1]);
        if ($devices < 1) $devices = 1;
        $hours=(int)($state['hours'] ?? 24); $name=(string)($state['name'] ?? 'USER');
        $res=kvl_bot_make_key($user,$hours,$devices,'BGMI'); kvl_bot_state_set($chatId,null);
        if(!empty($res['ok'])) kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,kvl_bot_refresh_user($user),'BGMI'));
        else kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
        return null;
    }
    if ($mode === 'customkey') {
        $parts=preg_split('/\s+/',trim($text));
        $code=strtoupper(trim($parts[0] ?? '')); $rest=implode(' ',array_slice($parts,1));
        $hours=kvl_bot_parse_hours($rest); if($hours===null && isset($parts[1]) && is_numeric($parts[1])) $hours=max(1,(int)$parts[1]);
        $devices=kvl_bot_parse_devices($rest); if(isset($parts[2]) && is_numeric($parts[2])) $devices=max(1,(int)$parts[2]);
        if($code===''||$hours===null){ kvl_bot_send($token,$chatId,"❌ FORMAT: <code>MYKEY123 1day 1</code>"); return null; }
        $res=kvl_bot_make_key($user,$hours,$devices,'BGMI',$code); kvl_bot_state_set($chatId,null);
        if(!empty($res['ok'])) kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,kvl_bot_refresh_user($user),'BGMI'));
        else kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
        return null;
    }
    if ($mode === 'setuser') {
        $new = strtolower(trim($text));
        if (! preg_match('/^[a-z0-9_]{3,25}$/', $new)) { kvl_bot_send($token,$chatId,"❌ USERNAME INVALID (3-25, a-z 0-9 _)"); return null; }
        $pdo = kvl_db();
        $old = (string)($user['username'] ?? '');
        $uid = (int)($user['id'] ?? 0);
        $chk = $pdo->prepare('SELECT id_users FROM users WHERE LOWER(username)=LOWER(?) AND id_users<>? LIMIT 1'); $chk->execute([$new,$uid]);
        if ($chk->fetch()) { kvl_bot_send($token,$chatId,"❌ USERNAME ALREADY TAKEN"); return null; }
        try { $pdo->prepare('UPDATE users SET username=? WHERE id_users=?')->execute([$new,$uid]); } catch (Throwable $e) {}
        try { $pdo->prepare('UPDATE kvl_users SET username=? WHERE id=?')->execute([$new,$uid]); } catch (Throwable $e) {}
        try { $pdo->prepare('UPDATE telegram_links SET username=? WHERE telegram_id=?')->execute([$new,$chatId]); } catch (Throwable $e) {}
        try { $pdo->prepare('UPDATE keys_code SET registrator=? WHERE registrator=?')->execute([$new,$old]); } catch (Throwable $e) {}
        kvl_bot_state_set($chatId,null);
        kvl_bot_send($token,$chatId,"✅ <b>USERNAME UPDATED</b>\n━━━━━━━━━━━━━━━━━━━━\n".kvl_bot_h($old)." → <code>".kvl_bot_h($new)."</code>");
        return null;
    }
    kvl_bot_state_set($chatId,null);
    return $state;
}

function kvl_bot_webhook(): void
{
    $body = kvl_body();
    $botId = trim((string)($_GET['bot_id'] ?? ''));
    $pdo = kvl_db();
    $bot=null;
    if($botId!==''){
        $st=$pdo->prepare("SELECT id,name,username,token,chat_id AS \"chatId\",note,status FROM panel_bots WHERE id=? LIMIT 1");
        $st->execute([$botId]); $bot=$st->fetch(PDO::FETCH_ASSOC) ?: null;
    } else {
        $st=$pdo->query("SELECT id,name,username,token,chat_id AS \"chatId\",note,status FROM panel_bots WHERE status='active' ORDER BY id DESC LIMIT 1");
        $bot=$st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    if (isset($_GET['dbg'])) { kvl_json(['ok'=>true,'dbg'=>['body'=>$body,'botId'=>$botId,'bot'=>$bot,'host'=>($_SERVER['HTTP_HOST'] ?? '')]]); }
    if(!is_array($bot) || ($bot['status'] ?? 'active') !== 'active') { kvl_json(['ok'=>true]); return; }
    $token = trim((string)($bot['token'] ?? '')); $ownerChat = trim((string)($bot['chatId'] ?? $bot['chatid'] ?? ''));
    if($token==='' || $ownerChat==='') { kvl_json(['ok'=>true]); return; }

    // callback
    if (isset($body['callback_query']) && is_array($body['callback_query'])) {
        $cb=$body['callback_query']; $cbId=(string)($cb['id'] ?? ''); $data=(string)($cb['data'] ?? '');
        $from=$cb['from'] ?? []; $msg=$cb['message'] ?? []; $chatId=(string)(($msg['chat'] ?? [])['id'] ?? ($from['id'] ?? ''));
        $fromName=trim(((string)($from['first_name'] ?? '')) . ' ' . ((string)($from['last_name'] ?? '')));
        kvl_bot_answer_cb($token,$cbId);
        $isOwnerChat = ((string)$chatId === (string)$ownerChat);
        $linked = $isOwnerChat ? null : kvl_bot_linked_user((string)$chatId);
        $owner = kvl_bot_owner_user();
        kvl_bot_remember_chat((string)$chatId, $fromName);

        if ($data === 'cancel') { kvl_bot_state_set((string)$chatId,null); kvl_bot_send($token,$chatId,"✅ CANCELLED"); kvl_json(['ok'=>true]); return; }

        // duration/device selections
        if ($isOwnerChat && $owner && preg_match('/^gdur:(\d+)$/', $data, $m)) {
            $state=kvl_bot_state_get((string)$chatId); $state['hours']=(int)$m[1]; $state['mode']='gen_devices'; kvl_bot_state_set((string)$chatId,$state);
            $plan=kvl_bot_find_plan_by_hours((int)$m[1]); $label=$plan?$plan['label']:($m[1].'H');
            kvl_bot_send($token,$chatId,"✅ NAME: <b>".kvl_bot_h($state['name'] ?? 'USER')."</b>\n⏱ DURATION: <b>".kvl_bot_h($label)."</b>\n\n📱 AB DEVICE SELECT KARO:", ['reply_markup'=>kvl_bot_device_buttons('gdev')]);
            kvl_json(['ok'=>true]); return;
        }
        if ($isOwnerChat && $owner && preg_match('/^gdev:(\d+)$/', $data, $m)) {
            $state=kvl_bot_state_get((string)$chatId); $hours=(int)($state['hours'] ?? 24); $devices=max(1,(int)$m[1]); $name=(string)($state['name'] ?? 'USER');
            $res=kvl_bot_make_key($owner,$hours,$devices,'BGMI'); kvl_bot_state_set((string)$chatId,null);
            if(!empty($res['ok'])) { $fresh=kvl_bot_refresh_user($owner); kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,$fresh,'BGMI')); }
            else kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
            kvl_json(['ok'=>true]); return;
        }

        if ($isOwnerChat && $owner) {
            if (preg_match('/^adduser_role:(owner|reseller)$/', $data, $m)) { $st=kvl_bot_state_get((string)$chatId); kvl_bot_finish_add_user($token,$chatId,$st,$owner,$m[1]); kvl_json(['ok'=>true]); return; }
            if ($data==='useradd') { kvl_bot_state_set((string)$chatId,['mode'=>'adduser']); kvl_bot_send($token,$chatId,"👤 <b>ADD USER</b>\n━━━━━━━━━━━━━━━━━━━━\nSIRF CHAT ID BHEJO\nEXAMPLE: <code>8607810430</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='userdel') { kvl_bot_state_set((string)$chatId,['mode'=>'deluser']); kvl_bot_send($token,$chatId,"🗑 <b>DELETE USER</b>\n━━━━━━━━━━━━━━━━━━━━\nUSERNAME BHEJO:\n<code>username</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='broadcast') { kvl_bot_state_set((string)$chatId,['mode'=>'broadcast']); kvl_bot_send($token,$chatId,"📢 <b>BROADCAST</b>\n━━━━━━━━━━━━━━━━━━━━\nMESSAGE BHEJO:"); kvl_json(['ok'=>true]); return; }
            if ($data==='customkey') { kvl_bot_state_set((string)$chatId,['mode'=>'customkey']); kvl_bot_send($token,$chatId,"✏️ <b>CUSTOM KEY</b>\n━━━━━━━━━━━━━━━━━━━━\nFORMAT BHEJO:\n<code>MYKEY123 1day 1</code>\n(code duration devices)"); kvl_json(['ok'=>true]); return; }
            if ($data==='setuser') { kvl_bot_state_set((string)$chatId,['mode'=>'setuser']); kvl_bot_send($token,$chatId,"✏️ <b>USERNAME CHANGE</b>\n━━━━━━━━━━━━━━━━━━━━\nFORMAT BHEJO:\n<code>oldusername newusername</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='key') { kvl_bot_state_set((string)$chatId,['mode'=>'gen_name']); kvl_bot_send($token,$chatId,"🔑 <b>KEY GENERATE</b>\n━━━━━━━━━━━━━━━━━━━━\n👤 PEHLE CUSTOMER / USER NAME BHEJO\n\nEXAMPLE: <code>rahul</code>", ['reply_markup'=>['inline_keyboard'=>[[['text'=>'❌ CANCEL','callback_data'=>'cancel']]]]]); kvl_json(['ok'=>true]); return; }
            if ($data==='mykeys') { kvl_bot_send($token,$chatId,kvl_bot_recent_keys_text((int)$owner['id'])); kvl_json(['ok'=>true]); return; }
            if ($data==='balance') { $fresh=kvl_bot_refresh_user($owner); kvl_bot_send($token,$chatId,kvl_bot_account_text($fresh)); kvl_json(['ok'=>true]); return; }
            if ($data==='prices') { kvl_bot_send($token,$chatId,kvl_bot_prices_text()); kvl_json(['ok'=>true]); return; }
            if ($data==='owner') { kvl_bot_send($token,$chatId,"👑 <b>OWNER</b>\n━━━━━━━━━━━━━━━━━━━━\n@KAMLESHMODZZ"); kvl_json(['ok'=>true]); return; }
            if ($data==='id') { kvl_bot_send($token,$chatId,"🆔 <b>CHAT ID</b>\n━━━━━━━━━━━━━━━━━━━━\n<code>".kvl_bot_h($chatId)."</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='users') { kvl_bot_send($token,$chatId,kvl_bot_users_text(), ['reply_markup'=>['inline_keyboard'=>[[['text'=>'➕ ADD USER','callback_data'=>'useradd'],['text'=>'🗑 DELETE USER','callback_data'=>'userdel']],[['text'=>'📌 MENU','callback_data'=>'help']]]]]); kvl_json(['ok'=>true]); return; }
            if ($data==='help') { kvl_bot_send($token,$chatId,kvl_bot_help_text(true,$fromName ?: (string)($owner['fullname']?:'Owner'),$chatId)); kvl_json(['ok'=>true]); return; }
            kvl_bot_handle_owner_command($token,$chatId,'menu',$owner,$fromName,$isOwnerChat); kvl_json(['ok'=>true]); return;
        }

        // delegated owner: full controls except broadcast
        if (! $isOwnerChat && $linked !== null && strtolower((string)($linked['role'] ?? '')) === 'owner') {
            if ($data==='adduser_role' || preg_match('/^adduser_role:(owner|reseller)$/', $data, $m)) {
                $role = $m[1] ?? '';
                $st = kvl_bot_state_get((string)$chatId);
                if ($role === '') { kvl_bot_send($token,$chatId,"❌ ROLE GALAT"); kvl_json(['ok'=>true]); return; }
                kvl_bot_finish_add_user($token,$chatId,$st,$linked,$role); kvl_json(['ok'=>true]); return;
            }
            if ($data==='useradd') { kvl_bot_state_set((string)$chatId,['mode'=>'adduser']); kvl_bot_send($token,$chatId,"👤 <b>ADD USER</b>\n━━━━━━━━━━━━━━━━━━━━\nSIRF CHAT ID BHEJO\nEXAMPLE: <code>8607810430</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='userdel') { kvl_bot_state_set((string)$chatId,['mode'=>'deluser']); kvl_bot_send($token,$chatId,"🗑 <b>DELETE USER</b>\n━━━━━━━━━━━━━━━━━━━━\nUSERNAME BHEJO:"); kvl_json(['ok'=>true]); return; }
            if ($data==='users') { kvl_bot_send($token,$chatId,kvl_bot_users_text(), ['reply_markup'=>['inline_keyboard'=>[[['text'=>'➕ ADD USER','callback_data'=>'useradd'],['text'=>'🗑 DELETE USER','callback_data'=>'userdel']],[['text'=>'📌 MENU','callback_data'=>'help']]]]]); kvl_json(['ok'=>true]); return; }
            if ($data==='broadcast') { kvl_bot_send($token,$chatId,"❌ BROADCAST SIRF MAIN OWNER KAR SAKTA HAI."); kvl_json(['ok'=>true]); return; }
            if ($data==='key') { kvl_bot_state_set((string)$chatId,['mode'=>'gen_name']); kvl_bot_send($token,$chatId,"🔑 <b>KEY GENERATE</b>\n━━━━━━━━━━━━━━━━━━━━\n👤 PEHLE CUSTOMER / USER NAME BHEJO\n\nEXAMPLE: <code>rahul</code>", ['reply_markup'=>['inline_keyboard'=>[[['text'=>'❌ CANCEL','callback_data'=>'cancel']]]]]); kvl_json(['ok'=>true]); return; }
            if ($data==='setuser') { kvl_bot_state_set((string)$chatId,['mode'=>'setuser']); kvl_bot_send($token,$chatId,"✏️ <b>USERNAME CHANGE</b>\n━━━━━━━━━━━━━━━━━━━━\nNAYA USERNAME BHEJO\nEXAMPLE: <code>rahul123</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='customkey') { kvl_bot_state_set((string)$chatId,['mode'=>'customkey']); kvl_bot_send($token,$chatId,"✏️ <b>CUSTOM KEY</b>\n━━━━━━━━━━━━━━━━━━━━\nFORMAT BHEJO:"); kvl_json(['ok'=>true]); return; }
            if ($data==='mykeys') { kvl_bot_send($token,$chatId,kvl_bot_recent_keys_text((int)$linked['id'])); kvl_json(['ok'=>true]); return; }
            if ($data==='balance') { kvl_bot_send($token,$chatId,kvl_bot_account_text(kvl_bot_refresh_user($linked))); kvl_json(['ok'=>true]); return; }
            if ($data==='prices') { kvl_bot_send($token,$chatId,kvl_bot_prices_text()); kvl_json(['ok'=>true]); return; }
            if ($data==='owner') { kvl_bot_send($token,$chatId,"👑 <b>OWNER</b>\n━━━━━━━━━━━━━━━━━━━━\n@KAMLESHMODZZ"); kvl_json(['ok'=>true]); return; }
            if ($data==='id') { kvl_bot_send($token,$chatId,"🆔 <b>CHAT ID</b>\n━━━━━━━━━━━━━━━━━━━━\n<code>".kvl_bot_h($chatId)."</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='help') { kvl_bot_send($token,$chatId,kvl_bot_help_text(true,(string)($linked['username'] ?? 'Owner'),$chatId,false), ['reply_markup'=>kvl_bot_keyboard(true,false)]); kvl_json(['ok'=>true]); return; }
            kvl_bot_send($token,$chatId,"✅ MENU UPAR PIN HAI 👆");
            kvl_json(['ok'=>true]); return;
        }

        // linked user callbacks (allowed bot users added by owner)
        if (! $isOwnerChat && $linked !== null) {
            if (preg_match('/^gdur:(\d+)$/', $data, $m)) {
                $st=kvl_bot_state_get((string)$chatId); $st['hours']=(int)$m[1]; $st['mode']='gen_devices'; kvl_bot_state_set((string)$chatId,$st);
                $plan=kvl_bot_find_plan_by_hours((int)$m[1]); $label=$plan?$plan['label']:($m[1].'H');
                kvl_bot_send($token,$chatId,"✅ NAME: <b>".kvl_bot_h($st['name'] ?? 'USER')."</b>\n⏱ DURATION: <b>".kvl_bot_h($label)."</b>\n\n📱 AB DEVICE SELECT KARO:", ['reply_markup'=>kvl_bot_device_buttons('gdev')]);
                kvl_json(['ok'=>true]); return;
            }
            if (preg_match('/^gdev:(\d+)$/', $data, $m)) {
                $st=kvl_bot_state_get((string)$chatId); $hours=(int)($st['hours'] ?? 24); $devices=max(1,(int)$m[1]); $name=(string)($st['name'] ?? 'USER');
                $res=kvl_bot_make_key($linked,$hours,$devices,'BGMI'); kvl_bot_state_set((string)$chatId,null);
                if(!empty($res['ok'])) kvl_bot_send($token,$chatId,kvl_bot_key_success_text($res,kvl_bot_refresh_user($linked),'BGMI'));
                else kvl_bot_send($token,$chatId,"❌ ".kvl_bot_h($res['error'] ?? 'FAILED'));
                kvl_json(['ok'=>true]); return;
            }
            if ($data==='key') { kvl_bot_state_set((string)$chatId,['mode'=>'gen_name']); kvl_bot_send($token,$chatId,"🔑 <b>KEY GENERATE</b>\n━━━━━━━━━━━━━━━━━━━━\n👤 PEHLE CUSTOMER / USER NAME BHEJO\n\nEXAMPLE: <code>rahul</code>", ['reply_markup'=>['inline_keyboard'=>[[['text'=>'❌ CANCEL','callback_data'=>'cancel']]]]]); kvl_json(['ok'=>true]); return; }
            if ($data==='customkey') { kvl_bot_state_set((string)$chatId,['mode'=>'customkey']); kvl_bot_send($token,$chatId,"✏️ <b>CUSTOM KEY</b>\n━━━━━━━━━━━━━━━━━━━━\nFORMAT BHEJO:\n<code>MYKEY123 1day 1</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='mykeys') { kvl_bot_send($token,$chatId,kvl_bot_recent_keys_text((int)$linked['id'])); kvl_json(['ok'=>true]); return; }
            if ($data==='balance') { kvl_bot_send($token,$chatId,kvl_bot_account_text(kvl_bot_refresh_user($linked))); kvl_json(['ok'=>true]); return; }
            if ($data==='prices') { kvl_bot_send($token,$chatId,kvl_bot_prices_text()); kvl_json(['ok'=>true]); return; }
            if ($data==='owner') { kvl_bot_send($token,$chatId,"👑 <b>OWNER</b>\n━━━━━━━━━━━━━━━━━━━━\n@KAMLESHMODZZ"); kvl_json(['ok'=>true]); return; }
            if ($data==='id') { kvl_bot_send($token,$chatId,"🆔 <b>CHAT ID</b>\n━━━━━━━━━━━━━━━━━━━━\n<code>".kvl_bot_h($chatId)."</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='setuser') { kvl_bot_state_set((string)$chatId,['mode'=>'setuser']); kvl_bot_send($token,$chatId,"✏️ <b>USERNAME CHANGE</b>\n━━━━━━━━━━━━━━━━━━━━\nNAYA USERNAME BHEJO\nEXAMPLE: <code>rahul123</code>"); kvl_json(['ok'=>true]); return; }
            if ($data==='help') { kvl_bot_send($token,$chatId,kvl_bot_help_text(false,$fromName ?: (string)($linked['username'] ?? 'User'),$chatId), ['reply_markup'=>kvl_bot_keyboard(false)]); kvl_json(['ok'=>true]); return; }
            kvl_bot_send($token,$chatId,"✅ MENU UPAR PIN HAI 👆\n\n/start likho agar menu chahiye.");
            kvl_json(['ok'=>true]); return;
        }

        // normal user callbacks
        if ($data==='owner') kvl_bot_send($token,$chatId,"👑 <b>OWNER</b>\n━━━━━━━━━━━━━━━━━━━━\n@KAMLESHMODZZ");
        elseif ($data==='prices') kvl_bot_send($token,$chatId,kvl_bot_prices_text());
        elseif ($data==='id') kvl_bot_send($token,$chatId,"🆔 <b>CHAT ID</b>\n━━━━━━━━━━━━━━━━━━━━\n<code>".kvl_bot_h($chatId)."</code>");
        elseif ($data==='balance') kvl_bot_send($token,$chatId,"💰 BALANCE: CONTACT OWNER\n@KAMLESHMODZZ");
        elseif ($data==='key' || $data==='customkey' || $data==='mykeys') kvl_bot_send($token,$chatId,"❌ YE FEATURE SIRF OWNER KE LIYE HAI.\nCONTACT: @KAMLESHMODZZ");
        elseif ($data==='setuser' || $data==='users' || $data==='broadcast') kvl_bot_send($token,$chatId,"❌ OWNER ACCESS ONLY.");
        else kvl_bot_send($token,$chatId,"✅ MENU UPAR PIN HAI 👆\n\n/start likho agar menu chahiye.");
        kvl_json(['ok'=>true]); return;
    }

    $msg = $body['message'] ?? null;
    if (!is_array($msg)) { kvl_json(['ok'=>true]); return; }
    $text = trim((string)($msg['text'] ?? $msg['caption'] ?? ''));
    $from = $msg['from'] ?? []; $fromId=(string)($from['id'] ?? '');
    $fromName=trim(((string)($from['first_name'] ?? '')) . ' ' . ((string)($from['last_name'] ?? '')));
    $username=(string)($from['username'] ?? '');
    $chat=$msg['chat'] ?? []; $chatId=(string)($chat['id'] ?? $fromId); $chatType=(string)($chat['type'] ?? 'private');
    if ($chatType !== 'private' || $text==='') { kvl_json(['ok'=>true]); return; }

    kvl_bot_remember_chat((string)$chatId, $fromName);
    $isOwnerChat = ((string)$chatId === (string)$ownerChat);
    $linked = $isOwnerChat ? null : kvl_bot_linked_user((string)$chatId);
    $lower = mb_strtolower(trim($text));

    // forward normal user messages to owner
    if (!$isOwnerChat) {
        $panelName = (string)(kvl_bot_settings()['brand'] ?? 'KAMLESH');
        $ownerText = "📩 <b>NEW BOT MESSAGE</b>\n━━━━━━━━━━━━━━━━━━━━\n"
            ."👤 ".kvl_bot_h($fromName ?: 'Unknown').($username ? " (@".kvl_bot_h($username).")" : "")."\n"
            ."🆔 Chat ID: <code>".kvl_bot_h($fromId)."</code>\n"
            ."💬 ".kvl_bot_h(mb_substr($text,0,1000))."\n"
            ."🔗 Panel: ".kvl_bot_h($panelName);
        kvl_bot_send($token,$ownerChat,$ownerText);
    }

    $owner = kvl_bot_owner_user();
    if ($isOwnerChat && $owner) {
        $handled = kvl_bot_handle_owner_command($token,$chatId,$text,$owner,$fromName,$isOwnerChat);
        if (!$handled) kvl_bot_send($token,$chatId,"❓ SAMJH NAHI AAYA\n\n👇 BUTTON USE KARO");
        kvl_json(['ok'=>true]); return;
    }

    // delegated owner: same as owner except broadcast
    if (! $isOwnerChat && $linked !== null && strtolower((string)($linked['role'] ?? '')) === 'owner') {
        $handled = kvl_bot_handle_owner_command($token,$chatId,$text,$linked,$fromName,false);
        if (!$handled) kvl_bot_send($token,$chatId,"❓ SAMJH NAHI AAYA\n\n👇 BUTTON USE KARO");
        kvl_json(['ok'=>true]); return;
    }

    // user added by owner -> full bot access with own balance
    if (! $isOwnerChat && $linked !== null) {
        $handled = kvl_bot_handle_linked_user_command($token,$chatId,$text,$linked,$fromName);
        if (!$handled) kvl_bot_send($token,$chatId,"❓ SAMJH NAHI AAYA\n\n👇 BUTTON USE KARO");
        kvl_json(['ok'=>true]); return;
    }

    // normal user
    if ($lower==='/start' || $lower==='menu' || $lower==='help') {
        $sent = kvl_bot_send($token,$chatId,kvl_bot_help_text(false,$fromName,$chatId), ['reply_markup'=>kvl_bot_keyboard(false)]);
        $mid = $sent['result']['message_id'] ?? null;
        if ($mid) kvl_bot_pin($token,$chatId,$mid);
        kvl_json(['ok'=>true]); return;
    }
    kvl_bot_send($token,$chatId,"✅ MESSAGE RECEIVED. OWNER WILL REPLY SOON.");
    kvl_json(['ok'=>true]);
}

// Telegram hits this file directly (no panel login).
kvl_bot_webhook();
