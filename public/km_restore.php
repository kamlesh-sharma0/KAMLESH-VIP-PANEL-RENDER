<?php
/**
 * TEMP: restore the 21 real users (ids 202-225) with their original
 * id/level/saldo/status and a fresh common password srcwala123.
 * Dry run by default: ?confirm=restore1 executes.
 */
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

// id, username, level, saldo, status, fullname
$users = [
    [202, 'rohit14',        3, 446,         1, 'rohit14'],
    [203, 'vishal77',       3, 1446,        1, 'vishal77'],
    [204, 'sumit06',        3, 1563,        1, 'sumit06'],
    [205, 'ravi61',         3, 1293,        1, 'ravi61'],
    [206, 'nitin97',        3, 1406,        0, 'nitin97'],
    [207, 'VCUNENOX',       3, 2147483647,  1, 'VCUNENOX'],
    [210, 'FreeMod',        3, 2147246147,  1, 'FreeMod'],
    [211, 'TeamDarkOwner',  1, 2147473647,  1, 'TeamDarkOwner'],
    [213, 'Owner',          3, 2147483647,  1, 'Owner'],
    [214, 'ALAXISLIVE',     3, 2147483647,  1, 'ALAXISLIVE'],
    [215, 'ABHISHAK',       3, 2147483647,  1, 'ABHISHAK'],
    [216, 'neon',           3, 2147483647,  1, 'neon'],
    [217, 'danzer',         3, 2147243647,  1, 'danzer'],
    [218, 'Vipxloder',      3, 2147483647,  1, 'Vipxloder'],
    [219, 'BadHunter',      3, 2147483547,  1, 'BadHunter'],
    [220, 'jyui1c',         3, 2147440947,  1, 'jyui1c'],
    [221, 'DEADxSAKUNA',    3, 2147483647,  1, 'DEADxSAKUNA'],
    [222, 'SUBOORZEN786',   3, 2147403647,  1, 'SUBOORZEN786'],
    [223, 'RioEngine',      3, 2147483647,  1, 'RioEngine'],
    [224, 'GHOST',          3, 2147482897,  1, 'GHOST'],
    [225, 'Altab',          3, 100,         1, 'Altab'],
];

$confirm = ($_GET['confirm'] ?? '') === 'restore1';

$r = mysqli_query($conn, 'SELECT COUNT(*) AS n FROM users');
echo 'users currently: ' . ($r ? mysqli_fetch_assoc($r)['n'] : 'ERR') . "\n";
echo 'to restore: ' . count($users) . " real users (202-225)\n";

if (! $confirm) {
    echo "\nDRY RUN. Add ?confirm=restore1 to insert them.\n";
    exit;
}

$hash = password_hash(md5('XquxmymXDtWRA66D' . 'srcwala123'), PASSWORD_DEFAULT, ['cost' => 8]);
$added = 0;
$skipped = 0;
foreach ($users as $u) {
    [$id, $un, $level, $saldo, $status, $full] = $u;
    $chk = mysqli_query($conn, "SELECT id_users FROM users WHERE id_users=$id OR username='" . mysqli_real_escape_string($conn, $un) . "'");
    if ($chk && mysqli_num_rows($chk) > 0) { $skipped++; continue; }
    $sql = "INSERT INTO users (id_users, username, fullname, email, level, password, saldo, status, expiration_date)
            VALUES ($id, '" . mysqli_real_escape_string($conn, $un) . "', '" . mysqli_real_escape_string($conn, $full) . "', 'user@kamlesh.local', $level, '" . mysqli_real_escape_string($conn, $hash) . "', $saldo, $status, '2099-12-31 23:59:59')";
    if (@mysqli_query($conn, $sql)) { $added++; } else {
        echo "FAIL $id $un: " . mysqli_error($conn) . "\n";
    }
}
echo "\nadded: $added | skipped (already present): $skipped\n";
$r = mysqli_query($conn, 'SELECT COUNT(*) AS n FROM users');
echo 'users now: ' . ($r ? mysqli_fetch_assoc($r)['n'] : 'ERR') . "\n";
