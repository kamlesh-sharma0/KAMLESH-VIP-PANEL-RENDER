<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Handles one Telegram update for the KAMLESH VIP PANEL bot.
 *
 * Commands are intentionally small wrappers around the same tables the web
 * panel uses, so saldo deductions, key records and history stay consistent.
 *
 * Besides slash commands the bot understands plain Hindi/Hinglish/English
 * requests such as "1 din ka key 10 logo ke liye".
 */
class TelegramBot
{
    /** @var TelegramApi */
    private $api;

    /** @var BaseConnection */
    private $db;

    private $chatId = null;

    private $telegramId = '';

    private $text = '';

    private $firstName = '';

    private $fromUsername = '';

    private $replyTo = null;

    /** @var array Message entities — needed to keep Telegram Premium emoji. */
    private $entities = [];

    /** Raw message text; entity offsets are relative to this, not the trimmed text. */
    private $rawText = '';

    /** Text slots the owner may edit straight from Telegram. */
    private const EDIT_SLOTS = [
        'welcome'  => 'Welcome / Start message',
        'help'     => 'Help message',
        'prices'   => 'Price list',
        'owner'    => 'Owner contact message',
        'no_text'  => 'Reply when a user sends no text',
        'unknown'  => 'Unknown command reply',
        'key_help' => 'Key request hint',
        'fallback' => 'Generic fallback reply',
    ];

    private $ownerId = '';

    private $schemaReady = false;

    private $prices = [
        1    => 20,
        6    => 60,
        12   => 120,
        24   => 150,
        72   => 400,
        168  => 800,
        720  => 1500,
        1440 => 2500,
    ];

    private $durations = [
        1    => '1 Hour',
        6    => '6 Hours',
        12   => '12 Hours',
        24   => '1 Day',
        72   => '3 Days',
        168  => '7 Days',
        720  => '30 Days',
        1440 => '60 Days',
    ];

    private $games = ['PUBG'];

    private $divider = '━━━━━━━━━━━━━━━━━━━━';

    public function __construct(?TelegramApi $api = null)
    {
        helper(['text', 'url', 'telegram']);
        $this->api     = $api ?: new TelegramApi();
        $this->db      = db_connect();
        $this->ownerId = TelegramApi::envValue('TELEGRAM_OWNER_ID', '8607810430');
    }

    public function handle(array $update): void
    {
        $callback = $update['callback_query'] ?? null;
        if (is_array($callback)) {
            $this->handleCallback($callback);

            return;
        }

        $message = $update['message'] ?? null;
        if (! is_array($message)) {
            return;
        }

        $chat = $message['chat'] ?? [];
        $from = $message['from'] ?? [];

        $this->telegramId = (string) ($from['id'] ?? '');
        $this->chatId     = $chat['id'] ?? $this->telegramId;
        $this->text       = trim((string) ($message['text'] ?? $message['caption'] ?? ''));
        $this->rawText    = (string) ($message['text'] ?? $message['caption'] ?? '');
        foreach (['entities', 'caption_entities'] as $entityKey) {
            if (is_array($message[$entityKey] ?? null)) {
                $this->entities = array_merge($this->entities, $message[$entityKey]);
            }
        }
        $this->firstName  = trim((string) ($from['first_name'] ?? ''));
        $this->fromUsername = ltrim(trim((string) ($from['username'] ?? '')), '@');
        $this->replyTo    = is_array($message['reply_to_message'] ?? null)
            ? $message['reply_to_message']
            : null;

        if ($this->telegramId === '') {
            return;
        }

        // Keep Telegram @username in sync (matches the panel registration
        // form), so the owner always knows exactly who sent each message.
        try {
            $this->ensureSchema();
            $tgUser = ltrim((string) ($from['username'] ?? ''), '@');
            if ($tgUser !== '') {
                $this->db->table('telegram_links')
                    ->where('telegram_id', $this->telegramId)
                    ->update(['tg_username' => $tgUser]);
            }
        } catch (\Throwable $e) { /* non-fatal */ }

        // Copy every incoming message to the owner first.
        if (empty($from['is_bot'])) {
            try { $this->notifyOwner($message, $from); } catch (\Throwable $e) { /* ignore */ }
        }

        // Private chats only from here.
        if (($chat['type'] ?? '') !== 'private' || ! empty($from['is_bot'])) {
            return;
        }

        try {
            $this->ensureSchema();

            if (! $this->isAllowed()) {
                $this->reply('⛔ This bot is private.');

                return;
            }

            if ($this->text === '') {
                $this->replyWithMenu($this->customText('no_text', '📎 Text bhejo.'));

                return;
            }

            if (! $this->touchCommand($this->text)) {
                return;
            }

            // Owner replied to the broadcast prompt with the message to send.
            if ($this->isOwner() && $this->isBroadcastPromptReply()) {
                $this->broadcast($this->text, $this->entities);

                return;
            }

            // Owner replied to a forwarded user message: DM that one user only.
            $singleTarget = $this->isOwner() ? $this->isOwnerSingleReplyChatId() : '';
            if ($singleTarget !== '') {
                $this->privateReplyToUser($singleTarget, $this->text, $this->entities);

                return;
            }

            // Owner replied to an "Edit text" prompt: save the new text.
            if ($this->isOwner() && $this->editPromptSlot() !== null) {
                $this->saveEditText();

                return;
            }

            // User replied to the key-delete prompt with the key to delete.
            if ($this->isDeletePromptReply()) {
                $this->deleteKey([$this->text]);

                return;
            }

            $this->route();
        } catch (\Throwable $e) {
            log_message('error', 'Telegram bot error: {message}', ['message' => $e->getMessage()]);
            $this->reply('⚠️ Something went wrong. Please try again in a moment.');
        }
    }

    /**
     * Handle a tap on one of the inline menu buttons.
     *
     * Inline buttons keep the menu attached to one message instead of a
     * persistent reply keyboard that covers the chat after the first tap.
     */
    private function handleCallback(array $callback): void
    {
        $message = $callback['message'] ?? [];
        $from    = $callback['from'] ?? [];
        $chat    = $message['chat'] ?? [];

        $this->telegramId = (string) ($from['id'] ?? '');
        $this->chatId     = $chat['id'] ?? $this->telegramId;
        $this->firstName  = trim((string) ($from['first_name'] ?? ''));
        $this->text       = '';
        $this->replyTo    = null;

        if ($this->telegramId === '') {
            return;
        }

        $this->api->answerCallbackQuery((string) ($callback['id'] ?? ''));

        if (($chat['type'] ?? '') !== 'private' || ! empty($from['is_bot'])) {
            return;
        }

        try {
            $this->ensureSchema();

            if (! $this->isAllowed()) {
                $this->reply('⛔ This bot is private.');

                return;
            }

            $data = (string) ($callback['data'] ?? '');

            // Owner-only text editor callbacks (prefixed, so the switch stays simple).
            if (strpos($data, 'edit:') === 0 || strpos($data, 'editreset:') === 0) {
                if (! $this->isOwner()) {
                    $this->reply('❌ Sirf owner text edit kar sakta hai.');

                    return;
                }
                if (strpos($data, 'editreset:') === 0) {
                    $this->resetEditText(substr($data, 10));
                } else {
                    $this->promptEditText(substr($data, 5));
                }

                return;
            }

            switch ($data) {
                case 'key':
                    $this->generate([]);
                    break;

                case 'mykeys':
                    $this->myKeys([]);
                    break;

                case 'deletekey':
                    $this->promptKeyDelete();
                    break;

                case 'balance':
                    $this->balance();
                    break;

                case 'prices':
                    $this->prices();
                    break;

                case 'owner':
                    $this->ownerContact();
                    break;

                case 'link':
                    $this->linkInfo();
                    break;

                case 'edit':
                    if (! $this->isOwner()) {
                        $this->reply('❌ Sirf owner text edit kar sakta hai.');
                        break;
                    }
                    $this->editMenu();
                    break;

                case 'broadcast':
                    if (! $this->isOwner()) {
                        $this->reply('❌ Sirf owner broadcast kar sakta hai.');
                        break;
                    }

                    $this->reply(
                        "📢 <b>BROADCAST</b>\n\n"
                        . "Is message ka reply karke apna message bhejo.\n"
                        . "Wo sabhi linked users ko chala jayega.",
                        ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Broadcast message']]
                    );
                    break;

                default:
                    $this->help(false);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Telegram callback error: {message}', ['message' => $e->getMessage()]);
            $this->reply('⚠️ Something went wrong. Please try again in a moment.');
        }
    }

    private function isAllowed(): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        $allowed = TelegramApi::envValue('TELEGRAM_ALLOWED_IDS');
        if ($allowed === '') {
            return true;
        }

        $ids = array_map('trim', explode(',', $allowed));

        return in_array($this->telegramId, $ids, true);
    }

    /**
     * Forward a compact copy of every incoming message to the owner chat.
     */
    private function notifyOwner(array $message, array $from): void
    {
        $ownerId = $this->ownerId;

        if ($ownerId === '' || $this->telegramId === $ownerId) {
            return;
        }

        // Send the original text/photo/file first so the owner sees exactly
        // what came in, then a short summary with sender details.
        $mediaTypes = [
            'photo', 'video', 'document', 'audio', 'voice', 'video_note',
            'sticker', 'animation', 'location', 'contact', 'poll', 'dice',
        ];

        $media = '';
        foreach ($mediaTypes as $type) {
            if (isset($message[$type])) {
                $media = $type;
                break;
            }
        }

        if ($media !== '' && ! empty($message['message_id'])) {
            $this->api->copyMessage($ownerId, $message['chat']['id'] ?? $this->chatId, $message['message_id']);
        }

        $body = trim((string) ($message['text'] ?? ''));
        if ($body === '') {
            $body = $media !== '' ? '[' . $media . ']' : '[media / no text]';
        }
        $body = mb_substr($body, 0, 500);

        $name     = trim(((string) ($from['first_name'] ?? '')) . ' ' . ((string) ($from['last_name'] ?? '')));
        $username = (string) ($from['username'] ?? '');

        try {
            $link = $this->getLink();
        } catch (\Throwable $e) {
            $link = null;
        }

        $lines = [
            '📩 <b>NEW BOT MESSAGE</b>',
            $this->divider,
            '👤 <b>Name:</b> ' . $this->h($name !== '' ? $name : 'Unknown'),
            '🧑‍💻 <b>Telegram username:</b> ' . ($username !== '' ? '@' . $this->h($username) : '❌ nahi hai'),
            '🆔 <b>Chat ID:</b> <code>' . $this->h($this->telegramId) . '</code>',
        ];

        // Panel account + full account state.
        if ($link && ! empty($link->id_users)) {
            try {
                $u = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
            } catch (\Throwable $e) { $u = null; }
            if ($u) {
                $role = (int) $u->level === 1 ? 'Owner' : ((int) $u->level === 2 ? 'Admin' : 'Reseller');
                $status = (int) $u->status === 1 ? 'Active' : 'Banned';
                $keys = 0;
                try { $keys = (int) $this->db->table('keys_code')->where('registrator', $u->username)->countAllResults(); } catch (\Throwable $e) {}
                $saldo = (int) $u->saldo >= 2000000000 ? 'Unlimited' : number_format((int) $u->saldo);
                $lines[] = '🔗 <b>Panel username:</b> <b>' . $this->h($u->username) . '</b>';
                $lines[] = '🎭 <b>Role/Post:</b> ' . $role . ' | ' . $status;
                $lines[] = '💰 <b>Balance:</b> ' . $saldo;
                $lines[] = '🔑 <b>Keys:</b> ' . $keys;
                $lines[] = '📅 <b>Expiry:</b> ' . $this->h((string) ($u->expiration_date ?? '—'));
            } else {
                $lines[] = '🔗 <b>Panel username:</b> ' . $this->h($link->username ?? '?') . ' <i>(account nahi mila)</i>';
            }
        } else {
            $lines[] = '🔗 <b>Panel username:</b> ❌ <b>NAHI HAI</b> <i>(ye user linked nahi hai)</i>';
        }

        $lines[] = $this->divider;
        $lines[] = '💬 <b>Message:</b> ' . $this->h($body);
        $lines[] = '';
        $lines[] = '↩️ <b>Is message ka reply karke isi user ko private reply bhejo.</b>';

        $this->api->sendMessage($ownerId, implode("\n", $lines), [
            'reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Reply to this user'],
        ]);
    }

    /**
     * Answer common beginner questions so users don't get stuck:
     * panel link, how to generate a key, key format, chat-id linking, etc.
     *
     * @return bool true when a reply was sent.
     */
    private function answerBasics(string $text, string $lower): bool
    {
        $panel = 'https://kamlesh-free-panel.onrender.com';
        $faq = null;

        // Panel / website / link kahan hai?
        if (preg_match('/\b(panel|website|site|link|url|kahan|kaise khole|open kare)\b/iu', $lower)) {
            $faq = "🌐 <b>PANEL LINK</b>\n\n"
                . '<a href="' . $panel . '">' . $panel . '</a>' . "\n\n"
                . "Login karke dashboard me jao. agar account na ho to owner se contact karo.";
        }
        // Key kaise nikale / format kya hai?
        elseif (preg_match('/\b(key|license|licence|nikal|banao|generate|format)\b/iu', $lower)) {
            $faq = "🔑 <b>KEY KAISE NIKALE?</b>\n\n"
                . "1️⃣ Panel login karo → <b>Generate</b> me jao.\n"
                . "2️⃣ Duration (1 Hour / 1 Day...) aur devices chuno.\n"
                . "3️⃣ <b>Generate</b> dabao — key turant mil jayegi.\n\n"
                . "<b>Format:</b> <code>USERNAME-DAYS-RANDOM</code>\n"
                . "jaise: <code>KAMLESH-30D-A4F1</code>\n\n"
                . "Custom key chaho to apna naam/word likho — wohi key banegi.";
        }
        // Chat ID / Telegram link kaise kare?
        elseif (preg_match('/\b(chat.?id|telegram|link kare|connect|account link)\b/iu', $lower)) {
            $faq = "🔗 <b>CHAT ID KAISE LINK KARE?</b>\n\n"
                . "1️⃣ Bot ke welcome message me aapka <b>Chat ID</b> dikhta hai.\n"
                . "2️⃣ Panel me login karo → <b>Settings → Telegram Bot</b> kholo.\n"
                . "3️⃣ wo Chat ID daalo aur <b>Link Telegram</b> dabao.\n\n"
                . "Ho gaya — ab bot se keys directly mil jayengi.";
        }
        // Balance / saldo / recharge
        elseif (preg_match('/\b(balance|saldo|paisa|recharge|payment)\b/iu', $lower)) {
            $faq = "💰 <b>BALANCE / RECHARGE</b>\n\n"
                . "Balance panel ke <b>Dashboard</b> par dikhta hai.\n"
                . "Recharge ke liye owner se contact karo: @KAMLESHMODZZ";
        }
        // Setup video (text me puchein, command "setup" upar handle hai)
        elseif (preg_match('/\b(setup video|video|kaise setup|help video)\b/iu', $lower)) {
            $faq = "🎬 <b>SETUP VIDEO</b>\n\n"
                . "Setup video pane ke liye <b>setup</b> likho ya neeche diye gaye menu me <b>Setup Video</b> dabao.";
        }
        // Owner contact
        elseif (preg_match('/\b(owner|admin|contact|support|madad|help)\b/iu', $lower)) {
            $faq = "👑 <b>OWNER / SUPPORT</b>\n\n"
                . "Koi bhi madad chahiye to owner ko message karo:\n"
                . "👉 @KAMLESHMODZZ";
        }

        if ($faq === null) {
            return false;
        }
        $this->replyWithMenu($faq);

        return true;
    }

    /**
     * Only the configured owner Telegram ID may broadcast.
     */
    private function isOwner(): bool
    {
        return $this->ownerId !== '' && $this->telegramId === $this->ownerId;
    }

    // ------------------------------------------------------------------
    // Owner text editor (with Telegram Premium emoji support)
    // ------------------------------------------------------------------

    /**
     * Show the owner a button for every editable bot text.
     */
    private function editMenu(): void
    {
        if (! $this->isOwner()) {
            $this->reply('❌ Sirf owner text edit kar sakta hai.');

            return;
        }

        $rows    = [];
        $buttons = [];

        foreach (self::EDIT_SLOTS as $slot => $label) {
            $row = $this->db->table('km_bot_texts')->select('html')
                ->where('slot', $slot)->get()->getRow();
            $state      = ($row && trim((string) $row->html) !== '') ? '✏️ Custom' : '🔹 Default';
            $buttons[]  = [
                'text'          => $state . ' · ' . $label,
                'callback_data' => 'edit:' . $slot,
            ];
            if (count($buttons) === 2) {
                $rows[]  = $buttons;
                $buttons = [];
            }
        }

        if ($buttons !== []) {
            $rows[] = $buttons;
        }

        $this->reply(
            "✏️ <b>BOT TEXT EDITOR</b>\n\n"
            . "Jis text ko badalna hai uspe tap karo, phir naya message bhejo.\n"
            . "Premium emoji apne Telegram se bhejo — bot unhe apne replies me dikhaega.\n\n"
            . "Default wapas pane ke liye /editreset &lt;slot&gt; ya neeche wala button.",
            ['reply_markup' => ['inline_keyboard' => $rows]]
        );
    }

    /**
     * Ask the owner to reply with the replacement text. The KMCEDIT marker is
     * how we recognise that reply without any server-side pending state.
     */
    private function promptEditText(string $slot): void
    {
        if (! isset(self::EDIT_SLOTS[$slot])) {
            $this->reply('❌ Ye text slot nahi mila.');

            return;
        }

        $current = $this->customText($slot, '');
        $preview = $current !== '' ? mb_substr(strip_tags($current), 0, 160) : '(default)';

        $this->reply(
            "✏️ <b>EDIT: " . $this->h(self::EDIT_SLOTS[$slot]) . "</b>\n\n"
            . "Ab naya text bhejo (premium emoji ke saath).\n"
            . "Current: " . $this->h($preview) . "\n\n"
            . '<code>KMCEDIT:' . $slot . '</code>',
            ['reply_markup' => [
                'force_reply'             => true,
                'input_field_placeholder' => 'Naya text + premium emoji',
            ]]
        );
    }

    /**
     * Return the slot being edited when the owner replies to our prompt.
     */
    private function editPromptSlot(): ?string
    {
        if (! is_array($this->replyTo) || empty($this->replyTo['from']['is_bot'])) {
            return null;
        }

        $prompt = (string) ($this->replyTo['text'] ?? '');
        if (! preg_match('/KMCEDIT:([a-z_]+)/i', $prompt, $match)) {
            return null;
        }

        $slot = $match[1];

        return isset(self::EDIT_SLOTS[$slot]) ? $slot : null;
    }

    /**
     * Store the owner's reply as ready-to-send HTML. Custom emoji entities are
     * converted to <tg-emoji emoji-id="…">fallback</tg-emoji> so the bot can
     * re-use the exact Premium emoji the owner typed.
     */
    private function saveEditText(): void
    {
        $slot = $this->editPromptSlot();
        if ($slot === null) {
            return;
        }

        $html = $this->entitiesToHtml($this->rawText, $this->entities);

        if (trim(strip_tags($html)) === '' && strpos($html, '<tg-emoji') === false) {
            $this->reply('✏️ Text khali hai. Dobara likho.');

            return;
        }

        if (mb_strlen($html) > 3500) {
            $this->reply('✏️ Text bahut lamba hai (max ~3000 characters).');

            return;
        }

        $this->db->table('km_bot_texts')->where('slot', $slot)->delete();
        $this->db->table('km_bot_texts')->insert([
            'slot'       => $slot,
            'html'       => $html,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->api->sendMessage($this->chatId, $html, [
            'reply_markup' => ['inline_keyboard' => [[
                ['text' => '✏️ Edit menu', 'callback_data' => 'edit'],
                ['text' => '↩️ Default', 'callback_data' => 'editreset:' . $slot],
            ]]],
        ]);
        $this->reply('✅ ' . $this->h(self::EDIT_SLOTS[$slot]) . ' save ho gaya. Upar preview dekho.');
    }

    /**
     * Remove a custom text so the built-in default is used again.
     */
    private function resetEditText(string $slot): void
    {
        if (! isset(self::EDIT_SLOTS[$slot])) {
            $this->reply('❌ Ye text slot nahi mila.');

            return;
        }

        $this->db->table('km_bot_texts')->where('slot', $slot)->delete();
        $this->reply('↩️ ' . $this->h(self::EDIT_SLOTS[$slot]) . ' default wapas aa gaya.');
        $this->editMenu();
    }

    /**
     * Fetch a custom text (already HTML-safe) and fill dynamic placeholders.
     */
    private function customText(string $slot, string $default): string
    {
        try {
            $row = $this->db->table('km_bot_texts')->select('html')
                ->where('slot', $slot)->get()->getRow();
        } catch (\Throwable $e) {
            return $default;
        }

        if (! $row || trim((string) $row->html) === '') {
            return $default;
        }

        $link = '';
        try {
            $linkRow = $this->getLink();
            $link    = $linkRow && ! empty($linkRow->username) ? (string) $linkRow->username : '';
        } catch (\Throwable $e) {
            $link = '';
        }

        return str_replace(
            ['{name}', '{chat_id}', '{link}'],
            [$this->h($this->firstName), $this->h($this->telegramId), $this->h($link)],
            (string) $row->html
        );
    }

    /**
     * Convert a Telegram message + entities into safe HTML for parse_mode=HTML.
     * Premium emoji become <tg-emoji> tags (the original emoji is kept as the
     * required fallback). Overlapping entities are ignored to keep HTML valid.
     */
    private function entitiesToHtml(string $text, array $entities): string
    {
        $tags   = [
            'bold'          => ['<b>', '</b>'],
            'italic'        => ['<i>', '</i>'],
            'underline'     => ['<u>', '</u>'],
            'strikethrough' => ['<s>', '</s>'],
            'code'          => ['<code>', '</code>'],
            'pre'           => ['<pre>', '</pre>'],
        ];
        $ranges = [];

        foreach ($entities as $entity) {
            if (! is_array($entity)) {
                continue;
            }

            $type = (string) ($entity['type'] ?? '');
            $off  = (int) ($entity['offset'] ?? -1);
            $len  = (int) ($entity['length'] ?? 0);
            if ($off < 0 || $len <= 0) {
                continue;
            }

            $start = $this->utf16ToByteOffset($text, $off);
            $end   = $this->utf16ToByteOffset($text, $off + $len);
            if ($end <= $start || $end > strlen($text)) {
                continue;
            }

            if ($type === 'custom_emoji') {
                $id = (string) ($entity['custom_emoji_id'] ?? '');
                if ($id === '' || ! ctype_digit($id)) {
                    continue;
                }
                $ranges[] = [
                    's'     => $start,
                    'e'     => $end,
                    'open'  => '<tg-emoji emoji-id="' . $id . '">',
                    'close' => '</tg-emoji>',
                ];

                continue;
            }

            if ($type === 'text_link') {
                $url = (string) ($entity['url'] ?? '');
                if ($url === '') {
                    continue;
                }
                $ranges[] = [
                    's'     => $start,
                    'e'     => $end,
                    'open'  => '<a href="' . $this->h($url) . '">',
                    'close' => '</a>',
                ];

                continue;
            }

            if (isset($tags[$type])) {
                $ranges[] = [
                    's'     => $start,
                    'e'     => $end,
                    'open'  => $tags[$type][0],
                    'close' => $tags[$type][1],
                ];
            }
        }

        usort($ranges, function ($a, $b) {
            if ($a['s'] === $b['s']) {
                return $b['e'] <=> $a['e'];
            }

            return $a['s'] <=> $b['s'];
        });

        $out    = '';
        $cursor = 0;
        foreach ($ranges as $range) {
            if ($range['s'] < $cursor) {
                continue; // overlapping entity — skip to keep HTML valid
            }
            $out .= $this->h(substr($text, $cursor, $range['s'] - $cursor));
            $out .= $range['open']
                . $this->h(substr($text, $range['s'], $range['e'] - $range['s']))
                . $range['close'];
            $cursor = $range['e'];
        }
        $out .= $this->h(substr($text, $cursor));

        return $out;
    }

    /**
     * Telegram entity offsets are UTF-16 code units; PHP needs byte offsets.
     */
    private function utf16ToByteOffset(string $text, int $target): int
    {
        if ($target <= 0) {
            return 0;
        }

        $byte  = 0;
        $units = 0;
        $len   = strlen($text);

        while ($byte < $len && $units < $target) {
            $b = ord($text[$byte]);
            if ($b < 0x80) {
                $byte += 1;
                $units += 1;
            } elseif (($b & 0xE0) === 0xC0) {
                $byte += 2;
                $units += 1;
            } elseif (($b & 0xF0) === 0xE0) {
                $byte += 3;
                $units += 1;
            } else {
                $byte += 4;
                $units += 2; // astral character = UTF-16 surrogate pair
            }
        }

        return $byte;
    }

    /**
     * True when the owner replies to the "Broadcast" prompt. This keeps the
     * flow button-based: tap Broadcast, then reply with the message.
     */
    private function isBroadcastPromptReply(): bool
    {
        if (! is_array($this->replyTo)) {
            return false;
        }

        $fromBot = ! empty($this->replyTo['from']['is_bot']);
        $prompt  = (string) ($this->replyTo['text'] ?? '');

        return $fromBot && stripos($prompt, 'broadcast') !== false;
    }

    /**
     * Owner replied to the "NEW BOT MESSAGE" forward: return that sender's Chat ID
     * so the owner can DM one specific user instead of broadcasting to everyone.
     */
    private function isOwnerSingleReplyChatId(): string
    {
        if (! is_array($this->replyTo)) {
            return '';
        }
        $fromBot = ! empty($this->replyTo['from']['is_bot']);
        $prompt  = (string) ($this->replyTo['text'] ?? '');
        if (! $fromBot || stripos($prompt, 'NEW BOT MESSAGE') === false) {
            return '';
        }
        if (preg_match('/Chat ID:<\/b>\s*<code>(\d{5,20})<\/code>/i', $prompt, $m)) {
            return $m[1];
        }
        if (preg_match('/\b(\d{5,20})\b/', $prompt, $m)) {
            return $m[1];
        }
        return '';
    }

    /** Send a private reply from the owner to exactly one Telegram Chat ID. */
    private function privateReplyToUser(string $targetChatId, string $message, array $entities = []): void
    {
        $message = trim($message);
        if ($message === '' || ! preg_match('/^\d{5,20}$/', $targetChatId)) {
            $this->reply('❌ Reply likho ya valid Chat ID do.');
            return;
        }
        $html = $entities !== [] ? $this->entitiesToHtml($this->rawText, $entities) : '';
        $res = $html !== ''
            ? $this->api->call('sendMessage', [
                'chat_id' => $targetChatId, 'text' => $html,
                'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
            ])
            : $this->api->sendMessage($targetChatId, $message);
        if (! empty($res['ok'])) {
            $this->reply('✅ Private reply bhej diya: <code>' . $this->h($targetChatId) . '</code>');
        } else {
            $this->reply('❌ Reply fail: ' . $this->h((string) ($res['description'] ?? 'Telegram error')));
        }
    }

    /**
     * Ask the user to reply with the key to delete (force_reply keeps the
     * input focused and the reply linked to this prompt).
     */
    private function promptKeyDelete(): void
    {
        $this->reply(
            "🗑 <b>KEY DELETE</b>\n\n"
            . 'Delete karne ki key neeche bhejo.',
            ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Key likho']]
        );
    }

    /**
     * True when the user replied to the "key delete" prompt with a key code.
     */
    private function isDeletePromptReply(): bool
    {
        if (! is_array($this->replyTo)) {
            return false;
        }

        $fromBot = ! empty($this->replyTo['from']['is_bot']);
        $prompt  = (string) ($this->replyTo['text'] ?? '');

        return $fromBot && stripos($prompt, 'key delete') !== false;
    }

    /**
     * Send one message to every linked private chat. Owner only.
     */
    private function broadcast(string $message, array $entities = []): void
    {
        if (! $this->isOwner()) {
            $this->reply('❌ Sirf owner broadcast kar sakta hai.');

            return;
        }

        $message = trim($message);
        if ($message === '') {
            $this->reply('📢 Broadcast ke liye message likho.');

            return;
        }

        // Broadcast exactly what the owner sent — no auto-appended links/footer.
        // Keep Telegram Premium emoji from the owner's message: convert the
        // entities once, then send HTML only when a custom emoji is present.
        // Without one, plain text is kept so '<' and '&' never break anything.
        $html       = $entities !== [] ? $this->entitiesToHtml($this->rawText, $entities) : '';
        $hasPremium = strpos($html, '<tg-emoji') !== false;

        $rows = $this->db->table('telegram_links')
            ->select('telegram_id')
            ->get()
            ->getResult();

        if (empty($rows)) {
            $this->reply('📢 Abhi koi linked user nahi hai.');

            return;
        }

        $sent    = 0;
        $failed  = 0;
        $cleaned = 0;
        $reasons = [];

        foreach ($rows as $row) {
            $chatId = (string) ($row->telegram_id ?? '');
            if ($chatId === '' || $chatId === (string) $this->ownerId) { continue; }
            $result = $this->api->call('sendMessage', $hasPremium ? [
                'chat_id'                  => $chatId,
                'text'                     => $html,
                'parse_mode'               => 'HTML',
                'disable_web_page_preview' => true,
            ] : [
                'chat_id'                  => $chatId,
                'text'                     => $message,
                'disable_web_page_preview' => true,
            ]);

            if (! empty($result['ok'])) {
                $sent++;
            } else {
                $failed++;
                $desc = trim((string) ($result['description'] ?? 'Telegram error'));
                // Dead / fake / blocked chats never recover — remove them so
                // the next broadcast does not keep failing on the same IDs.
                if (stripos($desc, 'chat not found') !== false
                    || stripos($desc, 'blocked by the user') !== false
                    || stripos($desc, 'user is deactivated') !== false
                    || stripos($desc, 'Forbidden') !== false) {
                    try {
                        $this->db->table('telegram_links')->where('telegram_id', $chatId)->delete();
                        $cleaned++;
                    } catch (\Throwable $e) { /* non-fatal */ }
                }
                if (! in_array($desc, $reasons, true)) { $reasons[] = $desc; }
            }

            // Telegram allows about 30 messages per second.
            usleep(50000);
        }

        $summary = "📢 <b>BROADCAST DONE</b>\n"
            . $this->divider . "\n"
            . '✅ Sent: <b>' . number_format($sent) . "</b>\n"
            . '❌ Failed: <b>' . number_format($failed) . '</b>';
        if ($cleaned > 0) {
            $summary .= "\n🗑️ Dead links removed: <b>" . number_format($cleaned) . '</b>';
        }
        if ($reasons !== []) {
            $summary .= "\n\n" . $this->h(implode("\n", array_slice($reasons, 0, 3)));
        }
        $this->reply($summary);
    }

    private function route(): void
    {
        $text = $this->text;
        if ($text === '') {
            return;
        }

        // Plain text: smart key requests and friendly shortcuts.
        if ($text[0] !== '/') {
            $this->naturalLanguage($text);

            return;
        }

        $parts = preg_split('/\s+/u', $text);
        $cmd   = strtolower((string) preg_replace('/@.*$/', '', $parts[0]));
        $args  = array_slice($parts, 1);

        switch ($cmd) {
            case '/start':
                if (! empty($args) && strtolower((string) $args[0]) === 'setup') {
                    $this->sendSetupVideo();
                } elseif (! empty($args)) {
                    $this->linkByCode((string) $args[0]);
                } else {
                    $this->help(true);
                }
                break;

            case '/help':
                $this->help(false);
                break;

            case '/prices':
                $this->prices();
                break;

            case '/link':
                if (! empty($args)) {
                    $this->linkByCode((string) $args[0]);
                } else {
                    $this->linkInfo();
                }
                break;

            case '/unlink':
                $this->unlink();
                break;

            case '/whoami':
                $this->whoami();
                break;

            case '/balance':
                $this->balance();
                break;

            case '/key':
                $this->generate($args);
                break;

            case '/mykeys':
                $this->myKeys($args);
                break;

            case '/reset':
                $this->resetKey($args);
                break;

            case '/delete':
                $this->deleteKey($args);
                break;

            case '/stats':
                $this->stats();
                break;

            case '/users':
                if (! $this->isOwner()) {
                    $this->reply('❌ Sirf owner kar sakta hai.');
                    break;
                }
                $this->linkedUsersList();
                break;

            case '/edit':
                $this->editMenu();
                break;

            case '/editreset':
                if (! $this->isOwner()) {
                    $this->reply('❌ Sirf owner text edit kar sakta hai.');
                    break;
                }
                $this->resetEditText((string) ($args[0] ?? ''));
                break;

            case '/broadcast':
                $this->broadcast(implode(' ', $args));
                break;

            case '/reply':
                if (! $this->isOwner()) {
                    $this->reply('❌ Sirf owner reply kar sakta hai.');
                    break;
                }
                $cmdText = trim((string) ($this->rawText ?? ''));
                if (preg_match('/^\/reply\s+(\d{5,20})\s+(.+)$/isu', $cmdText, $rm)) {
                    $this->privateReplyToUser($rm[1], trim($rm[2]), $this->entities);
                } else {
                    $this->reply('↩️ Use: <code>/reply CHAT_ID message</code>');
                }
                break;

            case '/unbanall':
                if (! $this->isOwner()) {
                    $this->reply('❌ Sirf owner kar sakta hai.');
                    break;
                }
                try {
                    $affected = $this->db->table('users')->where('status !=', 1)->update(['status' => 1]);
                    $this->reply('✅ <b>Saare banned users unban kar diye.</b> Count: <b>' . (int) $affected . '</b>');
                } catch (\Throwable $e) {
                    $this->reply('❌ Unban fail: ' . $this->h($e->getMessage()));
                }
                break;

            case '/unban':
                if (! $this->isOwner()) {
                    $this->reply('❌ Sirf owner kar sakta hai.');
                    break;
                }
                $targetUser = trim((string) ($args[0] ?? ''));
                if ($targetUser === '') {
                    $this->reply('↩️ Use: <code>/unban username</code> ya <code>/unbanall</code>');
                    break;
                }
                try {
                    $done = $this->db->table('users')->where('username', $targetUser)->update(['status' => 1]);
                    $this->reply($done ? '✅ <b>' . $this->h($targetUser) . '</b> unban ho gaya.' : '❌ User nahi mila.');
                } catch (\Throwable $e) {
                    $this->reply('❌ Unban fail: ' . $this->h($e->getMessage()));
                }
                break;

            default:
                $this->replyWithMenu($this->customText('unknown', '❓ Samajh nahi aaya. Neeche ke buttons use karo.'));
        }
    }

    // ------------------------------------------------------------------
    // Natural language
    // ------------------------------------------------------------------

    private function naturalLanguage(string $text): void
    {
        $lower = mb_strtolower($text);

        // Setup video: any message containing "setup" sends the demo video.
        if (preg_match('/^\s*setup\b/iu', $text)) {
            $this->sendSetupVideo();

            return;
        }

        // Basic help / knowledge: answer common questions instantly.
        if ($this->answerBasics($text, $lower)) {
            return;
        }

        // Owner-only broadcast controls.
        if ($this->isOwner()) {
            if (strpos($lower, '📢') !== false && stripos($lower, 'broadcast') !== false) {
                $this->reply(
                    "📢 <b>BROADCAST</b>\n\n"
                    . "Is message ka reply karke apna message bhejo.\n"
                    . "Wo sabhi linked users ko chala jayega.",
                    ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Broadcast message']]
                );

                return;
            }

            if (preg_match('/^(?:broadcast|bcast)\s+(.+)$/isu', $text, $match)) {
                $this->broadcast($match[1]);

                return;
            }

            if (preg_match('/\b(edit\s*text|text\s*edit|edit)\b/iu', $text)) {
                $this->editMenu();

                return;
            }
        }

        if (preg_match('/\b(help|menu|madad|commands?)\b/u', $lower)) {
            $this->help(false);

            return;
        }

        if (preg_match('/\b(owner|admin|contact|support|whatsapp)\b/u', $lower)) {
            $this->ownerContact();

            return;
        }

        if (preg_match('/\b(balance|bal|saldo|wallet|paisa|paise)\b/u', $lower)) {
            $this->balance();

            return;
        }

        if (preg_match('/\b(price|prices|rate|rates|plan|plans|pricing)\b/u', $lower)) {
            $this->prices();

            return;
        }

        if (preg_match('/\b(stats?|statistics|report)\b/u', $lower)) {
            $this->stats();

            return;
        }

        if (preg_match('/\b(my\s*keys?|meri\s*keys?|key\s*list)\b/u', $lower)) {
            $this->myKeys([]);

            return;
        }

        if (preg_match('/\b(link|connect)\b/u', $lower)) {
            $this->linkInfo();

            return;
        }

        $request = $this->parseKeyRequest($text);
        if ($request !== null) {
            $this->createKeys($request);

            return;
        }

        if (preg_match('/\b(key|keys|license|licence|chahiye|chaiye|nikal|banao|bana|generate|create)\b/iu', $text)) {
            $this->replyWithMenu(
                "🔑 <b>KEY CHAHIYE?</b>\n\n"
                . "Kitne din ka? Kitne logo ke liye?\n"
                . "Bas yahi likh do."
            );

            return;
        }

        $this->replyWithMenu("👋 Neeche ke buttons use karo.");
    }

    /**
     * Read duration, device count and key count from free text.
     *
     * @return array{hours:int,devices:int,count:int,game:string}|null
     */
    private function parseKeyRequest(string $text): ?array
    {
        $durationPattern = '/(\d+(?:\.\d+)?)\s*(minutes?|mins?|min|मिनट|hours?|hrs?|hr|h|ghant(?:a|e|o|on)?|घंटे?|days?|din(?:o|on)?|d|दिन|weeks?|w|haft(?:a|e|o|on)?|हफ्ते?|months?|mahin(?:a|e|o|on)?|महीने?|years?|saal|sal|साल)(?![a-z])/iu';

        if (! preg_match($durationPattern, $text, $match)) {
            return null;
        }

        $unitWord = mb_strtolower((string) $match[2]);
        $isMinute = in_array($unitWord, ['min', 'mins', 'minute', 'minutes', 'मिनट'], true);
        $hours = 0;
        $minutes = 0;
        if ($isMinute) {
            $minutes = max(1, (int) round((float) $match[1]));
        } else {
            $unit = $this->unitToHours($unitWord);
            if ($unit === null) {
                return null;
            }
            $hours = (int) round(((float) $match[1]) * $unit);
            if ($hours < 1) {
                return null;
            }
        }

        $devices = 1;
        if (preg_match('/(\d{1,4})\s*(devices?|phones?|mobiles?|logo|logon|log|users?|people|bande|banda|slots?|फोन|डिवाइस|लोग|यूजर)(?![a-z])/iu', $text, $deviceMatch)) {
            $devices = (int) $deviceMatch[1];
        }

        $count = 1;
        if (preg_match('/(\d{1,3})\s*(keys?|licen[cs]es?|license|कीज?|की)(?![a-z])/iu', $text, $countMatch)) {
            $count = (int) $countMatch[1];
        }

        return [
            'hours'   => $hours,
            'minutes' => $minutes,
            'devices' => $devices,
            'count'   => $count,
            'game'    => preg_match('/\b(bgmi|pubg)\b/iu', $text) ? 'PUBG' : 'PUBG',
        ];
    }

    private function isDurationWord(string $word): bool
    {
        return (bool) preg_match(
            '/^(minutes?|mins?|min|मिनट|hours?|hrs?|hr|h|ghant(?:a|e|o|on)?|घंटे?|days?|din(?:o|on)?|d|दिन|weeks?|w|haft(?:a|e|o|on)?|हफ्ते?|months?|mahin(?:a|e|o|on)?|महीने?|years?|saal|sal|साल)$/iu',
            trim($word)
        );
    }

    private function unitToHours(string $unit): ?int
    {
        $unit = mb_strtolower($unit);

        if (in_array($unit, ['hour', 'hours', 'hr', 'hrs', 'h', 'ghant', 'ghanta', 'ghante', 'ghanto', 'ghanton', 'घंटा', 'घंटे'], true)) {
            return 1;
        }

        if ($unit === 'd' || strpos($unit, 'day') === 0 || strpos($unit, 'din') === 0 || in_array($unit, ['दिन'], true)) {
            return 24;
        }

        if ($unit === 'w' || strpos($unit, 'week') === 0 || strpos($unit, 'haft') === 0 || strpos($unit, 'हफ्त') === 0 || strpos($unit, 'सप्ताह') === 0) {
            return 168;
        }

        if (strpos($unit, 'month') === 0 || strpos($unit, 'mahin') === 0 || strpos($unit, 'मही') === 0) {
            return 720;
        }

        if (strpos($unit, 'year') === 0 || in_array($unit, ['saal', 'sal', 'साल'], true)) {
            return 8760;
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Commands
    // ------------------------------------------------------------------

    private function help(bool $welcome = false): void
    {
        // The bot uses buttons; remove any old slash-command menu on /start.
        if ($welcome) {
            $this->api->deleteMyCommands();

            // Clear the old persistent reply keyboard once. The inline menu
            // below replaces it, so buttons stay on one message instead of
            // covering the bottom of every chat screen.
            $this->api->sendMessage($this->chatId, '🔄 Menu update ho gaya.', [
                'reply_markup' => ['remove_keyboard' => true],
            ]);
        }

        $custom = $this->customText($welcome ? 'welcome' : 'help', '');
        if ($custom !== '') {
            if ($welcome && stripos($custom, 'connect link') === false) {
                $bu = TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
                $custom .= "\n\n"
                    . '🔗 <b>Connect Link (tap to copy)</b>' . "\n"
                    . '<code>https://kamlesh-free-panel.onrender.com/connect</code>' . "\n\n"
                    . '🎁 <b>Referral Code (tap to copy)</b>' . "\n"
                    . '<code>@KAMLESHMODZZ</code>' . "\n\n"
                    . '🎬 <a href="https://t.me/' . $this->h($bu) . '?start=setup">Setup Video (tap to watch)</a>';
            }
            $this->replyWithMenu($custom);

            return;
        }

        $link = $this->getLink();
        $who  = $link && $link->username
            ? '✅ Linked account: <b>' . $this->h($link->username) . '</b>'
            : '🔗 Account link nahi hai. Panel me Telegram logo tap karo aur apna Chat ID daalo.';

        // Welcome the sender by their Telegram name; fall back to the linked
        // panel account so a wrong (owner) name is never shown.
        $displayName = $this->firstName;
        if ($displayName === '' && $link && ! empty($link->username)) {
            $displayName = (string) $link->username;
        }

        $heading = $welcome
            ? '👋 Welcome' . ($displayName !== '' ? ', ' . $this->h($displayName) : '') . '!'
            : '❓ Madad';

        $botUser = TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
        $connect = 'https://kamlesh-free-panel.onrender.com/connect';
        $setup   = 'https://t.me/' . $botUser . '?start=setup';

        $tgLine = $this->fromUsername !== ''
            ? '🧑‍💻 Telegram: <b>@' . $this->h($this->fromUsername) . "</b>\n"
            : '';

        $text = $heading . "\n\n"
            . 'Aapka Chat ID: <code>' . $this->h($this->telegramId) . "</code>\n"
            . $tgLine
            . $who . "\n\n"
            . '🔗 <a href="https://kamlesh-free-panel.onrender.com">PANNEL LINK</a>' . "\n\n"
            . '🔗 <b>Connect Link (tap to copy)</b>' . "\n"
            . '<code>' . $this->h($connect) . '</code>' . "\n\n"
            . '🎁 <b>Referral Code (tap to copy)</b>' . "\n"
            . '<code>@KAMLESHMODZZ</code>' . "\n\n"
            . '🎬 <a href="' . $this->h($setup) . '">Setup Video (tap to watch)</a>';

        $this->replyWithMenu($text);
    }

    /**
     * Send the setup video. Source is read from the km_bot_texts slot
     * 'setup_video' (a Telegram file_id or a public URL), so it can be set
     * from the panel without changing code.
     */
    private function sendSetupVideo(): void
    {
        $video = TelegramApi::envValue('SETUP_VIDEO', '');
        if ($video === '') {
            try {
                $row = $this->db->table('km_bot_texts')->select('html')
                    ->where('slot', 'setup_video')->get()->getRow();
                if ($row && trim((string) $row->html) !== '') {
                    $video = trim((string) $row->html);
                }
            } catch (\Throwable $e) { /* fallback below */ }
        }

        if ($video === '') {
            $this->reply('🎬 Setup video abhi upload kiya jayega — thoda intezaar karein.');

            return;
        }

        try {
            $res = $this->api->sendVideo(
                $this->chatId,
                $video,
                "🎬 <b>SETUP VIDEO</b>\n\nKAMLESH VIP PANEL setup step-by-step."
            );
            if (empty($res['ok'])) {
                $this->reply('❌ Video bhejne me dikkat aayi. Owner se contact karein.');
            }
        } catch (\Throwable $e) {
            log_message('error', 'Telegram setup video failed: {message}', ['message' => $e->getMessage()]);
            $this->reply('❌ Video abhi available nahi hai.');
        }
    }

    private function prices(): void
    {
        $custom = $this->customText('prices', '');
        if ($custom !== '') {
            $this->replyWithMenu($custom);

            return;
        }

        $lines = [
            "💵 <b>PRICE LIST</b>",
            '<i>Price per device. Devices × keys multiply the total.</i>',
            $this->divider,
            '⏱ <b>1 Hour</b> — ₹20',
            '⏱ <b>6 Hours</b> — ₹60',
            '⏱ <b>12 Hours</b> — ₹120',
            '📅 <b>1 Day</b> — ₹150',
            '📅 <b>3 Days</b> — ₹400',
            '📅 <b>7 Days</b> — ₹800',
            '🗓 <b>30 Days</b> — ₹1,500',
            '🗓 <b>60 Days</b> — ₹2,500',
            $this->divider,
            '✨ Kisi bhi din ke liye key ban sakti hai.',
            '👑 <b>Owner:</b> @KAMLESHMODZZ',
        ];

        $this->replyWithMenu(implode("\n", $lines));
    }

    private function ownerContact(): void
    {
        $custom = $this->customText('owner', '');
        if ($custom !== '') {
            $this->replyWithMenu($custom);

            return;
        }

        $this->replyWithMenu(
            "👑 <b>KAMLESH VIP PANEL</b>\n\n"
            . $this->divider . "\n"
            . "📞 <b>Owner:</b> @KAMLESHMODZZ\n"
            . "💬 Support, balance recharge aur custom plans ke liye message karo.\n\n"
            . "⚡ <b>Fast &amp; Secure</b>"
        );
    }

    private function linkInfo(): void
    {
        $botUsername = TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
        $link        = $this->getLink();

        $lines = [
            '🔗 <b>ACCOUNT LINK</b>',
            '',
            'Aapka Chat ID: <code>' . $this->h($this->telegramId) . '</code>',
            '',
        ];

        if ($link && ! empty($link->username)) {
            $lines[] = '✅ Linked: <b>' . $this->h($link->username) . '</b>';
        } else {
            $lines[] = 'Panel me Telegram logo tap karke ye Chat ID daal do.';
        }

        $lines[] = '';
        $lines[] = 'Bot: @' . $this->h($botUsername);
        $lines[] = '👑 @KAMLESHMODZZ';

        $this->replyWithMenu(implode("\n", $lines));
    }

    /**
     * Link this chat to a panel account using a one-time code from the panel.
     * The panel opens t.me/<bot>?start=CODE so the user only taps Start.
     */
    private function linkByCode(string $code): void
    {
        $code = strtoupper(trim($code));

        if (! preg_match('/^[A-Z0-9]{4,12}$/', $code)) {
            $this->reply("❌ Link code galat hai.\n\nPanel me Telegram logo tap karke dobara try karo.");

            return;
        }

        $row = $this->db->table('telegram_link_codes')->where('code', $code)->get()->getRow();
        if (! $row || empty($row->expires_at) || strtotime((string) $row->expires_at) <= time()) {
            if ($row) {
                $this->db->table('telegram_link_codes')->where('code', $code)->delete();
            }
            $this->reply("❌ Code expire ho gaya.\n\nPanel me Telegram logo tap karke naya code banao.");

            return;
        }

        $user = $this->db->table('users')->where('id_users', (int) $row->id_users)->get()->getRow();
        if (! $user || (int) $user->status !== 1) {
            $this->db->table('telegram_link_codes')->where('code', $code)->delete();
            $this->reply('❌ Ye account active nahi hai.');

            return;
        }

        $now = date('Y-m-d H:i:s');
        $db  = $this->db;

        $db->transBegin();

        try {
            $db->table('telegram_links')->where('telegram_id', $this->telegramId)->delete();
            $db->table('telegram_links')->where('id_users', (int) $user->id_users)->delete();

            $db->table('telegram_links')->insert([
                'telegram_id'  => $this->telegramId,
                'id_users'     => (int) $user->id_users,
                'username'     => (string) $user->username,
                'tg_username'  => ltrim((string) ($this->fromUsername ?? ''), '@'),
                'linked_at'    => $now,
                'fail_count'   => 0,
                'last_fail_at' => null,
                'last_text'    => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            $db->table('telegram_link_codes')->where('id_users', (int) $user->id_users)->delete();

            if (! $db->transStatus()) {
                throw new \RuntimeException('Telegram link transaction failed');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Telegram link failed: {message}', ['message' => $e->getMessage()]);
            $this->reply('❌ Link save nahi hua. Panel se dobara try karo.');

            return;
        }

        $this->replyWithMenu(
            "✅ <b>ACCOUNT LINKED</b>\n\n"
            . '👤 ' . $this->h($user->username) . "\n\n"
            . "Ab seedha likho: <i>1 din ka key 10 logo ke liye</i>\n"
            . "Ya neeche ke buttons use karo."
        );
    }

    private function unlink(): void
    {
        $link = $this->getLink();
        if (! $link) {
            $this->reply('No account is linked.');

            return;
        }

        $this->db->table('telegram_links')->where('telegram_id', $this->telegramId)->delete();
        $this->reply("✅ Account unlinked.\n\nPanel me Telegram logo tap karke apna Chat ID dobara link karo.");
    }

    private function whoami(): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $link = $this->getLink();
        $text = "👤 <b>LINKED ACCOUNT</b>\n"
            . $this->divider . "\n"
            . "👤 " . $this->h($user->username) . "\n"
            . "🏅 Level: " . $this->levelName((int) $user->level) . "\n"
            . "🆔 Telegram ID: <code>" . $this->h($this->telegramId) . "</code>\n"
            . "🔗 Linked: " . $this->dateLabel($link->linked_at ?? null);

        $this->replyWithMenu($text);
    }

    private function balance(): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $keyCount = $this->db->table('keys_code')->where('registrator', $user->username)->countAllResults();

        $text = "💰 <b>ACCOUNT</b>\n"
            . $this->divider . "\n"
            . "👤 " . $this->h($user->username) . " (" . $this->levelName((int) $user->level) . ")\n"
            . "💵 Balance: " . $this->saldoLabel((int) $user->saldo) . "\n"
            . "📅 Expires: " . $this->dateLabel($user->expiration_date) . "\n"
            . "🔑 Keys: " . number_format($keyCount) . "\n"
            . $this->divider . "\n"
            . "👑 @KAMLESHMODZZ";

        $this->replyWithMenu($text);
    }

    private function generate(array $args): void
    {
        $text = implode(' ', $args);
        $game = preg_match('/\b(bgmi|pubg)\b/iu', $text) ? 'PUBG' : 'PUBG';

        // Free-form text after /key: /key 1 din 10 logo or /key 7d 5 2
        $request = $this->parseKeyRequest($text);
        if ($request !== null) {
            $request['game'] = $game;

            // Bare numbers after a duration token are devices / key count:
            // /key 7d 5 2 => 7 days, 5 devices, 2 keys.
            $bare = [];
            foreach ($args as $index => $arg) {
                if (! is_numeric($arg)) {
                    continue;
                }

                $next = (string) ($args[$index + 1] ?? '');
                if ($next !== '' && $this->isDurationWord($next)) {
                    continue;
                }

                $bare[] = (int) $arg;
            }

            if (! empty($bare)) {
                $request['devices'] = $bare[0];
                if (isset($bare[1])) {
                    $request['count'] = $bare[1];
                }
            }

            $this->createKeys($request);

            return;
        }

        $numbers = [];
        $unknown = [];

        foreach ($args as $arg) {
            if (is_numeric($arg)) {
                $numbers[] = (int) $arg;

                continue;
            }

            $candidate = strtoupper($arg);
            if ($candidate === 'BGMI') {
                $candidate = 'PUBG';
            }
            if (in_array($candidate, $this->games, true)) {
                continue;
            }

            $unknown[] = $arg;
        }

        if ($unknown || count($numbers) < 1 || count($numbers) > 3) {
            $this->reply(
                "📝 <b>KEY BANAO</b>\n\n"
                . "Kitne din ka? Kitne logo ke liye?\n"
                . "Bas yahi likh do."
            );

            return;
        }

        $this->createKeys([
            'hours'   => $numbers[0],
            'devices' => $numbers[1] ?? 1,
            'count'   => $numbers[2] ?? 1,
            'game'    => $game,
        ]);
    }

    /**
     * Validate, charge and create one or more keys.
     *
     * @param array{hours:int,devices:int,count:int,game:string} $request
     */
    private function createKeys(array $request): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $hours   = (int) ($request['hours'] ?? 0);
        $minutes = (int) ($request['minutes'] ?? 0);
        $devices = (int) ($request['devices'] ?? 1);
        $count   = (int) ($request['count'] ?? 1);
        $game    = (string) ($request['game'] ?? 'PUBG');

        if ($game === 'BGMI') {
            $game = 'PUBG';
        }

        // No cap on duration (hours/days/minutes), devices, or key count.
        if ($hours < 1 && $minutes < 1) {
            $this->reply('⏱ Kitne din ka key chahiye?');

            return;
        }

        if ($devices < 1) {
            $devices = 1;
        }

        if ($count < 1) {
            $count = 1;
        }

        $perUnitPrice = $minutes > 0 ? (int) ($this->prices[1] ?? 20) : $this->priceFor($hours);
        $unitPrice  = $perUnitPrice * $devices;
        $totalPrice = $unitPrice * $count;
        $unlimited  = (int) $user->saldo >= 2000000000;

        if (! $unlimited && (int) $user->saldo < $totalPrice) {
            $this->reply(
                "❌ <b>INSUFFICIENT BALANCE</b>\n"
                . $this->divider . "\n"
                . "💸 Needed: ₹" . number_format($totalPrice) . "\n"
                . "💵 Available: ₹" . number_format((int) $user->saldo) . "\n"
                . $this->divider . "\n"
                . "👑 Recharge: @KAMLESHMODZZ"
            );

            return;
        }

        $now   = date('Y-m-d H:i:s');
        $keys  = [];
        $db    = $this->db;

        $db->transBegin();

        try {
            if (! $unlimited) {
                // Atomic deduction protects against two commands racing.
                $db->query(
                    'UPDATE users SET saldo = saldo - ? WHERE id_users = ? AND saldo >= ?',
                    [$totalPrice, (int) $user->id_users, $totalPrice]
                );

                if ($db->affectedRows() < 1) {
                    $db->transRollback();
                    $this->reply('❌ Insufficient balance.');

                    return;
                }
            }

            // Minute keys start their timer at generation (same IST clock as Connect).
            $expiredDate = $minutes > 0
                ? \CodeIgniter\I18n\Time::now()->addMinutes($minutes)->toDateTimeString()
                : null;

            for ($i = 0; $i < $count; $i++) {
                $license = $this->uniqueKey((string) $user->username);

                $inserted = $db->table('keys_code')->insert([
                    'game'         => $game,
                    'user_key'     => $license,
                    'duration'     => $hours,
                    'expired_date' => $expiredDate,
                    'max_devices'  => $devices,
                    'devices'      => null,
                    'status'       => 1,
                    'registrator'  => $user->username,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);

                if (! $inserted) {
                    throw new \RuntimeException('Could not insert key');
                }

                $id = (int) $db->insertID();

                $db->table('history')->insert([
                    'keys_id'    => $id,
                    'user_do'    => $user->username,
                    'info'       => $game . '|' . substr($license, 0, 5) . '|' . $hours . '|' . $devices,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $keys[] = $license;
            }

            if (! $db->transStatus()) {
                throw new \RuntimeException('Transaction failed');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Telegram key generation failed: {message}', ['message' => $e->getMessage()]);
            $this->reply('❌ Key generation failed. Nothing was charged. Please try again.');

            return;
        }

        $fresh    = $db->table('users')->where('id_users', (int) $user->id_users)->get()->getRow();
        $newSaldo = $fresh ? (int) $fresh->saldo : (int) $user->saldo;

        $this->reply($this->keyResultMessage($keys, $game, $hours, $devices, $totalPrice, $newSaldo, $unlimited));
    }

    private function keyResultMessage(array $keys, string $game, int $hours, int $devices, int $cost, int $balance, bool $unlimited): string
    {
        $count = count($keys);
        $lines = [
            $this->divider,
            $count === 1 ? '✅ <b>KEY GENERATED SUCCESSFULLY</b>' : '✅ <b>' . $count . ' KEYS GENERATED</b>',
            $this->divider,
            '🎮 <b>Game:</b> ' . ($game === 'PUBG' ? 'BGMI' : $game),
            '⏱ <b>Duration:</b> ' . $this->durationLabel($hours),
            '📱 <b>Limit:</b> ' . $devices . ' Device' . ($devices > 1 ? 's' : ''),
            '',
            '🔑 <b>License Key' . ($count > 1 ? 's' : '') . ':</b>',
        ];

        foreach ($keys as $index => $key) {
            // One key per line. Telegram lets users tap the code to copy.
            $lines[] = ($count > 1 ? ($index + 1) . '. ' : '') . '<code>' . $this->h($key) . '</code>';
        }

        $lines[] = '<i>👆 Tap a key to copy</i>';
        $lines[] = $this->divider;
        $lines[] = '💸 <b>Cost:</b> ₹' . number_format($cost);
        $lines[] = '💰 <b>Remaining Balance:</b> ' . ($unlimited ? 'Unlimited' : '₹' . number_format($balance));
        $lines[] = $this->divider;
        $lines[] = '📲 <i>Timer starts on the first device connect.</i>';

        return implode("\n", $lines);
    }

    private function myKeys(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $owner  = (int) $user->level === 1;
        $global = $owner && isset($args[0]) && strtolower($args[0]) === 'all';

        $builder = $this->db->table('keys_code')
            ->select('user_key, game, duration, expired_date, max_devices, devices, status, registrator, created_at')
            ->orderBy('id_keys', 'DESC')
            ->limit(10);

        if (! $global) {
            $builder->where('registrator', $user->username);
        }

        $rows = $builder->get()->getResult();

        $countBuilder = $this->db->table('keys_code');
        if (! $global) {
            $countBuilder->where('registrator', $user->username);
        }
        $total = $countBuilder->countAllResults();

        if (empty($rows)) {
            $this->replyWithMenu("🔑 Abhi koi key nahi hai.\n\n🔑 Key banao button dabao.");

            return;
        }

        // Show only the latest 15 keys in the decorated card style.
        $lines = [
            '╔═════════════════════╗',
            '🔑 MY LATEST KEYS' . ($global ? ' (ALL USERS)' : ''),
            '╚═════════════════════╝',
            '',
            '💎 TOTAL KEYS: ' . number_format($total),
            '🟢 STATUS: ACTIVE',
            '━━━━━━━━━━━━━━━━━━━━━━━━',
            '',
            '🔐 KEY DETAILS',
            '',
        ];

        foreach ($rows as $row) {
            $used   = $row->devices ? count(array_filter(explode(',', (string) $row->devices))) : 0;
            $max    = (int) $row->max_devices;
            $status = (int) $row->status === 1 ? '🟢' : '🔴';
            $who    = $global ? ' • ' . $this->h($row->registrator) : '';

            $lines[] = $status . ' "<code>' . $this->h($row->user_key) . '</code>"';
            $lines[] = '⏳ ' . $this->durationLabel((int) $row->duration)
                . '  •  📱 ' . $used . '/' . $max . ' Devices' . $who;
            $lines[] = empty($row->expired_date)
                ? '⚪ Not Started'
                : '🕒 ' . $this->dateLabel($row->expired_date);
            $lines[] = '';
        }

        $lines[] = '━━━━━━━━━━━━━━━━━━━━━━━━';
        $lines[] = '⚡ POWERED BY SRCWALA1';
        $lines[] = '╚═══════════════════════╝';

        $this->reply(implode("\n", $lines), [
            'reply_markup' => [
                'inline_keyboard' => [
                    [['text' => '🗑️ Key Delete', 'callback_data' => 'deletekey']],
                ],
            ],
        ]);
    }

    private function resetKey(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $keyCode = trim((string) ($args[0] ?? ''));
        if ($keyCode === '') {
            $this->reply('Key bhejo jise reset karna hai.');

            return;
        }

        $key = $this->findKey($keyCode);
        if (! $key) {
            $this->reply('❌ Key not found.');

            return;
        }

        if ((int) $user->level !== 1 && $key->registrator !== $user->username) {
            $this->reply('❌ You can only reset your own keys.');

            return;
        }

        if (empty($key->devices) && empty($key->expired_date)) {
            $this->reply('ℹ️ This key is already unused (no devices, timer not started).');

            return;
        }

        $this->db->table('keys_code')->where('id_keys', (int) $key->id_keys)->update([
            'devices'      => null,
            'expired_date' => null,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->reply(
            "✅ <b>KEY RESET</b>\n"
            . $this->divider . "\n"
            . "<code>" . $this->h($key->user_key) . "</code>\n\n"
            . "Phone slots cleared. Timer will restart on the next connect."
        );
    }

    private function deleteKey(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $keyCode = trim((string) ($args[0] ?? ''));
        if ($keyCode === '') {
            $this->reply('Key bhejo jise delete karna hai.');

            return;
        }

        $key = $this->findKey($keyCode);
        if (! $key) {
            $this->reply('❌ Key not found.');

            return;
        }

        if (! $this->isOwner()) {
            $this->reply('❌ Sirf owner key delete kar sakta hai.');

            return;
        }

        $this->db->table('keys_code')->where('id_keys', (int) $key->id_keys)->delete();

        $this->reply(
            "🗑 <b>KEY DELETED</b>\n"
            . $this->divider . "\n"
            . "<code>" . $this->h($key->user_key) . '</code>'
        );
    }

    /**
     * Owner-only: complete list of linked users with Telegram Chat ID + username.
     */
    private function linkedUsersList(): void
    {
        try {
            $rows = $this->db->query(
                "SELECT tl.telegram_id, tl.id_users, tl.username AS link_username, tl.tg_username,
                        u.username AS panel_username
                 FROM telegram_links tl
                 LEFT JOIN users u ON u.id_users = tl.id_users
                 ORDER BY COALESCE(tl.id_users, 0) ASC, tl.telegram_id ASC"
            )->getResultArray();
        } catch (\Throwable $e) {
            $this->reply('❌ Users list load nahi ho saka: ' . $this->h($e->getMessage()));

            return;
        }

        $total = count($rows);
        if ($total === 0) {
            $this->reply("👥 <b>ALL USERS (0)</b>\n━━━━━━━━━━━━━━━━━━━━\nKoi linked user nahi hai.");

            return;
        }

        $header = '👥 <b>ALL USERS (' . $total . ')</b>' . "\n" . '━━━━━━━━━━━━━━━━━━━━';
        $chunks = [];
        $current = $header;
        $no = 1;
        foreach ($rows as $r) {
            $chatId = (string) ($r['telegram_id'] ?? '');
            $name   = (string) ($r['panel_username'] ?? '') ?: (string) ($r['link_username'] ?? '');
            $handle = ltrim(trim((string) ($r['tg_username'] ?? '')), '@');
            if ($name === '' && $handle === '') {
                $name = 'User #' . (string) ($r['id_users'] ?? '?');
            }
            $line = "\n" . $no . '. <code>' . $this->h($chatId) . '</code> — <b>' . $this->h($name) . '</b>'
                . ($handle !== '' ? ' (@' . $this->h($handle) . ')' : '');
            if (strlen($current . $line) > 3800) {
                $chunks[] = $current;
                $current  = '👥 <b>ALL USERS (' . $total . ') — cont.</b>' . "\n" . '━━━━━━━━━━━━━━━━━━━━' . $line;
            } else {
                $current .= $line;
            }
            $no++;
        }
        $chunks[] = $current;
        foreach ($chunks as $chunk) {
            $this->reply($chunk);
        }
    }

    private function stats(): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $now      = date('Y-m-d H:i:s');
        $today    = date('Y-m-d 00:00:00');
        $level    = (int) $user->level;

        $users = (int) $this->db->table('users')->countAllResults();
        $keys  = (int) $this->db->table('keys_code')->countAllResults();

        $used = $this->db->query(
            'SELECT COUNT(*) AS c FROM keys_code WHERE devices IS NOT NULL AND devices <> ?',
            ['']
        )->getRow();
        $used = (int) ($used->c ?? 0);

        $expired = $this->db->query(
            'SELECT COUNT(*) AS c FROM keys_code WHERE expired_date IS NOT NULL AND expired_date < ?',
            [$now]
        )->getRow();
        $expired = (int) ($expired->c ?? 0);

        $todayCount = $this->db->query(
            'SELECT COUNT(*) AS c FROM keys_code WHERE created_at >= ?',
            [$today]
        )->getRow();
        $todayCount = (int) ($todayCount->c ?? 0);

        $maintenance = $this->db->table('onoff')->where('id', 1)->get()->getRow();

        $text = "📊 <b>PANEL STATISTICS</b>\n"
            . $this->divider . "\n"
            . '👥 Users: <b>' . number_format($users) . "</b>\n"
            . '🔑 Keys: <b>' . number_format($keys) . "</b>\n"
            . '📱 Used keys: <b>' . number_format($used) . "</b>\n"
            . '⏳ Expired: <b>' . number_format($expired) . "</b>\n"
            . '🆕 Today: <b>' . number_format($todayCount) . "</b>\n"
            . '🛠 Maintenance: <b>' . (($maintenance->status ?? 'off') === 'on' ? 'ON' : 'OFF') . '</b>';

        if ($level !== 1) {
            $myKeys = (int) $this->db->table('keys_code')->where('registrator', $user->username)->countAllResults();
            $myUsedRow = $this->db->query(
                'SELECT COUNT(*) AS c FROM keys_code WHERE registrator = ? AND devices IS NOT NULL AND devices <> ?',
                [$user->username, '']
            )->getRow();

            $text .= "\n" . $this->divider . "\n"
                . "👤 <b>YOUR ACCOUNT</b>\n"
                . '🔑 Your keys: <b>' . number_format($myKeys) . '</b> (' . number_format((int) ($myUsedRow->c ?? 0)) . " used)\n"
                . '💰 Balance: ' . $this->saldoLabel((int) $user->saldo);
        }

        $text .= "\n" . $this->divider . "\n👑 @KAMLESHMODZZ";

        $this->reply($text);
    }

    // ------------------------------------------------------------------
    // Pricing
    // ------------------------------------------------------------------

    /**
     * Price for one device for any duration in hours.
     *
     * Standard packs use the published price. Anything in between is
     * interpolated between the nearest packs, so "10 din" or "45 din" work.
     */
    private function priceFor(int $hours): int
    {
        if (isset($this->prices[$hours])) {
            return $this->prices[$hours];
        }

        $anchors = array_keys($this->prices);
        sort($anchors);

        $last = (int) end($anchors);

        if ($hours > $last) {
            $price = $this->prices[$last] * ($hours / $last);
        } else {
            $lower = (int) $anchors[0];
            $upper = $last;

            foreach ($anchors as $anchor) {
                if ($anchor <= $hours) {
                    $lower = (int) $anchor;
                } else {
                    $upper = (int) $anchor;
                    break;
                }
            }

            $lowPrice  = $this->prices[$lower];
            $highPrice = $this->prices[$upper];
            $price     = $lowPrice + ($hours - $lower) * ($highPrice - $lowPrice) / max(1, $upper - $lower);
        }

        return max(10, (int) (round($price / 10) * 10));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function getLink()
    {
        return $this->db->table('telegram_links')
            ->where('telegram_id', $this->telegramId)
            ->get()
            ->getRow();
    }

    private function requireUser()
    {
        $link = $this->getLink();
        if (! $link || empty($link->id_users)) {
            $this->reply(
                "🔗 <b>ACCOUNT LINK NAHI HAI</b>\n\n"
                . "Panel me Telegram logo tap karke Chat ID daalo.\n\n"
                . "👑 @KAMLESHMODZZ"
            );

            return null;
        }

        $user = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
        if (! $user) {
            $this->reply('❌ Linked account ab nahi hai. Panel se dobara link karo.');

            return null;
        }

        if ((int) $user->status !== 1) {
            $this->reply('❌ This account is blocked.');

            return null;
        }

        if (empty($user->expiration_date) || strtotime((string) $user->expiration_date) <= time()) {
            $this->reply('❌ This account is expired. Please renew it first.');

            return null;
        }

        return $user;
    }

    private function findKey(string $keyCode)
    {
        return $this->db->table('keys_code')->where('user_key', $keyCode)->get()->getRow();
    }

    private function touchCommand(string $text): bool
    {
        $link = $this->getLink();
        if (! $link) {
            return true;
        }

        $lastAt = $link->last_command_at ? strtotime((string) $link->last_command_at) : 0;
        $last   = (string) ($link->last_text ?? '');
        $now    = date('Y-m-d H:i:s');

        // Telegram retries webhooks and users double-tap buttons. Drop the exact
        // same command when it repeats within 2 seconds so keys are never
        // generated (and charged) twice.
        if ($text === $last && $lastAt > time() - 2) {
            return false;
        }

        $this->db->table('telegram_links')->where('telegram_id', $this->telegramId)->update([
            'last_command_at' => $now,
            'last_text'       => mb_substr($text, 0, 64),
        ]);

        return true;
    }

    private function uniqueKey(string $username): string
    {
        for ($i = 0; $i < 8; $i++) {
            $candidate = $username . 'x' . random_string('alnum', 15);
            $exists    = $this->db->table('keys_code')->where('user_key', $candidate)->countAllResults();
            if (! $exists) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Could not create a unique key');
    }

    private function ensureSchema(): void
    {
        if ($this->schemaReady) {
            return;
        }

        telegram_ensure_schema($this->db);
        $this->schemaReady = true;
    }

    private function reply(string $text, array $extra = []): void
    {
        if ($this->chatId === null) {
            return;
        }

        if (mb_strlen($text) > 4000) {
            $text = mb_substr($text, 0, 3990) . "\n…";
        }

        $this->api->sendMessage($this->chatId, $text, $extra);
    }

    /**
     * Send a reply with the main menu keyboard attached.
     * No pinning: every reply already carries the menu, so a pinned copy is
     * redundant and would leave a stale menu on top of the chat.
     */
    private function replyWithMenu(string $text): void
    {
        $this->reply($text, $this->keyboard());
    }

    private function keyboard(): array
    {
        $green = ['style' => 'success']; // green
        $blue  = ['style' => 'primary']; // blue

        $rows = [
            [
                array_merge(['text' => '🔑 Key banao', 'callback_data' => 'key'], $green),
                array_merge(['text' => '📋 Meri Keys', 'callback_data' => 'mykeys'], $green),
            ],
            [
                array_merge(['text' => '💰 Balance', 'callback_data' => 'balance'], $blue),
                array_merge(['text' => '💵 Rate List', 'callback_data' => 'prices'], $blue),
            ],
            [
                array_merge(['text' => '👑 Owner', 'callback_data' => 'owner'], $blue),
                array_merge(['text' => '❓ Help', 'callback_data' => 'help'], $blue),
            ],
        ];

        if ($this->isOwner()) {
            $rows[] = [
                array_merge(['text' => '📢 Broadcast', 'callback_data' => 'broadcast'], $green),
                array_merge(['text' => '✏️ Edit text', 'callback_data' => 'edit'], $blue),
            ];
        }

        return [
            'reply_markup' => [
                'inline_keyboard' => $rows,
            ],
        ];
    }

    private function durationLabel(int $hours): string
    {
        if (isset($this->durations[$hours])) {
            return $this->durations[$hours];
        }

        if ($hours <= 0) {
            return 'Unknown';
        }

        if ($hours >= 24 && $hours % 24 === 0) {
            $days = (int) ($hours / 24);

            return $days . ' Day' . ($days > 1 ? 's' : '');
        }

        if ($hours > 24) {
            $days = (int) floor($hours / 24);
            $rest = $hours % 24;

            return $days . ' Day' . ($days > 1 ? 's' : '') . ' ' . $rest . ' Hour' . ($rest > 1 ? 's' : '');
        }

        return $hours . ' Hour' . ($hours > 1 ? 's' : '');
    }

    private function levelName(int $level): string
    {
        switch ($level) {
            case 1:
                return 'Owner';
            case 2:
                return 'Admin';
            case 3:
                return 'Reseller';
            default:
                return 'Unknown';
        }
    }

    private function saldoLabel(int $saldo): string
    {
        return $saldo >= 2000000000 ? 'Unlimited' : '₹' . number_format($saldo);
    }

    private function dateLabel($value): string
    {
        if (empty($value)) {
            return '—';
        }

        $timestamp = strtotime((string) $value);
        if ($timestamp === false) {
            return '—';
        }

        return date('d M Y, h:i A', $timestamp);
    }

    private function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
