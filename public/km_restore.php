<?php
/**
 * TEMP: restore the real users that were wiped, with their original
 * id_users, username, level, saldo and status. Password reset to srcwala123
 * (original hashes were not kept). Dry run by default; ?confirm=restore22 runs.
 */
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

// id_users, username, level, saldo, status — captured before the wipe.
$users = [
    [1,   'admin',         1, 500,        1],
    [202, 'rohit14',       3, 446,        1],
    [203, 'vishal77',      3, 1446,       1],
    [204, 'sumit06',       3, 1563,       1],
    [205, 'ravi61',        3, 1293,       1],
    [206, 'nitin97',       3, 1406,       0],
    [207, 'VCUNENOX',      3, 2147483647, 1],
    [210, 'FreeMod',       3, 2147246147, 1],
    [211, 'TeamDarkOwner', 1, 2147473647, 1],
    [213, 'Owner',         3, 2147483647, 1],
    [214, 'ALAXISLIVE',    3, 2147483647, 1],
    [215, 'ABHISHAK',      3, 2147483647, 1],
    [216, 'neon',          3, 2147483647, 1],
    [217, 'danzer',        3, 2147243647, 1],
    [218, 'Vipxloder',     3, 2147483647, 1],
    [219, 'BadHunter',     3, 2147483547, 1],
    [220, 'jyui1c',        3, 2147440947, 1],
    [221, 'DEADxSAKUNA',   3, 2147483647, 1],
    [222, 'SUBOORZEN786',  3, 2147403647, 1],
    [223, 'RioEngine',     3, 2147483647, 1],
    [224, 'GHOST',         3, 2147482897, 1],
    [225, 'Altab',         3, 100,        1],
];

$res = mysqli_query($conn, 'SELECT id_users, username FROM users ORDER BY id_users');
echo "Current users:\n";
while ($r = mysqli_fetch_assoc($res)) { echo '  ' . implode(' | ', $r) . "\n"; }
echo "\nWill restore " . count($users) . " users (password: srcwala123)\n";

if (($_GET['confirm'] ?? '') !== 'restore22') {
    echo "DRY RUN. Add ?confirm=restore22 to execute.\n";
    exit;
}

$hash = password_hash(md5('XquxmymXDtWRA66D' . 'srcwala123'), PASSWORD_DEFAULT, ['cost' => 8]);
$hash = mysqli_real_escape_string($conn, $hash);
$done = 0;
foreach ($users as [$id, $name, $level, $saldo, $status]) {
    $name = mysqli_real_escape_string($conn, $name);
    $fullname = $name === 'Owner' ? 'Owner 213' : $name;
    $fullname = mysqli_real_escape_string($conn, $fullname);
    $sql = "INSERT INTO users (id_users, username, fullname, email, level, password, saldo, status, expiration_date)
            VALUES ($id, '$name', '$fullname', 'restore@kamlesh.local', $level, '$hash', $saldo, $status, '2099-12-31 23:59:59')";
    if (mysqli_query($conn, $sql)) { $done++; }
    else { echo "FAILED $id $name: " . mysqli_error($conn) . "\n"; }
}
echo "\nRestored: $done / " . count($users) . "\n";

$res = mysqli_query($conn, 'SELECT id_users, username, level, saldo, status FROM users ORDER BY id_users');
echo "\nAll users now:\n";
while ($r = mysqli_fetch_assoc($res)) { echo '  ' . implode(' | ', $r) . "\n"; }
