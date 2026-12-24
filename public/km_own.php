<?php
// TEMP: inspect users + add owner if needed.
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$c = $GLOBALS['km_conn'];
$r = mysqli_query($c, 'SELECT id_users, username, fullname, level, status FROM users ORDER BY id_users');
echo "USERS:\n";
while ($x = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $x) . "\n"; }

if (($_GET['add'] ?? '') === '1') {
    $hash = password_hash(md5('XquxmymXDtWRA66D' . 'KAMLESH123'), PASSWORD_DEFAULT, ['cost' => 8]);
    mysqli_query($c, "DELETE FROM users WHERE username = 'KAMLESH'");
    $ok = mysqli_query($c, "INSERT INTO users (username, fullname, saldo, level, status, uplink, password, expiration_date, email, created_at, updated_at)
        VALUES ('KAMLESH', 'KAMLESH', 2147483647, 1, 1, NULL, '" . mysqli_real_escape_string($c, $hash) . "', '2099-12-31 23:59:59', 'owner@example.com', NOW(), NOW())");
    echo "\nADD: " . ($ok ? 'OK' : mysqli_error($c)) . "\n";
    $r = mysqli_query($c, "SELECT id_users, username, level, status FROM users WHERE username='KAMLESH'");
    while ($x = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $x) . "\n"; }
}
