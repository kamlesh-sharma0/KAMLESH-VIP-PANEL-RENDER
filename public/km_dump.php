<?php
// TEMP: full DB dump for backup before UI change. Remove after use.
require_once __DIR__ . '/../app/Database/db_bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$conn = $GLOBALS['km_conn'] ?? null;
if (! $conn) { http_response_code(500); echo "no db\n"; exit; }

$tables = ['users', 'telegram_links', 'telegram_link_codes', 'keys_code', 'history', 'referral_code', 'ci_sessions'];
foreach ($tables as $t) {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_name='$t'");
    if (! $r || ! mysqli_fetch_assoc($r)['n']) { continue; }
    echo "\n-- TABLE: $t --\n";
    $rows = mysqli_query($conn, "SELECT * FROM $t");
    while ($row = mysqli_fetch_assoc($rows)) {
        echo "INSERT INTO $t (" . implode(',', array_keys($row)) . ') VALUES ('
            . implode(',', array_map(static fn($v) => $v === null ? 'NULL' : "'" . mysqli_real_escape_string($GLOBALS['km_conn'], (string) $v) . "'", array_values($row)))
            . ");\n";
    }
}
