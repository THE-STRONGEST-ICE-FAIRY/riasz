<?php
/**
 * Role normalisation and redirect lookup.
 * Targets PHP 7.4+.
 */

function normalize_role(string $role): string
{
    $role = strtolower(trim($role));
    return ROLE_ALIASES[$role] ?? $role;
}

function role_redirect(string $role): ?string
{
    return ROLE_REDIRECTS[normalize_role($role)] ?? null;
}