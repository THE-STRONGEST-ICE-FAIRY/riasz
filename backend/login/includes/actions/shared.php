<?php
/**
 * Helpers and constants shared by the action files in this folder.
 */

const GENERIC_OTP_MESSAGE   = 'If this email is registered, a 6-digit code has been sent.';
const GENERIC_RESET_MESSAGE = 'If this email is registered, a password reset link has been sent.';
const BAD_CREDENTIALS       = 'Incorrect email or password.';

/** Look up an active (non-archived) account with its school-user row. */
function find_active_user(PDO $db, string $email): ?array
{
    $st = $db->prepare(
        'SELECT u.user_id, u.user_email, u.user_role,
                su.schooluser_id, su.schooluser_password
           FROM users u
           JOIN schoolusers su ON su.user_id = u.user_id
          WHERE u.user_email = ? AND u.user_is_archived = 0
          LIMIT 1'
    );
    $st->execute([$email]);
    $row = $st->fetch();
    return $row ?: null;
}

/** Validate an email field; ends the request with a field error when invalid. */
function require_valid_email(array $in): string
{
    $email = normalize_email($in['email'] ?? null);

    if ($email === null) {
        json_out(['status' => 'error', 'field' => 'email', 'message' => 'Please enter a valid email address.'], 422);
    }
    if (!email_domain_allowed($email)) {
        json_out([
            'status'  => 'error',
            'field'   => 'email',
            'message' => 'Invalid email address. Please use ' . allowed_domains_text() . '.',
        ], 422);
    }
    return $email;
}