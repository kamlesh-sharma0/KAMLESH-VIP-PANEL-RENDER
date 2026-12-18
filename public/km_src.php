<?php
// TEMP: re-add srcwala1 (id 4) that existed at the 06:30 restore point only as a telegram link.
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

$r = mysqli_query($conn, "SELECT id_users, username FROM users WHERE username='srcwala1'");
if ($r && mysqli_fetch_assoc($r)) { echo "srcwala1 already exists\n"; exit; }
if (($_GET['confirm'] ?? '') !== 'addsrc') { echo "DRY RUN. Add ?confirm=addsrc\n"; exit; }

$hash = password_hash(md5('XquxmymXDtWRA66D' . 'srcwala123'), PASSWORD_DEFAULT, ['cost' => 8]);
$hash = mysqli_real_escape_string($conn, $hash);
$ok = mysqli_query($conn, "INSERT INTO users (id_users, username, fullname, email, level, password, saldo, status, expiration_date)
    VALUES (4, 'srcwala1', 'srcwala1', 'owner@kamlesh.local', 1, '$hash', 2147483647, 1, '2099-12-31 23:59:59')");
echo $ok ? "srcwala1 (id 4) added\n" : "FAILED: " . mysqli_error($conn) . "\n";
