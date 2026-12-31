<?php
/**
 * Output / escaping / JSON response helpers.
 * Targets PHP 7.4+.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Send a JSON response and stop. */
function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Send a JSON response, release the browser, and let the script keep running
 * (used so slow work such as SMTP does not make "unknown email" answer faster
 * than "known email", which would leak which accounts exist).
 * After calling this, do not touch $_SESSION or send headers.
 */
function json_out_early(array $payload, int $status = 200): void
{
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    ignore_user_abort(true);
    session_write_close();

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Content-Length: ' . strlen($body));
    header('Connection: close');
    echo $body;

    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }
}

function throttled_out(int $retryAfter, string $what = 'attempts'): void
{
    $mins = (int) ceil($retryAfter / 60);
    $wait = $retryAfter < 60 ? $retryAfter . ' second(s)' : $mins . ' minute(s)';
    json_out([
        'status'      => 'error',
        'code'        => 'throttled',
        'message'     => "Too many {$what}. Try again in {$wait}.",
        'retry_after' => $retryAfter,
    ], 429);
}

function security_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');
}