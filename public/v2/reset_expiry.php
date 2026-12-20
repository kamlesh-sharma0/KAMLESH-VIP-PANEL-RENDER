<?php
// TEMP: clear expiry on unused keys so timer starts only on first device connect.
require_once dirname(__DIR__, 2) . '/app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$c = $GLOBALS['km_conn'];
$r = mysqli_query($c, "UPDATE keys_code SET expired_date = NULL WHERE (devices IS NULL OR devices = '')");
echo 'updated: ' . mysqli_affected_rows($c) . "\n";
