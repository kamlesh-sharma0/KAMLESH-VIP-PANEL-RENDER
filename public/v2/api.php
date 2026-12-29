<?php
/**
 * V2 UI API — Ashish-style backend (no Telegram bot system).
 * Serves the current V2 interface on top of the classic CI4 / Ashish DB schema:
 * users, keys_code, referral_code, history, credit, onoff, lib, modname, Feature, _ftext.
 */

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once dirname(__DIR__, 2) . '/app/Database/db_bootstrap.php';

$conn = $GLOBALS['km_conn'] ?? null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path   = trim((string) ($_GET['p'] ?? ''), '/');
$body   = json_decode(file_get_contents('php://input') ?: '{}', true);
if (! is_array($body)) { $body = []; }

function j($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Exact same hash scheme as Ashish/Kamlesh CI4 (create_password). */
function oldHash(string $password): string
{
    return md5('XquxmymXDtWRA66D' . $password);
}

function esc($v): string
{
    return (string) mysqli_real_escape_string($GLOBALS['km_conn'], (string) $v);
}

function q(string $sql)
{
    return mysqli_query($GLOBALS['km_conn'], $sql);
}

function one(string $sql): ?array
{
    $r = q($sql);
    if (! $r) { return null; }
    $row = mysqli_fetch_assoc($r);
    return is_array($row) ? $row : null;
}

function rows(string $sql): array
{
    $r = q($sql);
    $out = [];
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) { $out[] = $row; }
    }
    return $out;
}

function v2SettingsTable(): void
{
    static $done = false;
    if ($done) { return; }
    $done = true;
    q("CREATE TABLE IF NOT EXISTS v2_settings (
         setting_key VARCHAR(64) PRIMARY KEY,
         setting_value TEXT,
         updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
       )");
}

function tok(string $username): string
{
    v2SettingsTable();
    $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    q("INSERT INTO v2_tokens (token, username, created_at) VALUES ('" . esc($token) . "', '" . esc($username) . "', NOW())
       ON CONFLICT (token) DO UPDATE SET username = EXCLUDED.username");
    return $token;
}

function tokenUser(): ?string
{
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (! preg_match('/Bearer\s+([A-Za-z0-9_-]{16,128})/', $auth, $m)) { return null; }
    try {
        v2SettingsTable();
        $row = one("SELECT username FROM v2_tokens WHERE token = '" . esc($m[1]) . "' LIMIT 1");
        return $row ? (string) $row['username'] : null;
    } catch (\Throwable $e) { return null; }
}

function isOwnerUser(): bool
{
    $u = tokenUser();
    if (! $u) { return false; }
    $row = one("SELECT id_users, level FROM users WHERE username = '" . esc($u) . "' LIMIT 1");
    return $row && (int) $row['id_users'] === 4 && (int) $row['level'] === 1;
}

function isAdminUser(): bool
{
    $u = tokenUser();
    if (! $u) { return false; }
    $row = one("SELECT id_users, level FROM users WHERE username = '" . esc($u) . "' LIMIT 1");
    return $row && (int) $row['id_users'] !== 4 && (int) $row['level'] === 2;
}

/** Usernames of resellers created through this admin's referral codes. */
function downlineUsers(string $u): array
{
    $out = [];
    foreach (rows("SELECT username FROM users WHERE uplink = '" . esc($u) . "'") as $r) {
        $out[] = (string) $r['username'];
    }
    return $out;
}

/** Usernames whose keys/admin may see/edit: self + downline (for admin). */
function visibleKeyOwners(string $u, bool $isOwner, bool $isAdmin): array
{
    if ($isOwner) { return []; } // empty = no filter (all)
    $owners = [$u];
    if ($isAdmin) { $owners = array_merge($owners, downlineUsers($u)); }
    return $owners;
}

// Auth tokens table (random DB-backed tokens, no bot).
v2SettingsTable();
q("CREATE TABLE IF NOT EXISTS v2_tokens (
    token TEXT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT NOW()
  )");

if (! $GLOBALS['km_conn']) { j(['error' => 'DB unavailable'], 500); }

// ---------------- auth ----------------
if ($path === 'auth/login' && $method === 'POST') {
    $username = trim((string) ($body['username'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $u = one("SELECT * FROM users WHERE username = '" . esc($username) . "' LIMIT 1");
    if (! $u || empty($u['password']) || ! password_verify(oldHash($password), (string) $u['password'])) {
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
        'perms' => [(int) $u['level'] === 1 ? 'owner' : ((int) $u['level'] === 2 ? 'admin' : 'reseller') => true],
        'saldo' => (int) $u['saldo'],
    ]]);
}

if ($path === 'auth/register' && $method === 'POST') {
    $username = trim((string) ($body['username'] ?? ''));
    $email    = trim((string) ($body['email'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $referral = trim((string) ($body['referral'] ?? ''));
    if ($username === '' || $password === '' || $email === '' || $referral === '') {
        j(['error' => 'Username, email, password aur referral code required'], 400);
    }
    if (! preg_match('/^[A-Za-z0-9_-]{4,25}$/', $username)) { j(['error' => 'Username invalid (4-25, letters/numbers/_/-)'], 400); }
    if (strlen($password) < 6) { j(['error' => 'Password min 6 characters'], 400); }
    if (one("SELECT id_users FROM users WHERE username = '" . esc($username) . "'")) {
        j(['error' => 'Username already taken'], 409);
    }
    $ref = one("SELECT * FROM referral_code WHERE code = '" . esc(oldHash($referral)) . "' LIMIT 1");
    if (! $ref) { j(['error' => 'Wrong referral code'], 400); }
    if (empty($ref['unlimited']) && ! empty($ref['used_by'])) {
        j(['error' => 'Referral code already used'], 400);
    }
    $level = (int) ($ref['level'] ?? 3);
    $saldo = (int) ($ref['set_saldo'] ?? 0);
    $expiry = ! empty($ref['acc_expiration']) ? (string) $ref['acc_expiration'] : date('Y-m-d H:i:s', strtotime('+30 days'));
    $ph = password_hash(oldHash($password), PASSWORD_DEFAULT, ['cost' => 8]);
    $uplink = (string) ($ref['created_by'] ?? '');
    $ok = q("INSERT INTO users (username, fullname, email, level, password, saldo, status, expiration_date, uplink)
             VALUES ('" . esc($username) . "', '" . esc($username) . "', '" . esc($email) . "', $level, '" . esc($ph) . "', $saldo, 1, '" . esc($expiry) . "', '" . esc($uplink) . "')");
    if (! $ok) { j(['error' => 'Registration failed'], 500); }
    if (empty($ref['unlimited'])) {
        q("UPDATE referral_code SET used_count = COALESCE(used_count,0) + 1, used_by = '" . esc($username) . "' WHERE id_reff = " . (int) $ref['id_reff']);
    }
    j(['ok' => true, 'token' => tok($username)]);
}

if ($path === 'auth/logout') {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+([A-Za-z0-9_-]{16,128})/', $auth, $m)) {
        q("DELETE FROM v2_tokens WHERE token = '" . esc($m[1]) . "'");
    }
    j(['ok' => true]);
}

if ($method !== 'GET' && ! in_array($path, ['auth/login', 'auth/register', 'auth/logout'], true)) {
    if (! tokenUser()) { j(['error' => 'Login required'], 401); }
}

// ---------------- bootstrap (full UI state from Ashish-style DB) ----------------
if ($path === 'bootstrap') {
    if ($method === 'PUT') {
        v2SettingsTable();
        $st = $body['state'] ?? [];
        $plansIn = is_array($st['plans'] ?? null) ? $st['plans'] : [];
        $hasTimed = false;
        foreach ($plansIn as $pp) {
            if (is_array($pp) && (int) ($pp['hours'] ?? $pp['duration'] ?? 0) > 0) { $hasTimed = true; break; }
        }
        if (! $hasTimed) { j(['error' => 'Kam az kam ek timed (non-lifetime) plan rakho'], 400); }
        $json = json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // Announcement is owner-only — non-owners cannot overwrite it.
        if (! isOwnerUser()) { unset($st['announcement']); $json = json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
        q("DELETE FROM v2_settings WHERE setting_key = 'ui_state'");
        q("INSERT INTO v2_settings (setting_key, setting_value) VALUES ('ui_state', '" . esc($json) . "')");
        if (isOwnerUser() && isset($st['announcement']) && is_array($st['announcement'])) {
            $ann = json_encode([
                'text'   => (string) ($st['announcement']['text'] ?? ''),
                'style'  => (string) ($st['announcement']['style'] ?? 'Info'),
                'active' => ! empty($st['announcement']['active']),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            q("CREATE TABLE IF NOT EXISTS v2_announcement (id INT PRIMARY KEY, value TEXT)");
            q("INSERT INTO v2_announcement (id, value) VALUES (1, '" . esc($ann) . "')
               ON CONFLICT (id) DO UPDATE SET value = EXCLUDED.value");
        }
        j(['ok' => true]);
    }

    $uname = tokenUser();
    if (! $uname) { j(['error' => 'Login required'], 401); }
    $user = one("SELECT * FROM users WHERE username = '" . esc($uname) . "' LIMIT 1");
    if (! $user) { j(['error' => 'Login required'], 401); }
    $level = (int) $user['level'];
    $role = $level === 1 ? 'owner' : ($level === 2 ? 'admin' : 'reseller');
    $isOwnerOnly = isOwnerUser();
    $isAdminOnly = isAdminUser();
    $visibleOwners = visibleKeyOwners($uname, $isOwnerOnly, $isAdminOnly);

    // Ashish pricing/duration map.
    $priceMap = [1 => 20, 6 => 60, 12 => 120, 24 => 150, 72 => 400, 168 => 800, 720 => 1500, 1440 => 2500];
    $planList = [];
    foreach ($priceMap as $d => $price) {
        $d = (int) $d;
        $title = $d >= 24 ? ((int) ($d / 24)) . ' Days' : $d . ' Hours';
        if ($d === 24) { $title = '1 Day'; }
        $planList[] = [
            'id' => 'plan-' . $d, 'title' => $title, 'label' => $title,
            'duration' => $d, 'hours' => $d, 'price' => (int) $price,
            'per' => (int) $price, 'total' => (int) $price,
            'tag' => $d === 24 ? 'HOT' : '',
        ];
    }

    // Keys: owner sees all; admin sees own + downline resellers' keys; reseller own only.
    if ($isOwnerOnly) {
        $keys = rows("SELECT user_key, game, duration, max_devices, devices, status, expired_date, registrator, created_at
                      FROM keys_code ORDER BY id_keys DESC");
    } else {
        $in = implode(', ', array_map(fn($o) => "'" . esc($o) . "'", $visibleOwners));
        $keys = rows("SELECT user_key, game, duration, max_devices, devices, status, expired_date, registrator, created_at
                      FROM keys_code WHERE registrator IN ($in) ORDER BY id_keys DESC");
    }
    $keyList = [];
    foreach ($keys as $k) {
        $hrs = (int) $k['duration'];
        $label = $hrs >= 24 ? ((int) ($hrs / 24)) . ' Days' : $hrs . ' Hours';
        if ($hrs === 24) { $label = '1 Day'; }
        if ($hrs === 0) { $label = 'Lifetime'; }
        $used = $k['devices'] ? count(array_filter(explode(',', (string) $k['devices']))) : 0;
        $max  = (int) $k['max_devices'];
        $expireTs = ! empty($k['expired_date']) ? strtotime((string) $k['expired_date']) : 0;
        $st = $expireTs > 0 && $expireTs <= time() ? 'expired'
            : (($used > 0 && (int) $k['status'] === 1) ? 'active' : 'unused');
        $createdAt = ! empty($k['created_at']) ? strtotime((string) $k['created_at']) : 0;
        $age = $createdAt > 0 ? (time() - $createdAt) : 0;
        $created = $age < 60 ? 'just now' : ($age < 3600 ? floor($age / 60) . ' min ago'
            : ($age < 86400 ? floor($age / 3600) . ' hours ago' : floor($age / 86400) . ' days ago'));
        $keyList[] = [
            'id' => $k['user_key'], 'code' => $k['user_key'],
            'game' => ! empty($k['game']) ? $k['game'] : 'PUBG',
            'planLabel' => $label, 'hours' => $hrs,
            'devices' => $used, 'max' => $max, 'status' => $st,
            'created' => $created,
            'expiry' => $expireTs > 0 ? date('h:i A d/m/y', $expireTs) : 'Not Started',
        ];
    }

    // Users list: owner sees all, admin sees self + own referred resellers only.
    $userList = [];
    if ($isOwnerOnly || $isAdminOnly) {
        $userSql = $isOwnerOnly
            ? "SELECT id_users, username, fullname, email, level, saldo, status, expiration_date, uplink FROM users ORDER BY id_users"
            : "SELECT id_users, username, fullname, email, level, saldo, status, expiration_date, uplink FROM users
               WHERE username = '" . esc($uname) . "' OR uplink = '" . esc($uname) . "' ORDER BY id_users";
        foreach (rows($userSql) as $u) {
            $kc = one("SELECT COUNT(*) AS n FROM keys_code WHERE registrator = '" . esc($u['username']) . "'");
            $saldo = (int) $u['saldo'];
            $userList[] = [
                'id' => (int) $u['id_users'], 'username' => $u['username'],
                'name' => $u['fullname'] ?: $u['username'], 'fullname' => $u['fullname'] ?: $u['username'],
                'email' => $u['email'], 'uplink' => $u['uplink'] ?? '', 'expiration_date' => $u['expiration_date'] ?? '',
                'telegramChatId' => '', 'tgUsername' => '', 'linkedAt' => '',
                'role' => (int) $u['level'] === 1 ? 'Owner' : ((int) $u['level'] === 2 ? 'Admin' : 'Reseller'),
                'level' => (int) $u['level'],
                'keys' => $kc ? (int) $kc['n'] : 0,
                'saldo' => $saldo >= 2000000000 ? 'Unlimited' : number_format($saldo),
                'status' => (int) $u['status'] === 1 ? 'Active' : 'Banned',
            ];
        }
    }

    // Referral codes: owner sees all, admin sees only the ones they created.
    $refList = [];
    if ($isOwnerOnly || $isAdminOnly) {
        $refSql = $isOwnerOnly
            ? "SELECT id_reff, \"Referral\", set_saldo, level, unlimited, used_count, used_by, acc_expiration FROM referral_code ORDER BY id_reff"
            : "SELECT id_reff, \"Referral\", set_saldo, level, unlimited, used_count, used_by, acc_expiration FROM referral_code WHERE created_by = '" . esc($uname) . "' ORDER BY id_reff";
        foreach (rows($refSql) as $r) {
            $days = ! empty($r['acc_expiration']) ? max(0, (int) floor((strtotime((string) $r['acc_expiration']) - time()) / 86400)) : 0;
            $refList[] = [
                'id' => (int) $r['id_reff'], 'code' => $r['Referral'],
                'saldo' => (int) $r['set_saldo'],
                'level' => (int) $r['level'] === 1 ? 'Owner' : ((int) $r['level'] === 2 ? 'Admin' : 'Reseller'),
                'levelNum' => (int) $r['level'],
                'unlimited' => (int) $r['unlimited'] === 1,
                'used' => (int) $r['used_count'], 'usedBy' => $r['used_by'],
                'expiry' => $r['acc_expiration'],
                'days' => (int) $r['unlimited'] === 1 ? '∞' : ($r['acc_expiration'] ? $days . 'd' : '∞'),
                'created' => (int) $r['unlimited'] === 1 ? 'lifetime' : ($r['acc_expiration'] ? date('d M Y', strtotime((string) $r['acc_expiration'])) : 'lifetime'),
            ];
        }
    }

    $savedUi = [];
    $sv = one("SELECT setting_value FROM v2_settings WHERE setting_key = 'ui_state' LIMIT 1");
    if ($sv && ! empty($sv['setting_value'])) {
        $decoded = json_decode((string) $sv['setting_value'], true);
        if (is_array($decoded)) { $savedUi = $decoded; }
    }
    $ann = ['enabled' => true, 'text' => '', 'style' => 'Info', 'active' => false];
    try {
        $ar = one("SELECT value FROM v2_announcement WHERE id = 1 LIMIT 1");
        if ($ar && ! empty($ar['value'])) {
            $dec = json_decode((string) $ar['value'], true);
            if (is_array($dec)) { $ann = ['text' => (string) ($dec['text'] ?? ''), 'style' => (string) ($dec['style'] ?? 'Info'), 'active' => ! empty($dec['active']), 'enabled' => true]; }
        }
    } catch (\Throwable $e) {}

    $state = [
        'userName' => $user['fullname'] ?: $user['username'],
        'username' => $user['username'], 'role' => $role,
        'saldo' => (int) $user['saldo'],
        'telegramChatId' => '', 'bannerHidden' => false,
        'appearance' => ['logo' => 'K', 'accent' => '#0b63e5', 'size' => 'normal', 'font' => 'serif'],
        'brandName' => 'KAMLESH VIP PANEL', 'brandTagline' => 'V2.0 · LIVE',
        'announcement' => $ann, 'plans' => $planList,
        'keys' => $keyList, 'users' => $userList, 'refs' => $refList, 'bots' => [],
    ];
    // Announcement always comes from the owner-controlled v2_announcement table.
    // Non-owners cannot override it via ui_state.
    if ($isOwnerOnly && isset($savedUi['announcement'])) { $state['announcement'] = $savedUi['announcement']; }
    foreach (['brandName', 'brandTagline', 'appearance', 'floatText', 'currency'] as $k) {
        if (array_key_exists($k, $savedUi)) { $state[$k] = $savedUi[$k]; }
    }

    j([
        'ok' => true, 'state' => $state,
        'user' => [
            'username' => $user['username'], 'fullname' => $user['fullname'] ?: $user['username'],
            'role' => $role, 'perms' => [$role => true], 'saldo' => (int) $user['saldo'],
        ],
    ]);
}

// ---------------- users ----------------
if ($path === 'users' && $method === 'POST') {
    if (! isOwnerUser()) { j(['error' => 'Sirf owner user bana sakta hai'], 403); }
    $username = trim((string) ($body['username'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $email    = trim((string) ($body['email'] ?? ''));
    $level    = (int) ($body['level'] ?? 3);
    if ($username === '' || $password === '') { j(['error' => 'Username/password required'], 400); }
    $ph = password_hash(oldHash($password), PASSWORD_DEFAULT, ['cost' => 8]);
    $ok = q("INSERT INTO users (username, fullname, email, level, password, saldo, status, expiration_date)
             VALUES ('" . esc($username) . "', '" . esc($username) . "', '" . esc($email) . "', $level, '" . esc($ph) . "', 0, 1, '2099-12-31 23:59:59')");
    j($ok ? ['ok' => true] : ['error' => 'Failed'], $ok ? 200 : 500);
}

if (preg_match('~^users/(\d+)/credits$~', $path, $m) && $method === 'POST') {
    if (! isOwnerUser()) { j(['error' => 'Sirf owner'], 403); }
    $id = (int) $m[1];
    $amount = (int) ($body['amount'] ?? 0);
    q("UPDATE users SET saldo = GREATEST(0, COALESCE(saldo,0) + $amount) WHERE id_users = $id");
    j(['ok' => true]);
}

if (preg_match('~^users/(\d+)$~', $path, $m) && $method === 'PATCH') {
    $isOwner = isOwnerUser();
    $isAdmin = isAdminUser();
    if (! $isOwner && ! $isAdmin) { j(['error' => 'Sirf owner/admin user edit/ban kar sakta hai'], 403); }
    $id = (int) $m[1];
    $target = one("SELECT id_users, username, level, uplink FROM users WHERE id_users = $id LIMIT 1");
    if (! $target) { j(['error' => 'User nahi mila'], 404); }
    // Admin can only ban/unban their own referred resellers (level 3, uplink = admin).
    if ($isAdmin) {
        if ((int) $target['level'] !== 3 || $target['uplink'] !== tokenUser()) {
            j(['error' => 'Admin sirf apne referral se bane reseller ko ban kar sakta hai'], 403);
        }
        if (! array_key_exists('status', $body)) { j(['error' => 'Admin sirf status (ban/unban) badal sakta hai'], 403); }
    }
    $fields = [];
    if (isset($body['status'])) {
        $st = $body['status'];
        $isActive = ($st === 'active' || $st === 1 || $st === '1' || $st === true || $st === 'Active');
        if (! $isActive && $id === 4) { j(['error' => 'Owner account cannot be blocked'], 403); }
        $fields[] = 'status = ' . ($isActive ? 1 : 0);
    }
    if (isset($body['role'])) {
        $fields[] = 'level = ' . ($body['role'] === 'Owner' ? 1 : ($body['role'] === 'Admin' ? 2 : 3));
    }
    foreach (['name' => 'fullname', 'username' => 'username', 'email' => 'email', 'uplink' => 'uplink', 'expiration_date' => 'expiration_date'] as $key => $col) {
        if (isset($body[$key])) { $fields[] = "$col = '" . esc(trim((string) $body[$key])) . "'"; }
    }
    if (isset($body['saldo']) && is_numeric($body['saldo'])) {
        $fields[] = 'saldo = ' . (int) $body['saldo'];
    }
    if (isset($body['password']) && (string) $body['password'] !== '') {
        $fields[] = "password = '" . esc(password_hash(oldHash((string) $body['password']), PASSWORD_DEFAULT, ['cost' => 8])) . "'";
    }
    if ($fields) { q("UPDATE users SET " . implode(', ', $fields) . " WHERE id_users = $id"); }
    $u = one("SELECT id_users, username, fullname, email, level, saldo, status FROM users WHERE id_users = $id");
    j([
        'ok' => true,
        'user' => [
            'id' => (int) $u['id_users'], 'username' => $u['username'],
            'name' => $u['fullname'] ?: $u['username'], 'email' => $u['email'],
            'role' => (int) $u['level'] === 1 ? 'Owner' : ((int) $u['level'] === 2 ? 'Admin' : 'Reseller'),
            'status' => (int) $u['status'] === 1 ? 'Active' : 'Banned',
            'saldo' => (int) $u['saldo'] >= 2000000000 ? 'Unlimited' : number_format((int) $u['saldo']),
            'telegramChatId' => '', 'tgUsername' => '',
        ],
    ]);
}

// ---------------- delete user (owner any / admin own referred resellers) ----------------
if (preg_match('~^users/(\d+)$~', $path, $m) && $method === 'DELETE') {
    $isOwner = isOwnerUser();
    $isAdmin = isAdminUser();
    if (! $isOwner && ! $isAdmin) { j(['error' => 'Sirf owner/admin user delete kar sakta hai'], 403); }
    $id = (int) $m[1];
    if ($id === 4) { j(['error' => 'Owner account delete nahi ho sakta'], 403); }
    $target = one("SELECT id_users, username, level, uplink FROM users WHERE id_users = $id LIMIT 1");
    if (! $target) { j(['error' => 'User nahi mila'], 404); }
    if ($isAdmin && ((int) $target['level'] !== 3 || $target['uplink'] !== tokenUser())) {
        j(['error' => 'Admin sirf apne referral se bane reseller ko delete kar sakta hai'], 403);
    }
    $tuname = (string) $target['username'];
    q("DELETE FROM keys_code WHERE registrator = '" . esc($tuname) . "'");
    q("DELETE FROM v2_tokens WHERE username = '" . esc($tuname) . "'");
    q("DELETE FROM users WHERE id_users = $id");
    j(['ok' => true, 'deleted' => $tuname]);
}

// ---------------- keys generate ----------------
if ($path === 'keys/generate' && $method === 'POST') {
    $hours   = (int) ($body['duration'] ?? 24);
    $devices = max(1, (int) ($body['devices'] ?? 1));
    $count   = max(1, min((int) ($body['count'] ?? 1), 1000));
    $game    = strtoupper(trim((string) ($body['game'] ?? 'PUBG'))) ?: 'PUBG';
    $uname   = tokenUser();
    $custom  = trim((string) ($body['custom'] ?? ''));
    $isCustom = $custom !== '';
    $days = (int) round($hours / 24);
    $dayTag = $days >= 1 ? ($days . 'D') : ($hours . 'H');
    if ($isCustom) {
        if (one("SELECT id_keys FROM keys_code WHERE user_key = '" . esc($custom) . "' LIMIT 1")) {
            j(['error' => 'Key already exists!!'], 409);
        }
        $count = 1;
    }
    $made = [];
    for ($i = 0; $i < $count; $i++) {
        if ($isCustom) {
            $key = $custom;
        } else {
            do {
                $rand = strtoupper(bin2hex(random_bytes(2)));
                $key = $uname . '-' . $dayTag . '-' . $rand;
            } while (one("SELECT id_keys FROM keys_code WHERE user_key = '" . esc($key) . "' LIMIT 1"));
        }
        q("INSERT INTO keys_code (user_key, game, duration, max_devices, devices, status, expired_date, registrator, created_at)
           VALUES ('" . esc($key) . "', '" . esc($game) . "', $hours, $devices, NULL, 1, NULL, '" . esc($uname) . "', NOW())");
        $made[] = $key;
    }
    j(['ok' => true, 'keys' => $made]);
}

// ---------------- owner bulk actions ----------------
if ($path === 'owner/action' && $method === 'POST') {
    $act = (string) ($body['action'] ?? '');
    if (! isOwnerUser()) { j(['error' => 'Sirf owner bulk key actions kar sakta hai'], 403); }
    $u = tokenUser() ?: '';
    $done = 0;
    if ($act === 'purge-expired') {
        q("DELETE FROM keys_code WHERE expired_date IS NOT NULL AND expired_date < NOW()");
    } elseif ($act === 'purge-unused') {
        q("DELETE FROM keys_code WHERE (devices IS NULL OR devices = '') AND expired_date IS NOT NULL AND expired_date < NOW()");
    } elseif ($act === 'reset-devices') {
        q("UPDATE keys_code SET devices = NULL WHERE 1=1");
    } elseif ($act === 'batch-extend') {
        $hours = max(1, (int) ($body['hours'] ?? 24));
        q("UPDATE keys_code SET expired_date = CASE WHEN expired_date IS NULL OR expired_date < NOW() THEN NOW() + INTERVAL '$hours hours' ELSE expired_date + INTERVAL '$hours hours' END, status = 1 WHERE 1=1");
    } elseif ($act === 'delete-all-keys') {
        if (($body['confirm'] ?? '') !== 'DELETE ALL') { j(['error' => 'Confirmation required'], 400); }
        q("DELETE FROM keys_code WHERE 1=1");
    } else {
        j(['error' => 'Unknown action'], 400);
    }
    $done = mysqli_affected_rows($GLOBALS['km_conn']);
    j(['ok' => true, 'action' => $act, 'affected' => $done, 'scope' => 'all']);
}

if ($path === 'keys/delete' && $method === 'POST') {
    $code = trim((string) ($body['code'] ?? ''));
    if ($code === '') { j(['error' => 'Key code required'], 400); }
    $uname = tokenUser();
    if (! $uname) { j(['error' => 'Login required'], 401); }
    $key = one("SELECT id_keys, registrator, devices FROM keys_code WHERE user_key = '" . esc($code) . "' LIMIT 1");
    if (! $key) { j(['error' => 'Key not found'], 404); }
    if (! isOwnerUser()) {
        $allowed = visibleKeyOwners($uname, false, isAdminUser());
        if (! in_array((string) $key['registrator'], $allowed, true)) {
            j(['error' => 'Sirf apni ya apne reseller ki key delete kar sakte ho'], 403);
        }
        if (! empty($key['devices'])) { j(['error' => 'Sirf unused (device na laga) key delete kar sakte ho'], 403); }
    }
    q("DELETE FROM keys_code WHERE id_keys = " . (int) $key['id_keys']);
    j(['ok' => true, 'code' => $code]);
}

if ($path === 'keys/edit' && $method === 'POST') {
    $code = trim((string) ($body['code'] ?? ''));
    $devices = max(1, (int) ($body['devices'] ?? 1));
    $hours   = max(0, (int) ($body['hours'] ?? 24));
    $expiry  = trim((string) ($body['expiry'] ?? ''));
    if ($code === '') { j(['error' => 'Key required'], 400); }
    $key = one("SELECT id_keys, registrator FROM keys_code WHERE user_key = '" . esc($code) . "' LIMIT 1");
    if (! $key) { j(['error' => 'Key not found'], 404); }
    $u = tokenUser() ?: '';
    $allowed = visibleKeyOwners($u, isOwnerUser(), isAdminUser());
    if (! isOwnerUser() && ! in_array((string) $key['registrator'], $allowed, true)) {
        j(['error' => 'Sirf apni ya apne reseller ki key edit kar sakte ho'], 403);
    }
    $expSql = 'expired_date';
    if ($expiry !== '' && preg_match('/^(\d{1,2}):(\d{2})\s*(AM|PM)\s+(\d{1,2})\/(\d{1,2})\/(\d{2,4})$/i', $expiry, $m)) {
        $hh = (int) $m[1] % 12; if (strtoupper($m[3]) === 'PM') { $hh += 12; }
        $expSql = "'" . sprintf('%04d-%02d-%02d %02d:%02d:00', (int) $m[6], (int) $m[5], (int) $m[4], $hh, (int) $m[2]) . "'";
    }
    q("UPDATE keys_code SET max_devices = $devices, duration = $hours, expired_date = $expSql, status = 1 WHERE id_keys = " . (int) $key['id_keys']);
    j(['ok' => true]);
}

// ---------------- referral create (owner only, Ashish referral_code) ----------------
if ($path === 'referral/create' && $method === 'POST') {
    $isOwner = isOwnerUser();
    $isAdmin = isAdminUser();
    if (! $isOwner && ! $isAdmin) { j(['error' => 'Sirf owner/admin referral bana sakta hai'], 403); }
    $saldo = (int) ($body['saldo'] ?? 0);
    $days  = (int) ($body['days'] ?? 30);
    $level = $isAdmin ? 3 : (int) ($body['level'] ?? 3); // Admin can only create Reseller referrals
    if ($isAdmin && (int) ($body['level'] ?? 3) !== 3) {
        j(['error' => 'Admin sirf Reseller level ka referral bana sakta hai'], 403);
    }
    $label = 'REF' . strtoupper(bin2hex(random_bytes(3)));
    $codeHash = oldHash($label);
    $expiry = date('Y-m-d H:i:s', strtotime('+' . max(1, $days) . ' days'));
    $ok = q("INSERT INTO referral_code (code, \"Referral\", set_saldo, level, unlimited, used_count, created_by, acc_expiration)
             VALUES ('" . esc($codeHash) . "', '" . esc($label) . "', $saldo, $level, 0, 0, '" . esc(tokenUser() ?: 'KAMLESH') . "', '" . esc($expiry) . "')");
    j($ok ? ['ok' => true, 'code' => $label] : ['error' => 'Failed'], $ok ? 200 : 500);
}

j(['ok' => true]);
