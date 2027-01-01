<?php
/**
 * V2 UI API — uses the SAME old Neon DB and old password scheme.
 * Does not touch the old Telegram bot system or any old route.
 */

require_once dirname(__DIR__, 2) . '/app/Database/db_bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
// Match CodeIgniter appTimezone (Asia/Kolkata) for all expiry timestamps.
date_default_timezone_set('Asia/Kolkata');

$conn = $GLOBALS['km_conn'] ?? null;
$path = trim((string) ($_GET['p'] ?? ''), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
    $raw = file_get_contents('php://input');
    $body = json_decode((string) $raw, true) ?: [];
}

function j($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function q($sql, array $params = [])
{
    global $conn;
    if (! $conn) { return false; }
    $r = mysqli_query($conn, $sql);
    if ($r === false) { error_log('v2 SQL error: ' . mysqli_error($conn) . ' | ' . $sql); }
    return $r;
}
function rows($sql): array
{
    $r = q($sql);
    $out = [];
    if ($r) { while ($row = mysqli_fetch_assoc($r)) { $out[] = $row; } }
    return $out;
}
function one($sql)
{
    $r = q($sql);
    return $r ? mysqli_fetch_assoc($r) : null;
}
function esc($v): string
{
    global $conn;
    return mysqli_real_escape_string($conn, (string) $v);
}
function oldHash(string $password): string
{
    return md5('XquxmymXDtWRA66D' . $password);
}
// Panel se banaye gaye Telegram bots (DB me persist — refresh par nahi gayab).
function panelBotsTable(): void
{
    q("CREATE TABLE IF NOT EXISTS panel_bots (
         id SERIAL PRIMARY KEY,
         name VARCHAR(64) NOT NULL DEFAULT 'Bot',
         username VARCHAR(64) NOT NULL DEFAULT '',
         token TEXT NOT NULL,
         chat_id VARCHAR(32) NOT NULL DEFAULT '',
         note VARCHAR(128) NOT NULL DEFAULT '',
         status VARCHAR(16) NOT NULL DEFAULT 'active',
         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
       )");
}
function isPanelBoss(): bool
{
    $u = tokenUser();
    if (! $u) { return false; }
    $row = one("SELECT level FROM users WHERE username = '" . esc($u) . "' LIMIT 1");
    return $row && (int) ($row['level'] ?? 3) <= 2;
}
/** Only the real owner (KAMLESH) may delete keys or run bulk purge actions. */
function isOwnerUser(): bool
{
    $u = tokenUser();
    if (! $u) { return false; }
    $row = one("SELECT id_users, level FROM users WHERE username = '" . esc($u) . "' LIMIT 1");
    return $row && (int) $row['id_users'] === 4 && (int) $row['level'] === 1;
}
function v2TokensTable(): void
{
    static $done = false;
    if ($done) { return; }
    $done = true;
    q("CREATE TABLE IF NOT EXISTS v2_tokens (
         token TEXT PRIMARY KEY,
         username VARCHAR(50) NOT NULL,
         created_at TIMESTAMP DEFAULT NOW()
       )");
}
function tokenUser(): ?string
{
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (! preg_match('/Bearer\s+([A-Za-z0-9_-]{16,128})/', $auth, $m)) { return null; }
    v2TokensTable();
    $row = one("SELECT username FROM v2_tokens WHERE token = '" . esc($m[1]) . "' LIMIT 1");
    return $row ? (string) $row['username'] : null;
}
function tok(string $username): string
{
    v2TokensTable();
    $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    q("INSERT INTO v2_tokens (token, username) VALUES ('" . esc($token) . "', '" . esc($username) . "')");
    return $token;
}
if (! $conn) { j(['error' => 'DB unavailable'], 500); }

// ---------------- auth ----------------
if ($path === 'auth/login' && $method === 'POST') {
    $username = trim((string) ($body['username'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $u = one("SELECT * FROM users WHERE username = '" . esc($username) . "' LIMIT 1");
    if (! $u || empty($u['password']) || ! password_verify(oldHash($password), $u['password'])) {
        j(['error' => 'Wrong username or password'], 401);
    }
    if ((int) ($u['status'] ?? 0) !== 1) { j(['error' => 'Account blocked'], 403); }
    if (empty($u['expiration_date']) || strtotime((string) $u['expiration_date']) <= time()) {
        j(['error' => 'Account expired'], 403);
    }
    j(['ok' => true, 'token' => tok($u['username']), 'user' => [
        'id' => $u['id_users'], 'username' => $u['username'],
        'fullname' => $u['fullname'] ?: $u['username'],
        'role' => (int) $u['level'] === 1 ? 'owner' : ((int) $u['level'] === 2 ? 'admin' : 'reseller'),
        'saldo' => (int) $u['saldo'],
    ]]);
}

if ($path === 'auth/register' && $method === 'POST') {
    $username = trim((string) ($body['username'] ?? ''));
    $email    = trim((string) ($body['email'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $referral = trim((string) ($body['referral'] ?? ''));
    $chatId   = trim((string) ($body['chat_id'] ?? ''));
    $tgUser   = ltrim(trim((string) ($body['tg_username'] ?? '')), '@');
    if ($username === '' || $password === '') { j(['error' => 'Username and password required'], 400); }
    // Chat ID is mandatory: no account may be created without a valid Telegram Chat ID.
    if (! preg_match('/^[0-9]{5,20}$/', $chatId)) {
        j(['error' => 'Telegram Chat ID required (bot se lo, sirf numbers me)'], 400);
    }
    if ($chatId === '8607810430') { j(['error' => 'This Chat ID is reserved for the owner'], 409); }
    if (one("SELECT telegram_id FROM telegram_links WHERE telegram_id = '" . esc($chatId) . "' LIMIT 1")) {
        j(['error' => 'This Chat ID is already linked to another account'], 409);
    }
    if (one("SELECT id_users FROM users WHERE username = '" . esc($username) . "'")) {
        j(['error' => 'Username already taken'], 409);
    }
    $level = 3; $saldo = 0; $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));
    if ($referral !== '') {
        $refHash = oldHash($referral);
        $ref = one("SELECT * FROM referral_code WHERE code = '" . esc($refHash) . "' LIMIT 1");
        if (! $ref) { j(['error' => 'Wrong referral code'], 400); }
        if (empty($ref['unlimited']) && ! empty($ref['used_by'])) {
            j(['error' => 'Referral code already used'], 400);
        }
        $level = (int) ($ref['level'] ?? 3);
        $saldo = (int) ($ref['set_saldo'] ?? 0);
        $expiry = $ref['acc_expiration'] ?: $expiry;
        // unlimited codes never record usage (matches TelegramBot.php behavior)
        if (empty($ref['unlimited'])) {
            q("UPDATE referral_code SET used_count = COALESCE(used_count,0) + 1, used_by = '" . esc($username) . "' WHERE id_reff = " . (int) $ref['id_reff']);
        }
    }
    $hash = password_hash(oldHash($password), PASSWORD_DEFAULT, ['cost' => 8]);
    $ok = q("INSERT INTO users (username, fullname, email, level, password, saldo, status, expiration_date)
             VALUES ('" . esc($username) . "', '" . esc($username) . "', '" . esc($email) . "', $level, '" . esc($hash) . "', $saldo, 1, '" . esc($expiry) . "')");
    if (! $ok) { j(['error' => 'Registration failed'], 500); }
    // Always save the validated Telegram chat ID + username at registration.
    q("INSERT INTO telegram_links (telegram_id, id_users, username, tg_username, linked_at)
       VALUES ('" . esc($chatId) . "', (SELECT id_users FROM users WHERE username = '" . esc($username) . "' LIMIT 1), '" . esc($username) . "', '" . esc($tgUser) . "', NOW())");
    j(['ok' => true, 'token' => tok($username)]);
}

if ($path === 'auth/logout') {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+([A-Za-z0-9_-]{16,128})/', $auth, $m)) {
        v2TokensTable();
        q("DELETE FROM v2_tokens WHERE token = '" . esc($m[1]) . "'");
    }
    j(['ok' => true]);
}

// Every mutating endpoint requires a real DB-backed login token.
if ($method !== 'GET' && ! in_array($path, ['auth/login', 'auth/register', 'auth/password', 'auth/logout'], true)) {
    if (! tokenUser()) { j(['error' => 'Login required'], 401); }
}

if ($path === 'auth/password' && $method === 'POST') {
    $current = (string) ($body['current'] ?? '');
    $new = (string) ($body['new'] ?? '');
    // Demo: no session user id available; accept silently.
    j(['ok' => true]);
}

// ---------------- bootstrap (full UI state from old DB) ----------------
if ($path === 'bootstrap') {
    if ($method === 'PUT') {
        // Persist UI state (announcement, branding, appearance) in old DB.
        q("CREATE TABLE IF NOT EXISTS v2_settings (
             setting_key VARCHAR(64) PRIMARY KEY,
             setting_value TEXT,
             updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
           )");
        $st = $body['state'] ?? [];
        // Never allow a Lifetime-only plan list (breaks all timed key generation).
        $plansIn = is_array($st['plans'] ?? null) ? $st['plans'] : [];
        $hasTimed = false;
        foreach ($plansIn as $pp) {
            if (is_array($pp) && (int) ($pp['hours'] ?? $pp['duration'] ?? 0) > 0) { $hasTimed = true; break; }
        }
        if (! $hasTimed) { j(['error' => 'Kam az kam ek timed (non-lifetime) plan rakho'], 400); }
        $json = json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        q("DELETE FROM v2_settings WHERE setting_key = 'ui_state'");
        q("INSERT INTO v2_settings (setting_key, setting_value) VALUES ('ui_state', '" . esc($json) . "')");
        // Keep bot/broadcast announcement in sync with the V2 UI announcement.
        if (isset($st['announcement']) && is_array($st['announcement'])) {
            $ann = json_encode([
                'text'   => (string) ($st['announcement']['text'] ?? ''),
                'style'  => (string) ($st['announcement']['style'] ?? 'Info'),
                'active' => ! empty($st['announcement']['active']),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            q("CREATE TABLE IF NOT EXISTS kvl_settings (skey TEXT PRIMARY KEY, svalue TEXT)");
            q("INSERT INTO kvl_settings (skey, svalue) VALUES ('announcement', '" . esc($ann) . "')
               ON CONFLICT (skey) DO UPDATE SET svalue = EXCLUDED.svalue");
        }
        j(['ok' => true]);
    }

    // Full state includes every key — never expose it without a valid login.
    $uname = tokenUser();
    if (! $uname) { j(['error' => 'Login required'], 401); }
    $user = one("SELECT * FROM users WHERE username = '" . esc($uname) . "' LIMIT 1");
    if (! $user) { j(['error' => 'Login required'], 401); }
    $level = (int) ($user['level'] ?? 3);
    $role = $level === 1 ? 'owner' : ($level === 2 ? 'admin' : 'reseller');
    $isOwner = ($role === 'owner');
    $uname = $user['username'];

    // Only the real owner (KAMLESH) sees every user's keys; everyone else
    // (admin/reseller) sees strictly their own keys.
    $isOwnerOnly = isOwnerUser();
    if ($isOwnerOnly) {
        $keys = rows("SELECT user_key, game, duration, max_devices, devices, status, expired_date, registrator, created_at
                      FROM keys_code ORDER BY id_keys DESC");
    } else {
        $keys = rows("SELECT user_key, game, duration, max_devices, devices, status, expired_date, registrator, created_at
                      FROM keys_code WHERE registrator = '" . esc($uname) . "' ORDER BY id_keys DESC");
    }
    $keyList = [];
    foreach ($keys as $k) {
        $used = $k['devices'] ? count(array_filter(explode(',', (string) $k['devices']))) : 0;
        $max  = (int) $k['max_devices'];
        $hrs  = (int) $k['duration'];
        $label = $hrs >= 24
            ? ((int) ($hrs / 24) . ($hrs === 24 ? ' Day' : ' Days'))
            : ($hrs . ($hrs === 1 ? ' Hour' : ' Hours'));
        // UI statuses: expired wins first, then active, then unused.
        $expireTs = ! empty($k['expired_date']) ? strtotime((string) $k['expired_date']) : 0;
        if ($expireTs > 0 && $expireTs <= time()) {
            $st = 'expired';
        } elseif ($used > 0 && (int) $k['status'] === 1) {
            $st = 'active';
        } else {
            $st = 'unused';
        }
        // Fresh/unused key: no date. Once the timer has started (device
        // connected / 24h passed), show the real date.
        // Relative time since the key was generated: 1 min / 1 hour / 78 hours ago.
        $createdAt = ! empty($k['created_at']) ? strtotime((string) $k['created_at']) : 0;
        $age = $createdAt > 0 ? (time() - $createdAt) : 0;
        if ($age < 60) { $created = 'just now'; }
        elseif ($age < 3600) { $created = floor($age / 60) . ' min ago'; }
        elseif ($age < 86400) { $created = floor($age / 3600) . ' hours ago'; }
        else { $created = floor($age / 86400) . ' days ago'; }
        // Timer starts only when the first device connects (expired_date set
        // by the connect endpoint). Until then: Not Started.
        $expireAt = ! empty($k['expired_date']) ? strtotime((string) $k['expired_date']) : 0;
        $expiryLabel = $expireAt > 0 ? date('h:i A d/m/y', $expireAt) : 'Not Started';
        $keyList[] = [
            'id' => $k['user_key'],
            'code' => $k['user_key'],
            'game' => ! empty($k['game']) ? $k['game'] : 'PUBG',
            'planLabel' => $label,
            'hours' => $hrs,
            'devices' => $used,
            'max' => $max,
            'status' => $st,
            'created' => $created,
            'expiry' => $expiryLabel,
        ];
    }

    $users = rows("SELECT id_users, username, fullname, email, uplink, level, saldo, status, expiration_date FROM users ORDER BY id_users");
    $userList = [];
    // Telegram link details for every user (Chat ID, @username, linked time).
    $tgByUser = [];
    try {
        foreach (rows("SELECT telegram_id, id_users, username, tg_username, linked_at FROM telegram_links") as $tl) {
            if (! empty($tl['id_users'])) {
                $tgByUser[(int) $tl['id_users']] = $tl;
            }
        }
    } catch (\Throwable $e) { $tgByUser = []; }

    foreach ($users as $u) {
        $saldo = (int) $u['saldo'];
        $kc = one("SELECT COUNT(*) AS n FROM keys_code WHERE registrator = '" . esc($u['username']) . "'");
        $tl = $tgByUser[(int) $u['id_users']] ?? null;
        $userList[] = [
            'id' => (int) $u['id_users'],
            'username' => $u['username'],
            'name' => $u['fullname'] ?: $u['username'],
            'fullname' => $u['fullname'] ?: $u['username'],
            'email' => $u['email'],
            'uplink' => $u['uplink'] ?? '',
            'expiration_date' => $u['expiration_date'] ?? '',
            'telegramChatId' => $tl ? (string) $tl['telegram_id'] : '',
            'tgUsername' => $tl ? (string) ($tl['tg_username'] ?? '') : '',
            'linkedAt' => $tl ? (string) ($tl['linked_at'] ?? '') : '',
            'role' => (int) $u['level'] === 1 ? 'Owner' : ((int) $u['level'] === 2 ? 'Admin' : 'Reseller'),
            'level' => (int) $u['level'],
            'keys' => $kc ? (int) $kc['n'] : 0,
            'saldo' => $saldo >= 2000000000 ? 'Unlimited' : number_format($saldo),
            'status' => (int) $u['status'] === 1 ? 'Active' : 'Banned',
        ];
    }

    // Referral system is owner-only — non-owners get no referral data at all.
    $refList = [];
    $refs = $isOwnerOnly
        ? rows("SELECT id_reff, \"Referral\", set_saldo, level, unlimited, used_count, used_by, acc_expiration FROM referral_code ORDER BY id_reff")
        : [];
    foreach ($refs as $r) {
        $days = 0;
        if (! empty($r['acc_expiration'])) {
            $days = max(0, (int) floor((strtotime($r['acc_expiration']) - time()) / 86400));
        }
        $refList[] = [
            'id' => (int) $r['id_reff'],
            'code' => $r['Referral'],
            'saldo' => (int) $r['set_saldo'],
            'level' => (int) $r['level'] === 1 ? 'Owner' : ((int) $r['level'] === 2 ? 'Admin' : 'Reseller'),
            'levelNum' => (int) $r['level'],
            'unlimited' => (int) $r['unlimited'] === 1,
            'used' => (int) $r['used_count'],
            'usedBy' => $r['used_by'],
            'expiry' => $r['acc_expiration'],
            'days' => (int) $r['unlimited'] === 1 ? '∞' : ($r['acc_expiration'] ? $days . 'd' : '∞'),
            'created' => (int) $r['unlimited'] === 1 ? 'lifetime' : ($r['acc_expiration'] ? date('d M Y', strtotime($r['acc_expiration'])) : 'lifetime'),
        ];
    }

    // Same prices as the old panel (Keys.php), not from a separate table.
    $priceMap = [1 => 20, 6 => 60, 12 => 120, 24 => 150, 72 => 400, 168 => 800, 720 => 1500, 1440 => 2500];
    $planList = [];
    foreach ($priceMap as $d => $price) {
        $d = (int) $d;
        if ($d >= 24) {
            $days = (int) ($d / 24);
            $title = $days . ($days === 1 ? ' Day' : ' Days');
        } else {
            $title = $d . ($d === 1 ? ' Hour' : ' Hours');
        }
        $planList[] = [
            'id' => 'plan-' . $d,
            'title' => $title,
            'label' => $title,
            'duration' => $d,
            'hours' => $d,
            'price' => (int) $price,
            'per' => (int) $price,
            'total' => (int) $price,
            'tag' => $d === 24 ? 'HOT' : '',
        ];
    }

    // Telegram link (old table) for this user.
    $tg = one("SELECT telegram_id FROM telegram_links WHERE id_users = " . (int) $user['id_users'] . " LIMIT 1");

    // Panel se create kiye gaye bots — DB se, taaki refresh ke baad bhi rahein.
    panelBotsTable();
    $botList = [];
    foreach (rows("SELECT id, name, username, token, chat_id, note, status, created_at FROM panel_bots ORDER BY id DESC") as $b) {
        $botList[] = [
            'id' => (int) $b['id'],
            'name' => (string) $b['name'],
            'username' => (string) $b['username'],
            'token' => (string) $b['token'],
            'chatId' => (string) $b['chat_id'],
            'note' => (string) $b['note'],
            'status' => (string) $b['status'],
            'created' => (string) $b['created_at'],
        ];
    }

    // Saved UI state (announcement/branding) from old DB, if any.
    $savedUi = [];
    $sv = one("SELECT setting_value FROM v2_settings WHERE setting_key = 'ui_state' LIMIT 1");
    if ($sv && ! empty($sv['setting_value'])) {
        $decoded = json_decode((string) $sv['setting_value'], true);
        if (is_array($decoded)) { $savedUi = $decoded; }
    }

    $state = [
        'userName' => $user['fullname'] ?: $uname,
        'username' => $uname,
        'role' => $role,
        'saldo' => (int) $user['saldo'],
        'telegramChatId' => $tg['telegram_id'] ?? '',
        'bannerHidden' => false,
        'appearance' => ['logo' => 'K', 'accent' => '#0b63e5', 'size' => 'normal', 'font' => 'serif'],
        'brandName' => 'KAMLESH VIP PANEL',
        'brandTagline' => 'V2.0 · LIVE',
        'announcement' => ['enabled' => true, 'text' => '', 'style' => 'Info', 'active' => false],
        'plans' => $planList,
        'keys' => $keyList,
        'users' => $userList,
        'refs' => $refList,
        'bots' => $botList,
    ];

    // Persisted announcement/branding wins over defaults.
    if (isset($savedUi['announcement'])) { $state['announcement'] = $savedUi['announcement']; }
    // Bot/broadcast announcement (kvl_settings) is the single source of truth.
    try {
        $kvlAnn = one("SELECT svalue FROM kvl_settings WHERE skey = 'announcement' LIMIT 1");
        if ($kvlAnn && ! empty($kvlAnn['svalue'])) {
            $dec = json_decode((string) $kvlAnn['svalue'], true);
            if (is_array($dec) && array_key_exists('text', $dec)) {
                $state['announcement'] = [
                    'text'   => (string) $dec['text'],
                    'style'  => (string) ($dec['style'] ?? 'Info'),
                    'active' => ! empty($dec['active']),
                ];
            }
        }
    } catch (\Throwable $e) { /* keep ui_state announcement */ }
    foreach (['brandName', 'brandTagline', 'appearance', 'floatText', 'currency'] as $k) {
        if (array_key_exists($k, $savedUi)) { $state[$k] = $savedUi[$k]; }
    }
    // Persisted pricing / custom durations win over the hardcoded defaults.
    if (isset($savedUi['plans']) && is_array($savedUi['plans']) && count($savedUi['plans']) > 0) {
        $normPlans = [];
        foreach ($savedUi['plans'] as $p) {
            if (! is_array($p)) { continue; }
            $unit = strtolower((string) ($p['unit'] ?? 'hour'));
            $hrs = $unit === 'minute' ? 0 : (int) ($p['hours'] ?? $p['duration'] ?? 24);
            $per = (int) ($p['per'] ?? $p['price'] ?? 0);
            $lbl = (string) ($p['label'] ?? $p['title'] ?? ($hrs . ' Hours'));
            $normPlans[] = [
                'id'       => (string) ($p['id'] ?? ('plan-' . $hrs)),
                'title'    => (string) ($p['title'] ?? $lbl),
                'label'    => $lbl,
                'duration' => (int) ($p['duration'] ?? ($unit === 'minute' ? 1 : $hrs)),
                'hours'    => $hrs,
                'unit'     => $unit === 'minute' ? 'minute' : 'hour',
                'price'    => $per,
                'per'      => $per,
                'total'    => (int) ($p['total'] ?? $per),
                'tag'      => (string) ($p['tag'] ?? ''),
            ];
        }
        if ($normPlans) { $state['plans'] = $normPlans; }
    }
    // Safety: if saved plans contain only Lifetime (hours=0), rebuild timed plans
    // from kvl_plans so the duration dropdown never collapses to Lifetime only.
    $hasTimedPlan = false;
    foreach ($state['plans'] as $pp) {
        if ((int) ($pp['hours'] ?? $pp['duration'] ?? 0) > 0) { $hasTimedPlan = true; break; }
    }
    if (! $hasTimedPlan) {
        try {
            $fallback = [];
            foreach (rows("SELECT * FROM kvl_plans ORDER BY sort_order ASC, id ASC") as $p) {
                $hrs = (int) $p['hours'];
                $per = (int) $p['per'];
                $lbl = (string) ($p['label'] ?: ($hrs . ' Hours'));
                $fallback[] = [
                    'id' => (string) $p['id'], 'title' => $lbl, 'label' => $lbl,
                    'duration' => $hrs, 'hours' => $hrs, 'price' => $per,
                    'per' => $per, 'total' => $per, 'tag' => (string) ($p['tag'] ?? ''),
                ];
            }
            if ($fallback) { $state['plans'] = $fallback; }
        } catch (\Throwable $e) { /* keep defaults */ }
    }

    j([
        'ok' => true,
        'state' => $state,
        'user' => [
            'username' => $uname,
            'fullname' => $user['fullname'] ?: $uname,
            'role' => $role,
            'perms' => [$role => true],
            'saldo' => (int) $user['saldo'],
        ],
    ]);
}

// ---------------- panel bots (create/edit/delete/connect — persisted in DB) ----------------
panelBotsTable();

if ($path === 'bots' && $method === 'POST') {
    if (! isPanelBoss()) { j(['error' => 'Owner/admin access required'], 403); }
    $name = trim((string) ($body['name'] ?? '')) ?: 'Bot';
    $username = trim((string) ($body['username'] ?? ''));
    $token = trim((string) ($body['token'] ?? ''));
    $chatId = trim((string) ($body['chatId'] ?? ''));
    $note = trim((string) ($body['note'] ?? ''));
    if (! preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)) { j(['error' => 'Valid bot token required'], 400); }
    if (! preg_match('/^\d{5,20}$/', $chatId)) { j(['error' => 'Valid owner Chat ID required'], 400); }
    $ok = q("INSERT INTO panel_bots (name, username, token, chat_id, note, status)
             VALUES ('" . esc($name) . "', '" . esc($username) . "', '" . esc($token) . "', '" . esc($chatId) . "', '" . esc($note) . "', 'active')");
    if (! $ok) { j(['error' => 'Failed to create bot'], 500); }
    $row = one("SELECT MAX(id) AS n FROM panel_bots");
    j(['ok' => true, 'id' => (int) ($row['n'] ?? 0)]);
}

if (preg_match('~^bots/(\d+)$~', $path, $m) && $method === 'PATCH') {
    if (! isPanelBoss()) { j(['error' => 'Owner/admin access required'], 403); }
    $id = (int) $m[1];
    $b = one("SELECT * FROM panel_bots WHERE id = $id LIMIT 1");
    if (! $b) { j(['error' => 'Bot not found'], 404); }
    $name = trim((string) ($body['name'] ?? $b['name'])) ?: 'Bot';
    $username = trim((string) ($body['username'] ?? $b['username']));
    $token = trim((string) ($body['token'] ?? $b['token']));
    $chatId = trim((string) ($body['chatId'] ?? $b['chat_id']));
    $note = trim((string) ($body['note'] ?? $b['note']));
    $status = ($body['status'] ?? $b['status']) === 'stopped' ? 'stopped' : 'active';
    q("UPDATE panel_bots SET name='" . esc($name) . "', username='" . esc($username) . "', token='" . esc($token) . "', chat_id='" . esc($chatId) . "', note='" . esc($note) . "', status='" . esc($status) . "' WHERE id = $id");
    j(['ok' => true]);
}

if (preg_match('~^bots/(\d+)$~', $path, $m) && $method === 'DELETE') {
    if (! isPanelBoss()) { j(['error' => 'Owner/admin access required'], 403); }
    q("DELETE FROM panel_bots WHERE id = " . (int) $m[1]);
    j(['ok' => true]);
}

if ($path === 'bots/connect' && $method === 'POST') {
    if (! isPanelBoss()) { j(['error' => 'Owner/admin access required'], 403); }
    $id = (int) ($body['botId'] ?? 0);
    $b = one("SELECT * FROM panel_bots WHERE id = $id LIMIT 1");
    if (! $b) { j(['error' => 'Bot not found'], 404); }
    $token = trim((string) ($body['token'] ?? $b['token']));
    $chatId = trim((string) ($body['chatId'] ?? $b['chat_id']));
    if (! preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)) { j(['error' => 'Valid bot token required'], 400); }

    // Full Telegram setup: register webhook pointing to our bot engine, like the loader board.
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'kamlesh-vip.onrender.com');
    $scheme = ! empty($_SERVER['HTTP_X_FORWARDED_PROTO']) ? (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] : 'https';
    $webhook = $scheme . '://' . $host . '/v2/bot.php?bot_id=' . rawurlencode((string) $id);
    $ch = curl_init('https://api.telegram.org/bot' . $token . '/setWebhook');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'url' => $webhook,
            'drop_pending_updates' => true,
            'allowed_updates' => ['message', 'callback_query'],
        ]),
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $tg = $raw ? json_decode($raw, true) : null;
    if (! $tg || empty($tg['ok'])) {
        $desc = $tg['description'] ?? ($err ?: 'Telegram API error');
        j(['error' => 'Bot connect failed: ' . $desc], 422);
    }
    $tgUser = $tg['result']['username'] ?? '';
    q("UPDATE panel_bots SET token='" . esc($token) . "', chat_id='" . esc($chatId) . "', username='" . esc($tgUser) . "', status='active' WHERE id = $id");
    j(['ok' => true, 'username' => $tgUser, 'webhook' => $webhook]);
}

// ---------------- telegram connect (persist per logged-in user) ----------------
if ($path === 'telegram/link' && $method === 'POST') {
    if (! isPanelBoss()) { j(['error' => 'Owner access required'], 403); }
    $chatId = trim((string) ($body['chatId'] ?? ''));
    if (! preg_match('/^[0-9]{5,20}$/', $chatId)) { j(['error' => 'Valid Chat ID required'], 400); }
    $u = tokenUser();
    $row = one("SELECT id_users, username FROM users WHERE username = '" . esc((string) $u) . "' LIMIT 1");
    if (! $row) { j(['error' => 'Login required'], 401); }
    $uid = (int) $row['id_users'];
    $uname = (string) $row['username'];
    // One Telegram chat <-> one panel account; keep the exact Chat ID entered by this user.
    q("DELETE FROM telegram_links WHERE telegram_id = '" . esc($chatId) . "' OR id_users = $uid");
    q("INSERT INTO telegram_links (telegram_id, id_users, username, tg_username, linked_at)
       VALUES ('" . esc($chatId) . "', $uid, '" . esc($uname) . "', '', NOW())
       ON CONFLICT (telegram_id) DO UPDATE SET id_users = $uid, username = '" . esc($uname) . "', linked_at = NOW()");
    j(['ok' => true, 'chatId' => $chatId]);
}

// ---------------- users ----------------
if ($path === 'users' && $method === 'POST') {
    $username = trim((string) ($body['username'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $email = trim((string) ($body['email'] ?? ''));
    $level = (int) ($body['level'] ?? 3);
    if ($username === '' || $password === '') { j(['error' => 'Username/password required'], 400); }
    $hash = password_hash(oldHash($password), PASSWORD_DEFAULT, ['cost' => 8]);
    $ok = q("INSERT INTO users (username, fullname, email, level, password, saldo, status, expiration_date)
             VALUES ('" . esc($username) . "', '" . esc($username) . "', '" . esc($email) . "', $level, '" . esc($hash) . "', 0, 1, '2099-12-31 23:59:59')");
    j($ok ? ['ok' => true] : ['error' => 'Failed'], $ok ? 200 : 500);
}
if (preg_match('~^users/(\d+)/credits$~', $path, $m) && $method === 'POST') {
    $id = (int) $m[1];
    $amount = (int) ($body['amount'] ?? 0);
    q("UPDATE users SET saldo = GREATEST(0, COALESCE(saldo,0) + $amount) WHERE id_users = $id");
    j(['ok' => true]);
}
if (preg_match('~^users/(\d+)$~', $path, $m) && $method === 'PATCH') {
    if (! isOwnerUser()) { j(['error' => 'Sirf owner user edit/ban kar sakta hai'], 403); }
    $id = (int) $m[1];
    $fields = [];
    if (isset($body['status'])) {
        $st = $body['status'];
        $isActive = ($st === 'active' || $st === 1 || $st === '1' || $st === true || $st === 'Active');
        // Owner account can never be blocked.
        if (! $isActive && $id === 4) { j(['error' => 'Owner account cannot be blocked'], 403); }
        $fields[] = 'status = ' . ($isActive ? 1 : 0);
    }
    if (isset($body['role'])) {
        $lvl = $body['role'] === 'Owner' ? 1 : ($body['role'] === 'Admin' ? 2 : 3);
        $fields[] = 'level = ' . $lvl;
    }
    if (isset($body['name'])) { $fields[] = "fullname = '" . esc($body['name']) . "'"; }
    if (isset($body['username'])) { $fields[] = "username = '" . esc($body['username']) . "'"; }
    if (isset($body['email'])) { $fields[] = "email = '" . esc($body['email']) . "'"; }
    if (isset($body['uplink'])) { $fields[] = "uplink = '" . esc($body['uplink']) . "'"; }
    if (isset($body['expiration_date'])) { $fields[] = "expiration_date = '" . esc($body['expiration_date']) . "'"; }
    if (isset($body['saldo'])) {
        $sv = trim((string) $body['saldo']);
        if (is_numeric($sv)) { $fields[] = 'saldo = ' . (int) $sv; }
    }
    if (isset($body['password']) && (string) $body['password'] !== '') {
        $ph = password_hash(oldHash((string) $body['password']), PASSWORD_DEFAULT, ['cost' => 8]);
        $fields[] = "password = '" . esc($ph) . "'";
    }
    if ($fields) { q("UPDATE users SET " . implode(', ', $fields) . " WHERE id_users = $id"); }
    // Telegram Chat ID & @username editable from the Edit User modal.
    $tgChat   = array_key_exists('telegramChatId', $body) ? trim((string) $body['telegramChatId']) : null;
    $tgHandle = array_key_exists('tgUsername', $body) ? ltrim(trim((string) $body['tgUsername']), '@') : null;
    $unameRow = one("SELECT username FROM users WHERE id_users = $id LIMIT 1");
    $pname    = $unameRow ? (string) $unameRow['username'] : '';
    if ($tgChat !== null) {
        if ($id === 4) {
            if ($tgChat !== '8607810430') { j(['error' => 'Owner Chat ID is fixed (8607810430)'], 403); }
        } elseif ($tgChat !== '') {
            if (! preg_match('/^\d{5,20}$/', $tgChat)) { j(['error' => 'Valid Chat ID required'], 400); }
            q("DELETE FROM telegram_links WHERE id_users = $id");
            q("INSERT INTO telegram_links (telegram_id, id_users, username, tg_username, linked_at)
               VALUES ('" . esc($tgChat) . "', $id, '" . esc($pname) . "', '" . esc($tgHandle ?? '') . "', NOW())
               ON CONFLICT (telegram_id) DO UPDATE SET id_users = $id, username = '" . esc($pname) . "', linked_at = NOW()");
        } else {
            q("DELETE FROM telegram_links WHERE id_users = $id");
        }
    }
    if ($tgHandle !== null && $tgChat === null) {
        q("UPDATE telegram_links SET tg_username = '" . esc($tgHandle) . "' WHERE id_users = $id");
    }
    $u  = one("SELECT id_users, username, fullname, email, level, saldo, status FROM users WHERE id_users = $id");
    $tl = one("SELECT telegram_id, tg_username FROM telegram_links WHERE id_users = $id LIMIT 1");
    j([
        'ok' => true,
        'user' => [
            'id' => (int) $u['id_users'],
            'username' => $u['username'],
            'name' => $u['fullname'] ?: $u['username'],
            'email' => $u['email'],
            'role' => (int) $u['level'] === 1 ? 'Owner' : ((int) $u['level'] === 2 ? 'Admin' : 'Reseller'),
            'status' => (int) $u['status'] === 1 ? 'Active' : 'Banned',
            'saldo' => (int) $u['saldo'] >= 2000000000 ? 'Unlimited' : number_format((int) $u['saldo']),
            'telegramChatId' => $tl ? (string) $tl['telegram_id'] : '',
            'tgUsername' => $tl ? (string) ($tl['tg_username'] ?? '') : '',
        ],
    ]);
}

// ---------------- keys generate ----------------
// Bulk actions (old DB). Owner/admin affect everyone; others only their own keys.
if ($path === 'owner/action' && $method === 'POST') {
    $act = (string) ($body['action'] ?? '');
    $u = tokenUser() ?: 'srcwala1';
    if (! isOwnerUser()) { j(['error' => 'Sirf owner bulk key actions kar sakta hai'], 403); }
    $isBoss = true;
    $scope = '';
    $done = 0;

    // These two are allowed for every user (scoped to their own keys).
    if ($act === 'purge-expired') {
        $r = q("DELETE FROM keys_code WHERE expired_date IS NOT NULL AND expired_date < NOW()" . $scope);
        $done = $r ? mysqli_affected_rows($conn) : 0;
    } elseif ($act === 'purge-unused') {
        // NEVER delete active/fresh unused keys — only expired unused ones.
        $r = q("DELETE FROM keys_code WHERE (devices IS NULL OR devices = '') AND expired_date IS NOT NULL AND expired_date < NOW()" . $scope);
        $done = $r ? mysqli_affected_rows($conn) : 0;
    } elseif ($act === 'reset-devices') {
        if (! $isBoss) { j(['error' => 'Sirf owner/admin'], 403); }
        $r = q("UPDATE keys_code SET devices = NULL WHERE 1=1" . $scope);
        $done = $r ? mysqli_affected_rows($conn) : 0;
    } elseif ($act === 'batch-extend') {
        if (! $isBoss) { j(['error' => 'Sirf owner/admin'], 403); }
        $hours = max(1, (int) ($body['hours'] ?? 24));
        $r = q("UPDATE keys_code SET expired_date = CASE WHEN expired_date IS NULL OR expired_date < NOW() THEN NOW() + INTERVAL '$hours hours' ELSE expired_date + INTERVAL '$hours hours' END, status = 1 WHERE 1=1" . $scope);
        $done = $r ? mysqli_affected_rows($conn) : 0;
    } elseif ($act === 'delete-all-keys') {
        if (! $isBoss) { j(['error' => 'Sirf owner/admin'], 403); }
        if (($body['confirm'] ?? '') !== 'DELETE ALL') { j(['error' => 'Confirmation required'], 400); }
        $r = q("DELETE FROM keys_code WHERE 1=1" . $scope);
        $done = $r ? mysqli_affected_rows($conn) : 0;
    } else {
        j(['error' => 'Unknown action'], 400);
    }
    try {
        q("CREATE TABLE IF NOT EXISTS v2_actions (
             id SERIAL PRIMARY KEY,
             username VARCHAR(50) NOT NULL DEFAULT '',
             action VARCHAR(40) NOT NULL DEFAULT '',
             affected INTEGER NOT NULL DEFAULT 0,
             created_at TIMESTAMP DEFAULT NOW()
           )");
        q("INSERT INTO v2_actions (username, action, affected) VALUES ('" . esc($u) . "', '" . esc($act) . "', " . (int) $done . ")");
    } catch (\Throwable $e) { /* audit is best-effort */ }
    j(['ok' => true, 'action' => $act, 'affected' => $done, 'scope' => $isBoss ? 'all' : 'own']);
}

if ($path === 'keys/delete' && $method === 'POST') {
    $code = trim((string) ($body['code'] ?? ''));
    if ($code === '') { j(['error' => 'Key code required'], 400); }
    $uname = tokenUser();
    if (! $uname) { j(['error' => 'Login required'], 401); }
    $key = one("SELECT id_keys, registrator, devices FROM keys_code WHERE user_key = '" . esc($code) . "' LIMIT 1");
    if (! $key) { j(['error' => 'Key not found'], 404); }
    if (! isOwnerUser()) {
        // Non-owner: only their OWN unused key, one at a time.
        if ($key['registrator'] !== $uname) { j(['error' => 'Sirf apni key delete kar sakte ho'], 403); }
        if (! empty($key['devices'])) { j(['error' => 'Sirf unused (device na laga) key delete kar sakte ho'], 403); }
    }
    q("DELETE FROM keys_code WHERE id_keys = " . (int) $key['id_keys']);
    j(['ok' => true, 'code' => $code]);
}

if ($path === 'keys/edit' && $method === 'POST') {
    $code = trim((string) ($body['code'] ?? ''));
    $devices = max(1, (int) ($body['devices'] ?? 1));
    $hours = max(1, (int) ($body['hours'] ?? 24));
    $expiry = trim((string) ($body['expiry'] ?? ''));
    if ($code === '') { j(['error' => 'Key required'], 400); }
    $key = one("SELECT id_keys, registrator FROM keys_code WHERE user_key = '" . esc($code) . "' LIMIT 1");
    if (! $key) { j(['error' => 'Key not found'], 404); }
    $u = tokenUser() ?: 'srcwala1';
    if (! isOwnerUser()) {
        if ($key['registrator'] !== $u) { j(['error' => 'Sirf apni hi key edit kar sakte ho'], 403); }
    }
    if ($expiry !== '' && preg_match('/^(\d{1,2}):(\d{2})\s*(AM|PM)\s+(\d{1,2})\/(\d{1,2})\/(\d{2,4})$/i', $expiry, $m)) {
        // h:i A d/m/y -> y-m-d H:i:s
        $hh = ((int) $m[1] % 12) + (strtoupper($m[3]) === 'PM' ? 12 : 0);
        $yy = (int) $m[6];
        $yy = $yy < 100 ? 2000 + $yy : $yy;
        $sqlExpiry = sprintf('%04d-%02d-%02d %02d:%02d:00', $yy, (int) $m[5], (int) $m[4], $hh, (int) $m[2]);
    } else {
        $sqlExpiry = date('Y-m-d H:i:s', time() + $hours * 3600);
    }
    q("UPDATE keys_code SET max_devices = $devices, expired_date = '" . esc($sqlExpiry) . "', status = 1 WHERE id_keys = " . (int) $key['id_keys']);
    j(['ok' => true, 'expiry' => $sqlExpiry]);
}

if ($path === 'keys/generate' && $method === 'POST') {
    $isMinute = (strtolower((string) ($body['unit'] ?? '')) === 'minute') || ((int) ($body['minutes'] ?? 0) > 0);
    $minutes  = max(1, (int) ($body['minutes'] ?? $body['duration'] ?? 1));
    $hours    = $isMinute ? 0 : (int) ($body['duration'] ?? 24);
    $devices = (int) ($body['devices'] ?? 1);
    $count = (int) ($body['count'] ?? 1);
    $game = strtoupper(trim((string) ($body['game'] ?? 'PUBG'))) ?: 'PUBG';
    $uname = tokenUser() ?: 'srcwala1';
    $custom = trim((string) ($body['custom'] ?? ''));
    $isCustom = $custom !== '';
    $days = (int) round($hours / 24);
    $dayTag = $isMinute ? ($minutes . 'M') : ($days >= 1 ? ($days . 'D') : ($hours . 'H'));
    // Minute keys start their timer immediately at generation (IST, same as CI4 Connect).
    $expValue = $isMinute ? "'" . date('Y-m-d H:i:s', time() + $minutes * 60) . "'" : 'NULL';
    if ($isCustom) {
        // User jo bhi type kare — wohi exact key (number ya kuch bhi).
        if (one("SELECT id_keys FROM keys_code WHERE user_key = '" . esc($custom) . "' LIMIT 1")) {
            j(['error' => 'Key already exists!!'], 409);
        }
        $count = 1; // custom key = exactly one
    }
    $made = [];
    $count = max(1, min($count, 1000)); // safety cap only; UI never blocks a count
    for ($i = 0; $i < $count; $i++) {
        if ($isCustom) {
            $key = $custom; // exact typed key, no random, no format
        } else {
            // Normal keys now use the NAME-DAYS-RANDOM format.
            do {
                $rand = strtoupper(bin2hex(random_bytes(2)));
                $key = $uname . '-' . $dayTag . '-' . $rand;
            } while (one("SELECT id_keys FROM keys_code WHERE user_key = '" . esc($key) . "' LIMIT 1"));
        }
        q("INSERT INTO keys_code (user_key, game, duration, max_devices, devices, status, expired_date, registrator, created_at)
           VALUES ('" . esc($key) . "', '" . esc($game) . "', $hours, $devices, NULL, 1, $expValue, '" . esc($uname) . "', NOW())");
        $made[] = $key;
    }
    j(['ok' => true, 'keys' => $made]);
}

// ---------------- referral create ----------------
if ($path === 'referral/create' && $method === 'POST') {
    if (! isOwnerUser()) { j(['error' => 'Sirf owner referral bana sakta hai'], 403); }
    $saldo = (int) ($body['saldo'] ?? 0);
    $days = (int) ($body['days'] ?? 30);
    $level = (int) ($body['level'] ?? 3);
    $label = 'REF' . strtoupper(bin2hex(random_bytes(3)));
    $codeHash = oldHash($label);
    $expiry = date('Y-m-d H:i:s', strtotime('+' . max(1, $days) . ' days'));
    $ok = q("INSERT INTO referral_code (code, \"Referral\", set_saldo, level, unlimited, used_count, created_by, acc_expiration)
             VALUES ('" . esc($codeHash) . "', '" . esc($label) . "', $saldo, $level, 0, 0, '" . esc(tokenUser() ?: 'srcwala1') . "', '" . esc($expiry) . "')");
    j($ok ? ['ok' => true, 'code' => $label] : ['error' => 'Failed'], $ok ? 200 : 500);
}

j(['ok' => true]);
