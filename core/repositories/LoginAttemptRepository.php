<?php

declare(strict_types=1);

/** Failed admin logins (table login_attempts), counted by LoginThrottle. */
final class LoginAttemptRepository
{
    public function record(string $ip, string $email): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO login_attempts (ip, email) VALUES (?, ?)');
        $stmt->execute([$ip, $email]);
        // Keep the table small: from time to time, delete rows older than a day.
        if (random_int(1, 50) === 1) {
            Database::pdo()->exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
        }
    }

    /**
     * Failed logins within the last $minutes: by this IP for this email, by this IP, and for this email.
     *
     * @return array{pair:int, ip:int, email:int}
     */
    public function counts(string $ip, string $email, int $minutes): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT
               COALESCE(SUM(ip = ? AND email = ?), 0) AS pair,
               COALESCE(SUM(ip = ?), 0) AS ip,
               COALESCE(SUM(email = ?), 0) AS email
             FROM login_attempts
             WHERE (ip = ? OR email = ?) AND attempted_at >= NOW() - INTERVAL ? MINUTE'
        );
        $stmt->execute([$ip, $email, $ip, $email, $ip, $email, $minutes]);
        $row = $stmt->fetch() ?: [];
        return [
            'pair' => (int) ($row['pair'] ?? 0),
            'ip' => (int) ($row['ip'] ?? 0),
            'email' => (int) ($row['email'] ?? 0),
        ];
    }

    /** After a successful login: forget the failures of this IP for this email. */
    public function clear(string $ip, string $email): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM login_attempts WHERE ip = ? AND email = ?');
        $stmt->execute([$ip, $email]);
    }
}
