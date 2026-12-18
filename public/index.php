<?php

// TEMP: capture any fatal/exception to a readable file for diagnosis.
$kmErrLog = __DIR__ . '/km_error.txt';
set_exception_handler(static function ($e) use ($kmErrLog): void {
    @file_put_contents(
        $kmErrLog,
        date('c') . " EXCEPTION\n" . get_class($e) . ': ' . $e->getMessage() . "\n"
        . 'FILE: ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString() . "\n\n",
        FILE_APPEND
    );
    throw $e;
});
register_shutdown_function(static function () use ($kmErrLog): void {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        @file_put_contents(
            $kmErrLog,
            date('c') . " FATAL\n{$err['message']}\nFILE: {$err['file']}:{$err['line']}\n\n",
            FILE_APPEND
        );
    }
});

// Path to the front controller (this file)
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);

/*
 *---------------------------------------------------------------
 * BOOTSTRAP THE APPLICATION
 *---------------------------------------------------------------
 * This process sets up the path constants, loads and registers
 * our autoloader, along with Composer's, loads our constants
 * and fires up an environment-specific bootstrapping.
 */

// Ensure the current directory is pointing to the front controller's directory
chdir(__DIR__);

// Load our paths config file
// This is the line that might need to be changed, depending on your folder structure.
$pathsConfig = FCPATH . '../app/Config/Paths.php';
// ^^^ Change this if you move your application folder
require realpath($pathsConfig) ?: $pathsConfig;

$paths = new Config\Paths();

// Location of the framework bootstrap file.
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app       = require realpath($bootstrap) ?: $bootstrap;

/*
 *---------------------------------------------------------------
 * LAUNCH THE APPLICATION
 *---------------------------------------------------------------
 * Now that everything is setup, it's time to actually fire
 * up the engines and make this app do its thang.
 */
$app->run();
