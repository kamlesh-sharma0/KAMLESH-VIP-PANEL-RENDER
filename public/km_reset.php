<?php
/**
 * TEMP: expire stale auth cookies in the browser and go to a clean login.
 * No CodeIgniter bootstrap needed — the session id lives in the cookie.
 */
$past = time() - 3600;
foreach (['ci_session', 'csrf_cookie_name'] as $name) {
    setcookie($name, '', $past, '/');
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: /login?fresh=' . time(), true, 302);
exit;
