<?php
// TEMP: check telegram_links are intact.
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$c = $GLOBALS['km_conn'];
$r = mysqli_query($c, 'SELECT telegram_id, id_users, username, linked_at FROM telegram_links ORDER BY id_users');
$n = 0;
while ($x = mysqli_fetch_assoc($r)) { echo implode(' | ', $x) . "\n"; $n++; }
echo "TOTAL: $n\n";
