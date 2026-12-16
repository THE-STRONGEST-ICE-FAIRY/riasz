<?php
/**
 * resetp (forgot password)
 */
function action_resetp(PDO $db, array $in): void
{
    $email = require_valid_email($in);

    $kMail = rl_key('reset:e', $email);
    $kIp   = rl_key('reset:i', client_ip());

    $wait = max(
        rl_retry_after($db, $kMail, 1, RESET_COOLDOWN),
        rl_retry_after($db, $kIp, RESET_MAX_PER_IP, 3600)
    );
    if ($wait > 0) {
        throttled_out($wait, 'requests');
    }

    rl_hit($db, $kMail);
    rl_hit($db, $kIp);

    $user = find_active_user($db, $email);

    json_out_early([
        'status'      => 'success',
        'message'     => GENERIC_RESET_MESSAGE,
        'retry_after' => RESET_COOLDOWN,
    ]);

    if (!$user) {
        return;
    }

    $token = bin2hex(random_bytes(32));
    $hash  = hash('sha256', $token);   // only the hash is stored; the plain token goes in the email

    $db->beginTransaction();
    $db->prepare('DELETE FROM passwordresets WHERE schooluser_id = ?')->execute([$user['schooluser_id']]);
    $db->prepare(
        'INSERT INTO passwordresets
            (schooluser_id, passreset_token, passreset_date_created, passreset_date_expiry, passreset_is_used)
         VALUES (?, ?, ?, ?, 0)'
    )->execute([
        $user['schooluser_id'],
        $hash,
        date('Y-m-d H:i:s'),
        date('Y-m-d H:i:s', time() + RESET_TTL),
    ]);
    $db->commit();

    $link = app_url('reset.php', ['token' => $token]);
    $mins = (int) (RESET_TTL / 60);

    $sent = send_mail(
        $email,
        'Reset your RIAS password',
        '<h3>Password reset request</h3><p>Click the link below to choose a new password:</p>'
        . '<p><a href="' . e($link) . '">Reset password</a></p>'
        . "<p>This link expires in {$mins} minutes and can be used once. If you did not request it, you can ignore this email.</p>",
        "Reset your RIAS password: {$link}\nThis link expires in {$mins} minutes and can be used once."
    );
    if (!$sent) {
        error_log('[RIAS] reset email failed for user ' . $user['user_id']);
    }
}