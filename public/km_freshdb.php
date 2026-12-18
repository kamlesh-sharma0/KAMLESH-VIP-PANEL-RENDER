<?php
/**
 * TEMPORARY: fresh users table with one owner account.
 * username: srcwala1 / password: srcwala123 (level 1).
 * Dry run by default; ?confirm=fresh123 executes.
 */
require_once __DIR__ . '/../app/Database/db_bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

$confirm = ($_GET['confirm'] ?? '') === 'fresh123';

// Show what will be wiped.
foreach (['users', 'telegram_links', 'telegram_link_codes', 'keys_code', 'history'] as $t) {
    $r = @mysqli_query($conn, "SELECT COUNT(*) AS n FROM $t");
    echo "$t: " . ($r ? mysqli_fetch_assoc($r)['n'] : 'n/a') . "\n";
}

if (! $confirm) {
    echo "\nDRY RUN. Add ?confirm=fresh123 to wipe all users and create owner srcwala1.\n";
    exit;
}

// Hash exactly like the app: md5(salt . password) -> bcrypt cost 8.
$hash = password_hash(md5('XquxmymXDtWRA66D' . 'srcwala123'), PASSWORD_DEFAULT, ['cost' => 8]);

mysqli_query($conn, 'DELETE FROM telegram_links');
mysqli_query($conn, 'DELETE FROM telegram_link_codes');
mysqli_query($conn, 'DELETE FROM keys_code');
mysqli_query($conn, 'DELETE FROM history');
mysqli_query($conn, 'DELETE FROM users');

$ok = mysqli_query($conn, "INSERT INTO users (username, fullname, email, level, password, saldo, status, expiration_date) VALUES ('srcwala1', 'Owner', 'owner@kamlesh.local', 1, '" . mysqli_real_escape_string($conn, $hash) . "', 2147483647, 1, '2099-12-31 23:59:59')");

if ($ok === false) {
    http_response_code(500);
    echo "\nINSERT failed: " . mysqli_error($conn) . "\n";
    exit;
}

$r = mysqli_query($conn, 'SELECT id_users, username, level FROM users');
echo "\nNew users:\n";
while ($row = mysqli_fetch_assoc($r)) {
    echo implode(' | ', $row) . "\n";
}
