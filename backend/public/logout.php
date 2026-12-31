<?php
/**
 * Logout endpoint. Destroys the entire session, then redirects to login.php.
 *
 * The officer/client must navigate HERE (not straight to login.php) because
 * login.php loads app.js, which calls whoami() on boot and — if the session
 * is still alive — bounces the user right back to their dashboard. Killing
 * the session first makes whoami() return { authenticated: false }, so the
 * login page actually stays put.
 */
require __DIR__ . '/../app/auth/bootstrap.php';

security_headers();
destroy_session_completely();

header('Location: login.php');
exit;