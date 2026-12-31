<?php
/**
 * Bootstrap for the small, dependency-free helper library used by
 * login.php, handler.php and reset.php. Targets PHP 7.4+.
 *
 * The implementations live in app/helpers/ and are grouped by concern:
 *
 *   output.php      - escaping and JSON response helpers
 *   session.php     - session start / CSRF / per-tab account tracking
 *   input.php       - reading request input and validating emails
 *   password.php    - NIST/OWASP-style password strength checks
 *   role.php        - role normalisation and redirect lookup
 *   rate_limit.php  - DB-backed throttle helpers
 *   mail.php        - SMTP wrapper
 *   misc.php        - client_ip() and app_url()
 */

require_once __DIR__ . '/../helpers/output.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/input.php';
require_once __DIR__ . '/../helpers/password.php';
require_once __DIR__ . '/../helpers/role.php';
require_once __DIR__ . '/../helpers/rate_limit.php';
require_once __DIR__ . '/../helpers/mail.php';
require_once __DIR__ . '/../helpers/misc.php';