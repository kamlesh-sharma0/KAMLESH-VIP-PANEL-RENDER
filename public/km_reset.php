<?php
/**
 * TEMP: clear any stale session/cookies and send the browser to a clean login.
 * Open once, then log in with srcwala1 / srcwala123.
 */
$paths = require __DIR__ . '/../app/Config/Paths.php';
$paths = new \Config\Paths($paths);
require_once APPPATH . 'Bootstrap.php';
\CodeIgniter\Boot::bootWeb($paths);

$s = \CodeIgniter\Config\Services::session();
$s->destroy();

// Expire every auth cookie at the browser.
$past = time() - 3600;
foreach (['ci_session', 'csrf_cookie_name'] as $name) {
    setcookie($name, '', [
        'expires'  => $past,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: /login?fresh=1', true, 302);
exit;
