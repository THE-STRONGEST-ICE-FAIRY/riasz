<?php
/**
 * RIAS - central configuration.
 * Everything environment-specific lives here. No other file should hardcode these values.
 */

// ---------------------------------------------------------------------------
// Environment
// ---------------------------------------------------------------------------
const APP_DEBUG = true;                 // true = show PHP errors (development only)

$configuredBaseUrl = getenv('RIAS_BASE_URL');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443');

$serverPort = isset($_SERVER['SERVER_PORT'])
    ? (int) $_SERVER['SERVER_PORT']
    : ($isHttps ? 443 : 80);

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

// Auto-detect deployment layout. Every entry point below is listed with its
// matching LOGIN_PATH (the directory login entry points live in, relative to
// BASE_URL). Entries MUST be ordered longest-suffix first so that e.g.
// '/public/admin/index.php' is tested before '/admin/index.php'.
$projectBasePath = '';
$loginPath = '';
foreach ([
    '/public/admin/index.php'     => '/public',
    '/public/intern/index.php'    => '/public',
    '/public/officer/index.php'   => '/public',
    '/public/change_password.php' => '/public',
    '/public/login.php'           => '/public',
    '/public/handler.php'         => '/public',
    '/public/reset.php'           => '/public',
    '/public/logout.php'          => '/public',
    '/admin/index.php'            => '',
    '/intern/index.php'           => '',
    '/officer/index.php'          => '',
    '/change_password.php'        => '',
    '/login.php'                  => '',
    '/handler.php'                => '',
    '/reset.php'                  => '',
    '/logout.php'                 => '',
] as $entryPoint => $lp) {
    if (substr($scriptName, -strlen($entryPoint)) === $entryPoint) {
        $projectBasePath = substr($scriptName, 0, -strlen($entryPoint));
        $loginPath = $lp;
        break;
    }
}
$projectBasePath = rtrim($projectBasePath, '/');   // '' or '/sub', never trailing slash

// HTTP_HOST can be empty; fall back to SERVER_NAME, then localhost.
$requestHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
if ($requestHost === '') {
    $requestHost = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
}

$parsedHost = parse_url('http://' . $requestHost);
if (!is_array($parsedHost)) {
    $parsedHost = [];
}

$hostName = (string) ($parsedHost['host'] ?? '');
$validatedHostName = trim($hostName, '[]');        // strip IPv6 brackets

$validHostName = $validatedHostName !== ''
    && (filter_var($validatedHostName, FILTER_VALIDATE_IP) !== false
        || filter_var($validatedHostName, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false);

$validHost = $validHostName
    && !isset($parsedHost['user'])
    && !isset($parsedHost['pass'])
    && !isset($parsedHost['path'])
    && !isset($parsedHost['query'])
    && !isset($parsedHost['fragment'])
    && (!isset($parsedHost['port']) || ($parsedHost['port'] >= 1 && $parsedHost['port'] <= 65535));

if (!$validHost) {
    $requestHost = 'localhost';
    if (!in_array($serverPort, [80, 443], true)) {
        $requestHost .= ':' . $serverPort;
    }
}

$defaultBaseUrl = ($isHttps ? 'https' : 'http') . '://' . $requestHost . $projectBasePath;

define(
    'BASE_URL',
    rtrim($configuredBaseUrl !== false && $configuredBaseUrl !== '' ? $configuredBaseUrl : $defaultBaseUrl, '/')
); // Set RIAS_BASE_URL for a fixed public URL or reverse-proxy deployment.

// Directory of the login entry points, relative to BASE_URL. '' when
// public/ is the docroot, '/public' when the docroot is backend/.
define('LOGIN_PATH', $loginPath);

// ---------------------------------------------------------------------------
// External paths (app/core/config.php -> ../../../ = project root)
//   riasz/backend/app/core/config.php
//     ..             = riasz/backend/app
//     ../..          = riasz/backend
//     ../../..       = riasz
//   riasz/utilities/database/database.php   ← expected location
// ---------------------------------------------------------------------------
define('DB_FILE',    __DIR__ . '/../../../utilities/database/database.php'); // must define $conn (PDO)
define('MAILER_DIR', __DIR__ . '/../../../utilities/PHPMailer');

// ---------------------------------------------------------------------------
// Mail (defaults target Mailpit on localhost)
// ---------------------------------------------------------------------------
const MAIL_HOST      = '127.0.0.1';
const MAIL_PORT      = 1025;
const MAIL_USER      = '';               // leave empty for no SMTP auth
const MAIL_PASS      = '';
const MAIL_SECURE    = '';               // '' | 'tls' | 'ssl'
const MAIL_FROM      = 'no-reply@local.test';
const MAIL_FROM_NAME = 'RIAS';

// ---------------------------------------------------------------------------
// Accounts / roles
// ---------------------------------------------------------------------------
// Only these email domains may sign in. Use an empty array to allow any domain.
const ALLOWED_EMAIL_DOMAINS = ['@student.apc.edu.ph', '@apc.edu.ph', '@test.test'];

// users.user_role value  ->  page to open after sign-in.
// Paths are relative to the login page (i.e. the login page's URL),
// because the client does `window.location.replace(res.redirect)`.
const ROLE_REDIRECTS = [
    'admin'     => 'admin/index.php',
    'officer'   => 'officer/index.php',
    'intern'    => 'intern/index.php',
    // NOTE: exec/program pages are not in the reorganized tree. The values
    // below are left as-is from the old layout and will 404 until those
    // modules are moved. Flagging so this doesn't get lost.
    'executive' => '../../pages/ExecDi/_index.php',
    'program'   => '../Programdi/_index.php',
];

// Long role names that older data may contain -> canonical key above
const ROLE_ALIASES = [
    'executive director' => 'executive',
    'program director'   => 'program',
    'internship officer' => 'officer',
    'student intern'     => 'intern',
];

const MAX_TAB_ACCOUNTS = 10;             // max simultaneously signed-in browser tabs per session

// ---------------------------------------------------------------------------
// Passwords
// ---------------------------------------------------------------------------
const PASSWORD_MIN_LENGTH = 12;
const PASSWORD_MAX_BYTES  = 72;         // bcrypt ignores everything after 72 bytes

const PASSWORD_BREACH_CHECK   = true;   // query HIBP k-anonymity API on password reset
const PASSWORD_BREACH_TIMEOUT = 2;      // seconds; fail open if the API is unreachable

// ---------------------------------------------------------------------------
// One-time passwords (seconds unless noted)
// ---------------------------------------------------------------------------
const OTP_TTL              = 600;        // how long a code is valid
const OTP_MAX_ATTEMPTS     = 3;          // wrong guesses allowed per code
const OTP_RESEND_COOLDOWN  = 60;         // minimum gap between sends to one email
const OTP_SEND_MAX_PER_15M = 5;          // sends per email per 15 min
const OTP_SEND_MAX_PER_IP  = 10;         // sends per IP per 15 min
const OTP_FAIL_MAX         = 3;          // wrong codes per email within OTP_FAIL_WINDOW ...
const OTP_FAIL_WINDOW      = 300;        // ... before that email is locked for the rest of the window

// ---------------------------------------------------------------------------
// Password reset links
// ---------------------------------------------------------------------------
const RESET_TTL        = 900;            // link validity
const RESET_COOLDOWN   = 300;            // minimum gap between reset emails to one address
const RESET_MAX_PER_IP = 10;             // reset requests per IP per hour

// ---------------------------------------------------------------------------
// Password sign-in throttling
// ---------------------------------------------------------------------------
const LOGIN_WINDOW        = 900;         // 15 minutes
const LOGIN_MAX_FAIL_MAIL = 5;           // failures per email in the window
const LOGIN_MAX_FAIL_IP   = 20;          // failures per IP in the window