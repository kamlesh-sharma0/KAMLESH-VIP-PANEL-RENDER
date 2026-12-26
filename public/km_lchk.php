<?php
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$r = mysqli_query($GLOBALS['km_conn'], 'SELECT telegram_id, id_users, username FROM telegram_links ORDER BY id_users');
$n = 0;
while ($x = mysqli_fetch_assoc($r)) { echo implode(' | ', $x) . "\n"; $n++; }
echo "TOTAL: $n\n";
