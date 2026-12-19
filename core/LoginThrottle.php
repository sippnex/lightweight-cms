<?php

declare(strict_types=1);

/**
 * Rate limit for the admin login. Within WINDOW minutes, logins are refused after
 *   - PER_PAIR failures of one IP address for one email (guessing one account),
 *   - PER_IP failures of one IP address (trying many accounts),
 *   - PER_EMAIL failures for one email from all addresses (a distributed attack).
 * Only failures count. A refused attempt is not checked and not counted.
 * The IP is REMOTE_ADDR. Behind a reverse proxy all visitors share the proxy's address: see the deployment notes.
 */
final class LoginThrottle
{
    public const WINDOW = 15;
    private const PER_PAIR = 5;
    private const PER_IP = 20;
    private const PER_EMAIL = 50;

    public function __construct(private readonly LoginAttemptRepository $attempts = new LoginAttemptRepository())
    {
    }

    /** Whether this IP may try to log in as $email now. */
    public function allows(string $email): bool
    {
        $counts = $this->safely(fn () => $this->attempts->counts(self::ip(), self::key($email), self::WINDOW));
        if ($counts === null) {
            return true;
        }
        return $counts['pair'] < self::PER_PAIR && $counts['ip'] < self::PER_IP && $counts['email'] < self::PER_EMAIL;
    }

    public function failed(string $email): void
    {
        $this->safely(fn () => $this->attempts->record(self::ip(), self::key($email)));
    }

    public function succeeded(string $email): void
    {
        $this->safely(fn () => $this->attempts->clear(self::ip(), self::key($email)));
    }

    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
    }

    private static function key(string $email): string
    {
        return substr(strtolower(trim($email)), 0, 190);
    }

    /**
     * Runs a query of the rate limit. If the table is missing (sql/migrate-login-attempts.sql not run yet),
     * logins keep working without a limit, and the error is logged.
     */
    private function safely(callable $query): mixed
    {
        try {
            return $query();
        } catch (PDOException $error) {
            error_log('Login rate limit unavailable, run sql/migrate-login-attempts.sql: ' . $error->getMessage());
            return null;
        }
    }
}
