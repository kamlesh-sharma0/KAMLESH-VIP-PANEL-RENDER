<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Handles one Telegram update for the KAMLESH VIP PANEL bot.
 *
 * Commands are intentionally small wrappers around the same tables the web
 * panel uses, so saldo deductions, key records and history stay consistent.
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
        if ($text === '' || $text[0] !== '/') {
            $this->reply("Use /help to see the commands.\nExample: <code>/key 24 1</code>");

            return;
        }

        $parts = preg_split('/\s+/u', $text);
        $cmd   = strtolower((string) preg_replace('/@.*$/', '', $parts[0]));
        $args  = array_slice($parts, 1);

        switch ($cmd) {
            case '/start':
            case '/help':
                $this->help();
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
            case '/bal':
                $this->balance();
                break;

            case '/key':
            case '/newkey':
            case '/gen':
                $this->generate($args);
                break;

            case '/mykeys':
            case '/keys':
                $this->myKeys($args);
                break;

            case '/reset':
                $this->resetKey($args);
                break;

            case '/delete':
            case '/del':
                $this->deleteKey($args);
                break;

            case '/stats':
                $this->stats();
                break;

            default:
                $this->reply("Unknown command. Use /help.\nExample: <code>/key 24 1</code>");
        }
    }

    // ------------------------------------------------------------------
    // Commands
    // ------------------------------------------------------------------

    private function help(): void
    {
        $link = $this->getLink();
        $who  = $link && $link->username
            ? 'Linked as <b>' . $this->h($link->username) . '</b>.'
            : 'Not linked yet. Use <code>/link CODE</code> — get the code from the website Settings page.';

        $text = "<b>KAMLESH VIP PANEL BOT</b>\n"
            . "BGMI keys without opening the website.\n\n"
            . $who . "\n\n"
            . "<b>Account</b>\n"
            . "/link CODE — connect using a code from Settings\n"
            . "/unlink — disconnect account\n"
            . "/whoami — linked account\n"
            . "/balance — saldo and expiry\n\n"
            . "<b>Keys</b>\n"
            . "/key 24 1 — 1-day key, 1 device\n"
            . "/key 24 2 3 — 3 keys, 2 devices each\n"
            . "/key PUBG 168 1 — 7-day key\n"
            . "/mykeys — latest keys\n"
            . "/reset KEY — reset phone slots\n"
            . "/delete KEY — delete a key\n\n"
            . "<b>Info</b>\n"
            . "/prices — price list\n"
            . "/stats — panel statistics\n"
            . "/help — this message\n\n"
            . "🔒 Never send your website password to Telegram. Link codes expire in 10 minutes.";

        $this->reply($text, $this->keyboard());
    }

    private function prices(): void
    {
        $lines = ["💵 <b>PRICE LIST</b>", "Price per device. Multiply by devices and number of keys.", ''];
        foreach ($this->prices as $hours => $price) {
            $lines[] = '• ' . $this->durations[$hours] . ' — ₹' . number_format($price);
        }
        $lines[] = '';
        $lines[] = 'Example: <code>/key 24 2</code> = 1 Day, 2 devices = ₹' . number_format($this->prices[24] * 2);

        $this->reply(implode("\n", $lines));
    }

    private function link(array $args): void
    {
        $botUsername = TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
        $code        = strtoupper(trim((string) ($args[0] ?? '')));
        $link        = $this->getLink();
        $now         = time();

        if ($code === '') {
            $this->reply(
                "🔗 <b>Link your account</b>\n\n"
                . "1. Open the panel website → <b>Settings</b>\n"
                . "2. Tap <b>Generate Telegram link code</b>\n"
                . "3. Send <code>/link CODE</code> here within 10 minutes.\n\n"
                . "Bot: @" . $this->h($botUsername) . "\n\n"
                . "🔒 Passwords are never sent to Telegram."
            );

            return;
        }

        if (count($args) > 1) {
            $this->reply(
                "🔒 Password linking has been disabled.\n"
                . "Generate a one-time code on the website <b>Settings</b> page, then send <code>/link CODE</code>."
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
            $this->reply("❌ Invalid or expired link code.\nGenerate a fresh code in the website <b>Settings</b> page.");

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

        $text = "✅ <b>Account linked</b>\n"
            . "👤 " . $this->h($user->username) . " (" . $this->levelName((int) $user->level) . ")\n"
            . "💰 " . $this->saldoLabel((int) $user->saldo) . "\n"
            . "📅 Expires: " . $this->dateLabel($user->expiration_date) . "\n\n"
            . "Try <code>/key 24 1</code> to create a key.";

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
        $this->reply('✅ Account unlinked. Use /link to connect again.');
    }

    private function whoami(): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $link = $this->getLink();
        $text = "👤 <b>" . $this->h($user->username) . "</b>\n"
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
            . "👤 " . $this->h($user->username) . " (" . $this->levelName((int) $user->level) . ")\n"
            . "💵 Balance: " . $this->saldoLabel((int) $user->saldo) . "\n"
            . "📅 Expires: " . $this->dateLabel($user->expiration_date) . "\n"
            . "🔑 Keys: " . number_format($keyCount);

        $this->reply($text);
    }

    private function generate(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $game    = 'PUBG';
        $numbers = [];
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
                $game = $candidate;

                continue;
            }

            $this->reply("Usage: <code>/key duration devices [count]</code>\nExample: <code>/key 24 1</code>");

            return;
        }

        if (count($numbers) < 1 || count($numbers) > 3) {
            $this->reply("Usage: <code>/key duration devices [count]</code>\nExample: <code>/key 24 1</code> or <code>/key 24 2 3</code>");

            return;
        }

        $duration = $numbers[0];
        $devices  = $numbers[1] ?? 1;
        $count    = $numbers[2] ?? 1;

        if (! isset($this->prices[$duration])) {
            $this->reply("❌ Unsupported duration. Use /prices to see the options.");

            return;
        }

        if ($devices < 1 || $devices > 10) {
            $this->reply('❌ Devices must be between 1 and 10.');

            return;
        }

        if ($count < 1 || $count > 10) {
            $this->reply('❌ You can generate between 1 and 10 keys at a time.');

            return;
        }

        $unitPrice  = $this->prices[$duration] * $devices;
        $totalPrice = $unitPrice * $count;
        $unlimited  = (int) $user->saldo >= 2000000000;

        if (! $unlimited && (int) $user->saldo < $totalPrice) {
            $this->reply("❌ Insufficient balance.\n"
                . "Needed: ₹" . number_format($totalPrice) . "\n"
                . "Available: ₹" . number_format((int) $user->saldo));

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
                    'duration'     => $duration,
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
                    'info'       => $game . '|' . substr($license, 0, 5) . '|' . $duration . '|' . $devices,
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

        $lines = [
            '✅ <b>' . $count . ' key' . ($count > 1 ? 's' : '') . ' generated</b>',
            '🎮 ' . $game . ' • ⏱ ' . $this->durations[$duration] . ' • 📱 ' . $devices . ' device' . ($devices > 1 ? 's' : '') . ' each',
            '',
        ];

        foreach ($keys as $key) {
            $lines[] = '<code>' . $this->h($key) . '</code>';
        }

        $lines[] = '';
        $lines[] = '💸 Cost: ₹' . number_format($totalPrice);
        $lines[] = '💰 Balance: ' . ($unlimited ? 'Unlimited' : '₹' . number_format($newSaldo));
        $lines[] = '';
        $lines[] = '📲 The timer starts on the first device connect.';

        $this->reply(implode("\n", $lines));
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
            $this->reply("🔑 No keys yet.\nCreate one with <code>/key 24 1</code>.");

            return;
        }

        $lines = ['🔑 <b>LATEST KEYS</b>' . ($global ? ' (all users)' : ''), ''];

        foreach ($rows as $row) {
            $used    = $row->devices ? count(array_filter(explode(',', (string) $row->devices))) : 0;
            $max     = (int) $row->max_devices;
            $expiry  = empty($row->expired_date) ? 'not started' : $this->dateLabel($row->expired_date);
            $status  = (int) $row->status === 1 ? '🟢' : '🔴';
            $who     = $global ? ' • ' . $this->h($row->registrator) : '';

            $lines[] = $status . ' <code>' . $this->h($row->user_key) . '</code>'
                . ' — ' . $this->durationLabel((int) $row->duration)
                . ' • ' . $used . '/' . $max . ' 📱'
                . ' • ' . $expiry . $who;
        }

        if ($total > 10) {
            $lines[] = '';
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

        $this->reply("✅ Key reset\n<code>" . $this->h($key->user_key) . "</code>\n"
            . "Phone slots cleared and timer will restart on the next connect.");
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

        $this->reply("🗑 Deleted\n<code>" . $this->h($key->user_key) . '</code>');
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

        $text = "📊 <b>PANEL STATS</b>\n"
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

            $text .= "\n\n<b>YOUR ACCOUNT</b>\n"
                . '🔑 Your keys: <b>' . number_format($myKeys) . "</b> (" . number_format((int) ($myUsedRow->c ?? 0)) . " used)\n"
                . '💰 Balance: ' . $this->saldoLabel((int) $user->saldo);
        }

        $this->reply($text);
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
            $this->reply("🔗 No account linked.\nGenerate a code in the website <b>Settings</b> page, then use <code>/link CODE</code>.");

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
                    [['text' => '/key 24 1'], ['text' => '/mykeys']],
                    [['text' => '/balance'], ['text' => '/prices']],
                    [['text' => '/stats'], ['text' => '/help']],
                ],
                'resize_keyboard'   => true,
                'is_persistent'     => true,
                'input_field_placeholder' => 'Use /help for commands',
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

        if ($hours < 24) {
            return $hours . ' Hour' . ($hours > 1 ? 's' : '');
        }

        if ($hours % 24 === 0) {
            return ($hours / 24) . ' Day' . ($hours > 24 ? 's' : '');
        }

        return $hours . ' Hours';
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
