<?php
/**
 * Password strength checks:
 * - length is the main requirement
 * - no forced composition rules
 * - reject email-derived values, common passwords, repeats, sequences,
 *   and passwords found in known breaches (HIBP k-anonymity).
 * Targets PHP 7.4+.
 */

/**
 * @return string[] list of problems, empty when the password is acceptable
 */
function password_problems(string $password, string $email = ''): array
{
    $problems = [];
    $length   = mb_strlen($password, 'UTF-8');

    if ($length < PASSWORD_MIN_LENGTH) {
        $problems[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }

    if (strlen($password) > PASSWORD_MAX_BYTES) {
        $problems[] = 'Password is too long (maximum ' . PASSWORD_MAX_BYTES . ' bytes).';
    }

    if (strpos($password, "\0") !== false) {
        $problems[] = 'Password contains an invalid character.';
    }

    $email = strtolower(trim($email));
    if ($email !== '') {
        if (strcasecmp($password, $email) === 0) {
            $problems[] = 'Password must not be the same as your email.';
        }

        $local = strstr($email, '@', true);
        if (is_string($local) && strlen($local) >= 4 && stripos($password, $local) !== false) {
            $problems[] = 'Password must not contain your email name.';
        }
    }

    if ($password !== '' && password_is_common($password)) {
        $problems[] = 'Password is too common. Choose something less predictable.';
    }

    if ($password !== '' && password_has_repeated_pattern($password)) {
        $problems[] = 'Password must not repeat the same character or short pattern.';
    }

    if ($password !== '' && password_has_obvious_sequence($password)) {
        $problems[] = 'Password must not contain obvious sequences like 1234 or abcd.';
    }

    if (
        $password !== ''
        && $length >= PASSWORD_MIN_LENGTH
        && strlen($password) <= PASSWORD_MAX_BYTES
        && password_is_breached($password)
    ) {
        $problems[] = 'This password has appeared in a known data breach. Choose a different one.';
    }

    return array_values(array_unique($problems));
}

/** Exact common-password list; intentionally small and local as a fast first pass. */
function password_is_common(string $password): bool
{
    static $common = [
        'password', 'password1', 'password12', 'password123', 'password1234',
        'password12345', 'password123456', 'password1234567', 'password12345678',
        'qwerty', 'qwerty1', 'qwerty12', 'qwerty123', 'qwerty1234', 'qwerty12345',
        'qwerty123456', 'qwertyuiop', 'qwertyuiop1', 'qwertyuiop12',
        '123456789012', '1234567890123', '12345678901234', '012345678901',
        'letmein', 'letmein1', 'letmein12', 'letmein123', 'letmein1234',
        'welcome', 'welcome1', 'welcome12', 'welcome123', 'welcome1234',
        'admin', 'admin1', 'admin12', 'admin123', 'admin1234', 'admin12345',
        'iloveyou', 'iloveyou1', 'iloveyou12', 'iloveyou123', 'iloveyou1234',
        'monkey', 'monkey1', 'monkey12', 'monkey123', 'monkey1234',
        'dragon', 'dragon1', 'dragon12', 'dragon123', 'dragon1234',
        'football', 'football1', 'football12', 'football123', 'football1234',
        'baseball', 'baseball1', 'baseball12', 'baseball123', 'baseball1234',
        'sunshine', 'sunshine1', 'sunshine12', 'sunshine123', 'sunshine1234',
        'princess', 'princess1', 'princess12', 'princess123', 'princess1234',
        'superman', 'superman1', 'superman12', 'superman123', 'superman1234',
        'trustno1', 'trustno12', 'trustno123', 'trustno1234',
        'abc123', 'abc12345', 'abc123456', 'abcd1234', 'abcd123456',
        'changeme', 'changeme1', 'changeme12', 'changeme123', 'changeme1234',
        'default', 'default1', 'default12', 'default123', 'default1234',
        'intern', 'internet', 'internship', 'student', 'student1', 'student12',
        'student123', 'student1234', 'apc12345', 'apc123456', 'apc1234567',
    ];

    return in_array(strtolower($password), $common, true);
}

/** All-same-character and short repeated patterns such as abcabcabcabc. */
function password_has_repeated_pattern(string $password): bool
{
    $len = mb_strlen($password, 'UTF-8');
    if ($len < 8) {
        return false;
    }

    if (preg_match('/^(.)\1+$/u', $password) === 1) {
        return true;
    }

    $max = min(4, intdiv($len, 2));
    for ($size = 1; $size <= $max; $size++) {
        if ($len % $size !== 0) {
            continue;
        }

        $chunk = mb_substr($password, 0, $size, 'UTF-8');
        if ($chunk !== '' && str_repeat($chunk, intdiv($len, $size)) === $password) {
            return true;
        }
    }

    return false;
}

/** Obvious keyboard/numeric/alphabetic runs of 4+ characters, forwards or backwards. */
function password_has_obvious_sequence(string $password): bool
{
    $lower = mb_strtolower($password, 'UTF-8');
    $sequences = [
        '0123456789',
        'abcdefghijklmnopqrstuvwxyz',
        'qwertyuiop',
        'asdfghjkl',
        'zxcvbnm',
        'qazwsx',
        '1234567890',
    ];

    foreach ($sequences as $seq) {
        $len = strlen($seq);
        for ($i = 0; $i <= $len - 4; $i++) {
            $part = substr($seq, $i, 4);
            if (strpos($lower, $part) !== false || strpos($lower, strrev($part)) !== false) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Have I Been Pwned k-anonymity check.
 * Only the first 5 SHA-1 characters leave the server; the password never does.
 * Fails open (returns false) when the API is unreachable so a reset is not blocked by network issues.
 */
function password_is_breached(string $password): bool
{
    if (!PASSWORD_BREACH_CHECK || $password === '') {
        return false;
    }

    $hash   = strtoupper(sha1($password));
    $prefix = substr($hash, 0, 5);
    $suffix = substr($hash, 5);
    $url    = 'https://api.pwnedpasswords.com/range/' . $prefix;
    $body   = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => PASSWORD_BREACH_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => PASSWORD_BREACH_TIMEOUT,
            CURLOPT_USERAGENT      => 'RIAS-Password-Check/1.0',
            CURLOPT_HTTPHEADER     => ['Add-Padding: true'],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code !== 200) {
            $body = false;
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => PASSWORD_BREACH_TIMEOUT,
                'header'  => "User-Agent: RIAS-Password-Check/1.0\r\nAdd-Padding: true\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
    }

    if (!is_string($body) || $body === '') {
        return false;
    }

    foreach (preg_split('/\r?\n/', $body) as $line) {
        $parts = explode(':', trim($line), 2);
        if (count($parts) === 2 && strtoupper($parts[0]) === $suffix) {
            return ((int) $parts[1]) > 0;
        }
    }

    return false;
}