<?php
/**
 * Assorted small helpers: client IP and app URL construction.
 * Targets PHP 7.4+.
 */

function client_ip(): string
{
    // REMOTE_ADDR only. X-Forwarded-For is client-controlled; trust it only if you run behind a known proxy.
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function app_url(string $file, array $query = []): string
{
    $url = rtrim(BASE_URL, '/') . rtrim(LOGIN_PATH, '/') . '/' . ltrim($file, '/');
    return $query ? $url . '?' . http_build_query($query) : $url;
}