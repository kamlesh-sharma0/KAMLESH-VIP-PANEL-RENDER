<?php

/**
 * MySQLi-compatible shim backed by PostgreSQL (Neon).
 *
 * The panel was written for MySQLi. On Render there is no MySQL server and
 * the mysqli extension is not installed, so this file provides the small
 * subset of mysqli_* functions the panel uses, translated to PostgreSQL.
 *
 * It is only loaded when DATABASE_URL is present (see db_bootstrap.php).
 * On MySQL hosts (phone / InfinityFree) the real mysqli extension is used.
 */

if (!class_exists('KmPgConnection', false)) {
    class KmPgConnection
    {
        public $link;
        public string $last_error = '';
        public int $affected_rows = 0;
        public int $insert_id = 0;
    }
}

if (!class_exists('KmPgResult', false)) {
    class KmPgResult
    {
        public array $rows;
        public int $pos = 0;
        public int $num_rows = 0;
        public int $affected_rows = 0;
        public array $fields = [];

        public function __construct(array $rows, int $affected = 0)
        {
            $this->rows = array_values($rows);
            $this->num_rows = count($this->rows);
            $this->affected_rows = $affected;
            $this->fields = $this->num_rows > 0 ? array_keys($this->rows[0]) : [];
        }
    }
}

if (!function_exists('mysqli_connect')) {

    if (!defined('MYSQLI_ASSOC')) {
        define('MYSQLI_ASSOC', 1);
        define('MYSQLI_NUM', 2);
        define('MYSQLI_BOTH', 3);
        define('MYSQLI_STORE_RESULT', 0);
        define('MYSQLI_USE_RESULT', 1);
    }

    $GLOBALS['km_pg_connect_error'] = '';

    function km_pg_getenv(string $name): string
    {
        $value = getenv($name);
        if ($value !== false && $value !== '') {
            return $value;
        }
        if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
            return (string) $_ENV[$name];
        }
        if (isset($_SERVER[$name]) && $_SERVER[$name] !== '') {
            return (string) $_SERVER[$name];
        }
        if (isset($GLOBALS['km_file_env'][$name]) && $GLOBALS['km_file_env'][$name] !== '') {
            return (string) $GLOBALS['km_file_env'][$name];
        }
        return '';
    }

    function km_pg_dsn(): string
    {
        $url = km_pg_getenv('DATABASE_URL');

        if ($url !== '') {
            $parts = parse_url($url);
            if ($parts !== false && isset($parts['host'])) {
                $host  = $parts['host'];
                $port  = $parts['port'] ?? 5432;
                $user  = isset($parts['user']) ? urldecode($parts['user']) : '';
                $pass  = isset($parts['pass']) ? urldecode($parts['pass']) : '';
                $db    = isset($parts['path']) ? ltrim($parts['path'], '/') : '';
                parse_str($parts['query'] ?? '', $query);
                $sslmode = $query['sslmode'] ?? 'require';

                if ($db === '') {
                    $db = 'postgres';
                }
                $pass = str_replace(['\\', "'"], ['\\\\', "\\'"], $pass);

                return "host={$host} port={$port} dbname={$db} user={$user} password='{$pass}' sslmode={$sslmode} connect_timeout=10";
            }
        }

        $host = km_pg_getenv('database.default.hostname') ?: 'localhost';
        $port = km_pg_getenv('database.default.port') ?: '5432';
        $user = km_pg_getenv('database.default.username');
        $pass = km_pg_getenv('database.default.password');
        $db   = km_pg_getenv('database.default.database');
        $pass = str_replace(['\\', "'"], ['\\\\', "\\'"], $pass);

        return "host={$host} port={$port} dbname={$db} user={$user} password='{$pass}' sslmode=require connect_timeout=10";
    }

    /**
     * Translate the tiny amount of MySQL-only SQL syntax used by the panel.
     */
    function km_pg_translate(string $sql): string
    {
        $sql = str_replace('`', '', $sql);
        $sql = preg_replace('/\bIFNULL\s*\(/i', 'COALESCE(', $sql);
        $sql = preg_replace('/\bRAND\s*\(\s*\)/i', 'RANDOM()', $sql);
        $sql = preg_replace('/\bLIMIT\s+(\d+)\s*,\s*(\d+)/i', 'LIMIT $2 OFFSET $1', $sql);
        // MySQL backslash-escaped quotes -> standard SQL doubled quotes.
        $sql = str_replace(["\\'", '\\"'], ["''", '"'], $sql);
        return $sql;
    }

    function mysqli_connect($hostname = null, $username = null, $password = null, $database = null, $port = null, $socket = null)
    {
        $dsn = km_pg_dsn();
        $link = @pg_connect($dsn);

        if ($link === false) {
            $GLOBALS['km_pg_connect_error'] = 'PostgreSQL connection failed: ' . (function_exists('pg_last_error') ? pg_last_error() : 'unknown error');
            return false;
        }

        $conn = new KmPgConnection();
        $conn->link = $link;
        return $conn;
    }

    function mysqli_connect_error()
    {
        return $GLOBALS['km_pg_connect_error'] ?? '';
    }

    function mysqli_error($mysql = null)
    {
        return $mysql instanceof KmPgConnection ? $mysql->last_error : '';
    }

    function mysqli_errno($mysql = null)
    {
        return ($mysql instanceof KmPgConnection && $mysql->last_error !== '') ? 1 : 0;
    }

    function mysqli_sqlstate($mysql = null)
    {
        return ($mysql instanceof KmPgConnection && $mysql->last_error !== '') ? 'HY000' : '00000';
    }

    function mysqli_close($mysql = null)
    {
        if ($mysql instanceof KmPgConnection && $mysql->link) {
            @pg_close($mysql->link);
            $mysql->link = null;
            return true;
        }
        return false;
    }

    function mysqli_query($mysql, $query, $result_mode = MYSQLI_STORE_RESULT)
    {
        if (!$mysql instanceof KmPgConnection || !$mysql->link) {
            return false;
        }

        $sql = km_pg_translate((string) $query);
        $result = @pg_query($mysql->link, $sql);

        if ($result === false) {
            $mysql->last_error = pg_last_error($mysql->link);
            error_log('KmPg SQL error: ' . $mysql->last_error . ' | ' . $sql);
            return false;
        }

        $mysql->last_error = '';

        if (preg_match('/^\s*(select|show|explain|with|values|table)\b/i', $sql)) {
            $rows = pg_fetch_all($result) ?: [];
            $out = new KmPgResult($rows, count($rows));
            $mysql->affected_rows = $out->num_rows;
            @pg_free_result($result);
            return $out;
        }

        $mysql->affected_rows = pg_affected_rows($result);
        @pg_free_result($result);
        return true;
    }

    function mysqli_multi_query($mysql, $query)
    {
        return mysqli_query($mysql, $query);
    }

    function mysqli_real_escape_string($mysql, $string)
    {
        if ($mysql instanceof KmPgConnection && $mysql->link) {
            return pg_escape_string($mysql->link, (string) $string);
        }
        return addslashes((string) $string);
    }

    function mysqli_set_charset($mysql, $charset)
    {
        if ($mysql instanceof KmPgConnection && $mysql->link) {
            $charset = strtolower((string) $charset);
            if ($charset === 'utf8mb4' || $charset === 'utf8') {
                $charset = 'UTF8';
            }
            return @pg_set_client_encoding($mysql->link, $charset) === 0;
        }
        return false;
    }

    function mysqli_select_db($mysql, $database)
    {
        return $mysql instanceof KmPgConnection && $mysql->link
            ? @pg_query($mysql->link, 'SET search_path TO ' . km_pg_translate((string) $database)) !== false
            : false;
    }

    function mysqli_insert_id($mysql = null)
    {
        if ($mysql instanceof KmPgConnection && $mysql->link) {
            $r = @pg_query($mysql->link, 'SELECT lastval() AS id');
            if ($r !== false) {
                $row = pg_fetch_assoc($r);
                @pg_free_result($r);
                return isset($row['id']) ? (int) $row['id'] : 0;
            }
        }
        return 0;
    }

    function mysqli_affected_rows($mysql = null)
    {
        return $mysql instanceof KmPgConnection ? $mysql->affected_rows : -1;
    }

    function mysqli_num_rows($result)
    {
        return $result instanceof KmPgResult ? $result->num_rows : 0;
    }

    function mysqli_num_fields($result)
    {
        return $result instanceof KmPgResult ? count($result->fields) : 0;
    }

    function mysqli_field_count($mysql = null)
    {
        return 0;
    }

    function mysqli_fetch_assoc($result)
    {
        if (!$result instanceof KmPgResult || $result->pos >= $result->num_rows) {
            return null;
        }
        return $result->rows[$result->pos++];
    }

    function mysqli_fetch_array($result, $mode = MYSQLI_BOTH)
    {
        $row = mysqli_fetch_assoc($result);
        if ($row === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $row;
        }
        if ($mode === MYSQLI_NUM) {
            return array_values($row);
        }
        $both = $row;
        foreach (array_values($row) as $i => $value) {
            $both[$i] = $value;
        }
        return $both;
    }

    function mysqli_fetch_row($result)
    {
        $row = mysqli_fetch_assoc($result);
        return $row === null ? null : array_values($row);
    }

    function mysqli_fetch_object($result)
    {
        $row = mysqli_fetch_assoc($result);
        return $row === null ? null : (object) $row;
    }

    function mysqli_fetch_all($result, $mode = MYSQLI_NUM)
    {
        if (!$result instanceof KmPgResult) {
            return [];
        }
        $rows = array_slice($result->rows, $result->pos);
        $result->pos = $result->num_rows;
        if ($mode === MYSQLI_ASSOC) {
            return $rows;
        }
        return array_map('array_values', $rows);
    }

    function mysqli_free_result($result)
    {
        if ($result instanceof KmPgResult) {
            $result->rows = [];
            $result->num_rows = 0;
            $result->pos = 0;
        }
        return true;
    }

    function mysqli_data_seek($result, $offset)
    {
        if ($result instanceof KmPgResult && $offset >= 0 && $offset < $result->num_rows) {
            $result->pos = $offset;
            return true;
        }
        return false;
    }

    function mysqli_begin_transaction($mysql)
    {
        return $mysql instanceof KmPgConnection && $mysql->link
            ? @pg_query($mysql->link, 'BEGIN') !== false
            : false;
    }

    function mysqli_commit($mysql)
    {
        return $mysql instanceof KmPgConnection && $mysql->link
            ? @pg_query($mysql->link, 'COMMIT') !== false
            : false;
    }

    function mysqli_rollback($mysql)
    {
        return $mysql instanceof KmPgConnection && $mysql->link
            ? @pg_query($mysql->link, 'ROLLBACK') !== false
            : false;
    }
}
