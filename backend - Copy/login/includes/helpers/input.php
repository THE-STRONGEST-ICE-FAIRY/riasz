<?php
/**
 * Request input reading and email validation helpers.
 * Targets PHP 7.4+.
 */

/** Accepts JSON bodies and normal form posts. */
function read_input(): array
{
    $data = $_POST;
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $data = array_merge($data, $json);
        }
    }
    return $data;
}

function normalize_email($value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $email = strtolower(trim($value));
    if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    return $email;
}

function email_domain_allowed(string $email): bool
{
    if (ALLOWED_EMAIL_DOMAINS === []) {
        return true;
    }
    foreach (ALLOWED_EMAIL_DOMAINS as $domain) {
        $len = strlen($domain);
        if ($len > 0 && substr($email, -$len) === strtolower($domain)) {
            return true;
        }
    }
    return false;
}

function allowed_domains_text(): string
{
    return implode(' or ', ALLOWED_EMAIL_DOMAINS);
}