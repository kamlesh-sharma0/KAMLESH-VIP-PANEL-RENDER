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
        $this->api = $api ?: new TelegramApi();
        $this->db  = db_connect();
    }

    public function handle(array $update): void
    {
        $message = $update['message'] ?? null;
        if (! is_array($message)) {
            return;
        }

        $chat = $message['chat'] ?? [];
        $from = $message['from'] ?? [];

        // Keep account credentials out of groups. Private chats only.
        if (($chat['type'] ?? '') !== 'private' || ! empty($from['is_bot'])) {
            return;
        }

        $this->telegramId = (string) ($from['id'] ?? '');
        $this->chatId     = $chat['id'] ?? $this->telegramId;
        $this->text       = trim((string) ($message['text'] ?? ''));

        if ($this->telegramId === '' || $this->text === '') {
            return;
        }

        $allowed = TelegramApi::envValue('TELEGRAM_ALLOWED_IDS');
        if ($allowed !== '') {
            $ids = array_map('trim', explode(',', $allowed));
            if (! in_array($this->telegramId, $ids, true)) {
                $this->reply('⛔ This bot is private.');

                return;
            }
        }

        try {
            $this->ensureSchema();
            if (! $this->touchCommand($this->text)) {
                return;
            }
            $this->route();
        } catch (\Throwable $e) {
            log_message('error', 'Telegram bot error: {message}', ['message' => $e->getMessage()]);
            $this->reply('⚠️ Something went wrong. Please try again in a moment.');
        }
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
                if (! empty($args)) {
                    $this->link($args);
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
                $this->link($args);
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

            default:
                $this->reply(
                    "❓ <b>Unknown command</b>\n\n"
                    . "Use /help or simply type what you need.\n"
                    . "Example: <i>1 din ka key 10 logo ke liye</i>"
                );
        }
    }

    // ------------------------------------------------------------------
    // Natural language
    // ------------------------------------------------------------------

    private function naturalLanguage(string $text): void
    {
        $lower = mb_strtolower($text);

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
            $this->link([]);

            return;
        }

        $request = $this->parseKeyRequest($text);
        if ($request !== null) {
            $this->createKeys($request);

            return;
        }

        if (preg_match('/\b(key|keys|license|licence|chahiye|chaiye|nikal|banao|bana|generate|create)\b/iu', $text)) {
            $this->reply(
                "🔑 <b>KEY REQUEST</b>\n\n"
                . "Bas ye do cheezein bata do:\n"
                . "• Kitne din ka? (1 din, 7 din, 30 din...)\n"
                . "• Kitne logo / devices ke liye?\n\n"
                . "Example:\n<code>1 din ka key 10 logo ke liye</code>\n\n"
                . "Ya command: <code>/key 24 10</code>"
            );

            return;
        }

        $this->reply(
            "👋 <b>Main aapki kaise madad kar sakta hoon?</b>\n\n"
            . "Type: <i>1 din ka key 5 logo ke liye</i>\n"
            . "Ya /help bhejo."
        );
    }

    /**
     * Read duration, device count and key count from free text.
     *
     * @return array{hours:int,devices:int,count:int,game:string}|null
     */
    private function parseKeyRequest(string $text): ?array
    {
        $durationPattern = '/(\d+(?:\.\d+)?)\s*(hours?|hrs?|hr|h|ghant(?:a|e|o|on)?|घंटे?|days?|din(?:o|on)?|d|दिन|weeks?|w|haft(?:a|e|o|on)?|हफ्ते?|months?|mahin(?:a|e|o|on)?|महीने?|years?|saal|sal|साल)(?![a-z])/iu';

        if (! preg_match($durationPattern, $text, $match)) {
            return null;
        }

        $unit = $this->unitToHours((string) $match[2]);
        if ($unit === null) {
            return null;
        }

        $hours = (int) round(((float) $match[1]) * $unit);
        if ($hours < 1) {
            return null;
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
            'devices' => $devices,
            'count'   => $count,
            'game'    => preg_match('/\b(bgmi|pubg)\b/iu', $text) ? 'PUBG' : 'PUBG',
        ];
    }

    private function isDurationWord(string $word): bool
    {
        return (bool) preg_match(
            '/^(hours?|hrs?|hr|h|ghant(?:a|e|o|on)?|घंटे?|days?|din(?:o|on)?|d|दिन|weeks?|w|haft(?:a|e|o|on)?|हफ्ते?|months?|mahin(?:a|e|o|on)?|महीने?|years?|saal|sal|साल)$/iu',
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
        $link = $this->getLink();
        $who  = $link && $link->username
            ? 'Linked as <b>' . $this->h($link->username) . '</b>'
            : 'Not linked — open the website <b>Settings</b> page and generate a link code.';

        $intro = $welcome
            ? "🚀 <b>WELCOME TO KAMLESH VIP PANEL</b>\n\nManage your BGMI keys directly through Telegram — no need to open the website!"
            : "🎮 <b>BGMI KEY MANAGEMENT</b>\n\nGenerate and manage keys without opening the website.";

        $text = $this->logoBlock() . "\n\n"
            . $intro . "\n\n"
            . "👤 " . $who . "\n\n"
            . $this->divider . "\n"
            . "🔐 <b>ACCOUNT</b>\n\n"
            . "<code>/link CODE</code> — Connect account\n"
            . "<code>/unlink</code> — Disconnect account\n"
            . "<code>/balance</code> — Balance &amp; expiry\n\n"
            . $this->divider . "\n"
            . "🔑 <b>KEYS</b>\n\n"
            . "<code>/key 24 1</code> — 1 Day • 1 Device\n"
            . "<code>/key 72 5 2</code> — 3 Days • 5 Devices • 2 Keys\n"
            . "<code>/mykeys</code> — Latest keys\n"
            . "<code>/reset KEY</code> — Reset device slots\n"
            . "<code>/delete KEY</code> — Delete a key\n\n"
            . "✨ <b>SMART MODE</b>\n"
            . "<i>1 din ka key 10 logo ke liye</i>\n"
            . "Bas apni bhasha me likho — bot samajh jayega.\n\n"
            . $this->divider . "\n"
            . "📊 <b>INFO</b>\n\n"
            . "<code>/prices</code> — Price list\n"
            . "<code>/stats</code> — Panel statistics\n"
            . "<code>/help</code> — This menu\n\n"
            . $this->divider . "\n"
            . "🛡 <b>SECURITY</b>\n"
            . "• Never share your website password.\n"
            . "• Link codes expire in 10 minutes.\n\n"
            . $this->divider . "\n"
            . "👑 <b>Owner:</b> @KAMLESHMODZZ\n"
            . "⚡ <b>KAMLESH VIP PANEL</b> • Fast &amp; Secure";

        $this->reply($text, $this->keyboard());
    }

    private function prices(): void
    {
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
            '✨ <b>CUSTOM DURATION</b>',
            'Kisi bhi din ke liye key ban sakti hai — price automatic calculate hota hai.',
            '',
            'Example: <i>10 din ka key 5 logo ke liye</i>',
            '',
            '👑 <b>Owner:</b> @KAMLESHMODZZ',
        ];

        $this->reply(implode("\n", $lines));
    }

    private function ownerContact(): void
    {
        $this->reply(
            "👑 <b>KAMLESH VIP PANEL</b>\n\n"
            . $this->divider . "\n"
            . "📞 <b>Owner:</b> @KAMLESHMODZZ\n"
            . "💬 Support, balance recharge aur custom plans ke liye message karo.\n\n"
            . "⚡ <b>Fast &amp; Secure</b>"
        );
    }

    private function link(array $args): void
    {
        $botUsername = TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
        $code        = strtoupper(trim((string) ($args[0] ?? '')));
        $link        = $this->getLink();
        $now         = time();

        if ($code === '') {
            $this->reply(
                "🔗 <b>LINK YOUR ACCOUNT</b>\n\n"
                . "1️⃣ Website kholo → <b>Settings</b>\n"
                . "2️⃣ <b>Generate Telegram link code</b> dabao\n"
                . "3️⃣ Bot ko <code>/link CODE</code> bhejo\n\n"
                . "⏱ Code 10 minute ke liye valid hai.\n"
                . "🔒 Password kabhi mat bhejna.\n\n"
                . "Bot: @" . $this->h($botUsername) . "\n"
                . "👑 @KAMLESHMODZZ"
            );

            return;
        }

        if (count($args) > 1) {
            $this->reply(
                "🔒 <b>Password linking is disabled.</b>\n\n"
                . "Website <b>Settings</b> page se one-time code banao, phir <code>/link CODE</code> bhejo."
            );

            return;
        }

        if ($link && (int) $link->fail_count >= 5 && $link->last_fail_at
            && strtotime((string) $link->last_fail_at) > $now - 600) {
            $this->reply('⏳ Too many failed attempts. Try again in 10 minutes.');

            return;
        }

        if (! preg_match('/^[A-Z0-9]{4,12}$/', $code)) {
            $this->recordLinkFailure($link, $now);
            $this->reply('❌ Invalid link code.');

            return;
        }

        $row = $this->db->table('telegram_link_codes')->where('code', $code)->get()->getRow();

        if (! $row || empty($row->expires_at) || strtotime((string) $row->expires_at) <= $now) {
            if ($row) {
                // Expired code: remove it so it can never be reused.
                $this->db->table('telegram_link_codes')->where('code', $code)->delete();
            }
            $this->recordLinkFailure($link, $now);
            $this->reply("❌ <b>Invalid or expired link code.</b>\n\nWebsite <b>Settings</b> page se naya code generate karo.");

            return;
        }

        $user = $this->db->table('users')->where('id_users', (int) $row->id_users)->get()->getRow();

        if (! $user) {
            $this->db->table('telegram_link_codes')->where('code', $code)->delete();
            $this->recordLinkFailure($link, $now);
            $this->reply('❌ This link code is no longer valid.');

            return;
        }

        if ((int) $user->status !== 1 || ! in_array((int) $user->level, [1, 2, 3], true)) {
            $this->reply('❌ This account cannot be used right now.');

            return;
        }

        if (empty($user->expiration_date) || strtotime((string) $user->expiration_date) <= $now) {
            $this->reply('❌ This account is expired. Please renew it first.');

            return;
        }

        $timestamp = date('Y-m-d H:i:s', $now);

        $this->db->transBegin();

        try {
            // One-time code.
            $this->db->table('telegram_link_codes')->where('code', $code)->delete();

            // Keep a one-to-one relationship: this Telegram account and this
            // panel account each have at most one link.
            $this->db->table('telegram_links')->where('telegram_id', $this->telegramId)->delete();
            $this->db->table('telegram_links')->where('id_users', (int) $user->id_users)->delete();

            $this->db->table('telegram_links')->insert([
                'telegram_id'    => $this->telegramId,
                'id_users'       => (int) $user->id_users,
                'username'       => (string) $user->username,
                'linked_at'      => $timestamp,
                'fail_count'     => 0,
                'last_fail_at'   => null,
                'last_text'      => null,
                'created_at'     => $timestamp,
                'updated_at'     => $timestamp,
            ]);

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Link transaction failed');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Telegram link failure: {message}', ['message' => $e->getMessage()]);
            $this->reply('⚠️ Could not link the account. Please generate a new code and try again.');

            return;
        }

        $text = "✅ <b>ACCOUNT LINKED</b>\n"
            . $this->divider . "\n"
            . "👤 " . $this->h($user->username) . " (" . $this->levelName((int) $user->level) . ")\n"
            . "💰 " . $this->saldoLabel((int) $user->saldo) . "\n"
            . "📅 Expires: " . $this->dateLabel($user->expiration_date) . "\n"
            . $this->divider . "\n"
            . "Try <code>1 din ka key 10 logo ke liye</code>\n"
            . "or <code>/key 24 1</code>";

        $this->reply($text, $this->keyboard());
    }

    private function unlink(): void
    {
        $link = $this->getLink();
        if (! $link) {
            $this->reply('No account is linked.');

            return;
        }

        $this->db->table('telegram_links')->where('telegram_id', $this->telegramId)->delete();
        $this->reply("✅ <b>Account unlinked.</b>\n\nUse <code>/link CODE</code> to connect again.");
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

        $this->reply($text);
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

        $this->reply($text);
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
                "📝 <b>KEY FORMAT</b>\n\n"
                . "<code>/key duration devices [keys]</code>\n\n"
                . "• <code>/key 24 1</code> — 1 Day, 1 Device\n"
                . "• <code>/key 72 5 2</code> — 3 Days, 5 Devices, 2 Keys\n\n"
                . "✨ Ya simple likho:\n<i>1 din ka key 10 logo ke liye</i>"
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
        $devices = (int) ($request['devices'] ?? 1);
        $count   = (int) ($request['count'] ?? 1);
        $game    = (string) ($request['game'] ?? 'PUBG');

        if ($game === 'BGMI') {
            $game = 'PUBG';
        }

        if ($hours < 1) {
            $this->reply("⏱ Kitne din ka key chahiye?\nExample: <i>1 din ka key 10 logo ke liye</i>");

            return;
        }

        if ($hours > 87600) {
            $this->reply('❌ Maximum duration is 3650 days.');

            return;
        }

        if ($devices < 1 || $devices > 500) {
            $this->reply('❌ Devices 1 se 500 ke beech hone chahiye.');

            return;
        }

        if ($count < 1 || $count > 50) {
            $this->reply('❌ Ek baar me 1 se 50 keys ban sakti hain.');

            return;
        }

        $unitPrice  = $this->priceFor($hours) * $devices;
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

            for ($i = 0; $i < $count; $i++) {
                $license = $this->uniqueKey((string) $user->username);

                $inserted = $db->table('keys_code')->insert([
                    'game'         => $game,
                    'user_key'     => $license,
                    'duration'     => $hours,
                    'expired_date' => null,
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
            $this->reply(
                "🔑 <b>NO KEYS YET</b>\n\n"
                . "Create one with:\n<code>1 din ka key 1 logo ke liye</code>\n\n"
                . "or <code>/key 24 1</code>"
            );

            return;
        }

        $lines = [
            '🔑 <b>MY LATEST KEYS</b>' . ($global ? ' <i>(all users)</i>' : ''),
            '<i>Total: ' . number_format($total) . ' keys</i>',
            $this->divider,
        ];

        foreach ($rows as $row) {
            $used   = $row->devices ? count(array_filter(explode(',', (string) $row->devices))) : 0;
            $max    = (int) $row->max_devices;
            $expiry = empty($row->expired_date) ? 'not started' : $this->dateLabel($row->expired_date);
            $status = (int) $row->status === 1 ? '🟢' : '🔴';
            $who    = $global ? ' • ' . $this->h($row->registrator) : '';

            $lines[] = $status . ' <code>' . $this->h($row->user_key) . '</code>';
            $lines[] = '   ' . $this->durationLabel((int) $row->duration)
                . ' • ' . $used . '/' . $max . ' 📱'
                . ' • ' . $expiry . $who;
        }

        if ($total > 10) {
            $lines[] = $this->divider;
            $lines[] = 'Showing 10 of ' . number_format($total) . ' keys.';
        }

        $this->reply(implode("\n", $lines));
    }

    private function resetKey(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $keyCode = trim((string) ($args[0] ?? ''));
        if ($keyCode === '') {
            $this->reply('Usage: <code>/reset KEY</code>');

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
            $this->reply('Usage: <code>/delete KEY</code>');

            return;
        }

        $key = $this->findKey($keyCode);
        if (! $key) {
            $this->reply('❌ Key not found.');

            return;
        }

        $level = (int) $user->level;
        if ($level === 3 && $key->registrator !== $user->username) {
            $this->reply('❌ You can only delete your own keys.');

            return;
        }

        $this->db->table('keys_code')->where('id_keys', (int) $key->id_keys)->delete();

        $this->reply(
            "🗑 <b>KEY DELETED</b>\n"
            . $this->divider . "\n"
            . "<code>" . $this->h($key->user_key) . '</code>'
        );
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
                "🔗 <b>NO ACCOUNT LINKED</b>\n\n"
                . "Website <b>Settings</b> page se code generate karo, phir <code>/link CODE</code> bhejo.\n\n"
                . "👑 @KAMLESHMODZZ"
            );

            return null;
        }

        $user = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
        if (! $user) {
            $this->reply('❌ Linked account no longer exists. Use /unlink then /link again.');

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

    private function recordLinkFailure($link, int $now): void
    {
        if ($link) {
            $lastFail = $link->last_fail_at ? strtotime((string) $link->last_fail_at) : 0;
            $count    = $lastFail > $now - 600 ? (int) $link->fail_count + 1 : 1;

            $this->db->table('telegram_links')->where('telegram_id', $this->telegramId)->update([
                'fail_count'   => $count,
                'last_fail_at' => date('Y-m-d H:i:s', $now),
                'updated_at'   => date('Y-m-d H:i:s', $now),
            ]);

            return;
        }

        $this->db->table('telegram_links')->insert([
            'telegram_id'  => $this->telegramId,
            'id_users'     => null,
            'username'     => null,
            'linked_at'    => null,
            'fail_count'   => 1,
            'last_fail_at' => date('Y-m-d H:i:s', $now),
            'created_at'   => date('Y-m-d H:i:s', $now),
            'updated_at'   => date('Y-m-d H:i:s', $now),
        ]);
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

    private function keyboard(): array
    {
        return [
            'reply_markup' => [
                'keyboard' => [
                    [['text' => '1 Din • 1 Device'], ['text' => 'My Keys']],
                    [['text' => 'Balance'], ['text' => 'Price List']],
                    [['text' => 'Owner'], ['text' => 'Help']],
                ],
                'resize_keyboard'          => true,
                'is_persistent'            => true,
                'input_field_placeholder'  => 'Type: 1 din ka key 10 logo ke liye',
            ],
        ];
    }

    private function logoBlock(): string
    {
        return "<pre>╔════════════════════════╗\n"
            . "║   KAMLESH VIP PANEL    ║\n"
            . "╚════════════════════════╝</pre>";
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
