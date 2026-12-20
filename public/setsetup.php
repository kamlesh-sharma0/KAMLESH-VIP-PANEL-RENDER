<?php
// TEMP: save the setup video Telegram file_id into the bot text slot.
require_once dirname(__DIR__) . '/app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$c = $GLOBALS['km_conn'];
$fileId = 'BAACAgEAAxkDAAIEGGsna6zif-LsdaWEMzbn5oDPbmkOAAK_CQACEHRARbtiImdn5nIRPQQ';

// Table layout check + safe upsert.
$r = mysqli_query($c, "SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_name='km_bot_texts'");
$exists = $r ? mysqli_fetch_assoc($r)['n'] : 0;
if (! $exists) {
    mysqli_query($c, "CREATE TABLE km_bot_texts (slot VARCHAR(64) PRIMARY KEY, html TEXT, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
}
mysqli_query($c, "DELETE FROM km_bot_texts WHERE slot='setup_video'");
mysqli_query($c, "INSERT INTO km_bot_texts (slot, html) VALUES ('setup_video', '" . mysqli_real_escape_string($c, $fileId) . "')");
$row = mysqli_query($c, "SELECT html FROM km_bot_texts WHERE slot='setup_video'");
echo 'saved: ' . ($row ? mysqli_fetch_assoc($row)['html'] : 'FAIL') . "\n";
