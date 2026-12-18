<?php
/**
 * TEMPORARY cleanup endpoint. Delete after use.
 * Removes fake users id_users 2..201; keeps 1 and 202+.
 * Dry run by default: ?confirm=kmdelete201 performs the delete.
 */

require_once __DIR__ . '/../app/Database/db_bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');

$conn   = $GLOBALS['km_conn'] ?? null;
$confirm = ($_GET['confirm'] ?? '') === 'kmdelete201';

if (! $conn) {
    http_response_code(500);
    echo "DB connection failed\n";
    exit;
}

// Where exactly the fake block sits, and what survives.
$checks = [
    'id_users = 1 (owner/keep)'       => 'SELECT COUNT(*) AS n FROM users WHERE id_users = 1',
    'id_users 2..201 (fake range)'    => 'SELECT COUNT(*) AS n FROM users WHERE id_users BETWEEN 2 AND 201',
    'id_users >= 202 (real, keep)'    => 'SELECT COUNT(*) AS n FROM users WHERE id_users >= 202',
    'total users'                    => 'SELECT COUNT(*) AS n FROM users',
];

foreach ($checks as $label => $sql) {
    $res = mysqli_query($conn, $sql);
    $n   = $res ? mysqli_fetch_assoc($res)['n'] ?? '?' : 'ERR: ' . mysqli_error($conn);
    echo $label . ': ' . $n . "\n";
}

if (! $confirm) {
    echo "\nDRY RUN only. Add ?confirm=kmdelete201 to actually delete id_users 2..201.\n";
    exit;
}

$res = mysqli_query($conn, 'DELETE FROM users WHERE id_users BETWEEN 2 AND 201');
if ($res === false) {
    http_response_code(500);
    echo "\nDELETE failed: " . mysqli_error($conn) . "\n";
    exit;
}
echo "\nDeleted rows: " . mysqli_affected_rows($conn) . "\n";

$res = mysqli_query($conn, 'SELECT COUNT(*) AS n FROM users');
echo 'Remaining users: ' . ($res ? mysqli_fetch_assoc($res)['n'] : 'ERR') . "\n";
