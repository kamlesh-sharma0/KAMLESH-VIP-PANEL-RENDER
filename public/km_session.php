<?php
// TEMP: show what is inside the current session (read-only).
$paths = require __DIR__ . '/../app/Config/Paths.php';
$paths = new \Config\Paths($paths);
require_once APPPATH . 'Bootstrap.php';
\CodeIgniter\Boot::bootWeb($paths);

$s = \CodeIgniter\Config\Services::session();
header('Content-Type: text/plain; charset=utf-8');
echo 'userid = ' . var_export($s->get('userid'), true) . "\n";
echo 'unames = ' . var_export($s->get('unames'), true) . "\n";
echo 'session id = ' . var_export($s->getID(), true) . "\n";
