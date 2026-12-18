<?php
/**
 * TEMP: restore @KAMLESHMODZZ unlimited referral and give every user ultimate saldo.
 * Dry run by default; ?confirm=fixref123 executes.
 */
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

$r = mysqli_query($conn, "SELECT id_reff, \"Referral\", set_saldo, level, unlimited, used_count, used_by FROM referral_code");
echo "Referral rows now:\n";
while ($row = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $row) . "\n"; }
$r = mysqli_query($conn, 'SELECT COUNT(*) AS n FROM users');
echo "\nUsers: " . mysqli_fetch_assoc($r)['n'] . "\n";

if (($_GET['confirm'] ?? '') !== 'fixref123') { echo "\nDRY RUN. Add ?confirm=fixref123\n"; exit; }

$code = '398d8ff1fb1d83acdc233107d9809fa0'; // md5("XquxmymXDtWRA66D" . "@KAMLESHMODZZ")
$ref  = '@KAMLESHMODZZ';

// Insert or fully reset the referral: unlimited, never used, ultimate saldo.
mysqli_query($conn, "DELETE FROM referral_code WHERE \"Referral\" = '$ref' OR code = '$code'");
$ok = mysqli_query($conn, "INSERT INTO referral_code
    (code, \"Referral\", set_saldo, level, unlimited, used_count, used_by, created_by, acc_expiration)
    VALUES ('$code', '$ref', 2147483647, 3, 1, 0, NULL, 'srcwala1', '2099-12-31 23:59:59')");
echo "\nReferral insert: " . ($ok ? 'OK' : 'FAIL ' . mysqli_error($conn)) . "\n";

// Everyone gets ultimate balance.
mysqli_query($conn, 'UPDATE users SET saldo = 2147483647');
echo 'Users updated: ' . mysqli_affected_rows($conn) . "\n";

$r = mysqli_query($conn, 'SELECT id_reff, Referral, set_saldo, level, unlimited, used_count, used_by FROM referral_code');
echo "\nReferral rows after:\n";
while ($row = mysqli_fetch_assoc($r)) { echo '  ' . implode(' | ', $row) . "\n"; }
