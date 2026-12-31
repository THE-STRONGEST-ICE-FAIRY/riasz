<?php
/**
 * Rate limiting helpers (table: ratelimits - see sql/migration.sql).
 * Targets PHP 7.4+.
 */

/** Seconds until another hit on $key is allowed, or 0 when under the limit. */
function rl_retry_after(PDO $db, string $key, int $max, int $window): int
{
    $since = date('Y-m-d H:i:s', time() - $window);
    $st = $db->prepare('SELECT COUNT(*) AS c, MIN(rl_created) AS oldest FROM ratelimits WHERE rl_key = ? AND rl_created > ?');
    $st->execute([$key, $since]);
    $row = $st->fetch();

    if ((int) $row['c'] < $max) {
        return 0;
    }
    return max(1, strtotime((string) $row['oldest']) + $window - time());
}

function rl_hit(PDO $db, string $key): void
{
    $st = $db->prepare('INSERT INTO ratelimits (rl_key, rl_created) VALUES (?, ?)');
    $st->execute([$key, date('Y-m-d H:i:s')]);

    if (random_int(1, 100) === 1) { // opportunistic cleanup
        $db->prepare('DELETE FROM ratelimits WHERE rl_created < ?')
           ->execute([date('Y-m-d H:i:s', time() - 86400)]);
    }
}

function rl_clear(PDO $db, string $key): void
{
    $db->prepare('DELETE FROM ratelimits WHERE rl_key = ?')->execute([$key]);
}

function rl_key(string $bucket, string $id): string
{
    return $bucket . ':' . sha1($id);
}