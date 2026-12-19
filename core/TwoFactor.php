<?php

declare(strict_types=1);

/**
 * Two-factor authentication for admins: a TOTP authenticator app (see Totp) plus one-time recovery codes.
 * The secret and the last used time step are in users.totp_secret and users.totp_last_step. The
 * recovery codes are stored as SHA-256 hashes in users.recovery_codes (JSON); they are random enough
 * that a slow hash is not needed, and wrong codes count towards the login rate limit.
 */
final class TwoFactor
{
    public const RECOVERY_CODE_COUNT = 10;
    /** Without 0/o, 1/l/i, which are easy to mix up. */
    private const RECOVERY_ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public static function enabled(array $user): bool
    {
        return ($user['totp_secret'] ?? null) !== null && $user['totp_secret'] !== '';
    }

    public static function remainingRecoveryCodes(array $user): int
    {
        return count(self::recoveryHashes($user));
    }

    /**
     * Checks a code from the app (6 digits) or a recovery code against the stored user. A matching code
     * is used up: an app code cannot be used again, a recovery code is deleted.
     * Returns 'totp', 'recovery' or null.
     */
    public static function verify(int $userId, string $code): ?string
    {
        $users = new UserRepository();
        $user = $users->find($userId);
        if ($user === null || !self::enabled($user)) {
            return null;
        }
        $code = trim($code);
        if (preg_match('/^\d[\d ]*$/D', $code) === 1) {
            $last = $user['totp_last_step'] ?? null;
            $step = Totp::verify($user['totp_secret'], $code, $last === null ? null : (int) $last);
            return $step !== null && $users->claimTotpStep($userId, $step) ? 'totp' : null;
        }
        $hashes = self::recoveryHashes($user);
        $wanted = self::hashRecoveryCode($code);
        $match = null;
        foreach ($hashes as $index => $hash) {
            if (hash_equals($hash, $wanted)) {
                $match = $index;
            }
        }
        if ($match === null) {
            return null;
        }
        unset($hashes[$match]);
        $claimed = $users->replaceRecoveryCodes($userId, (string) $user['recovery_codes'], json_encode(array_values($hashes)));
        return $claimed ? 'recovery' : null;
    }

    /**
     * Turns two-factor authentication on with a secret the user has confirmed with a code of $step.
     * Returns the new recovery codes, to be shown once.
     *
     * @return list<string>
     */
    public static function enable(int $userId, string $secret, int $step): array
    {
        [$codes, $json] = self::newRecoveryCodes();
        (new UserRepository())->updateTwoFactor($userId, $secret, $step, $json);
        return $codes;
    }

    public static function disable(int $userId): void
    {
        (new UserRepository())->updateTwoFactor($userId, null, null, null);
    }

    /**
     * Replaces all recovery codes with new ones. Returns them, to be shown once.
     *
     * @return list<string>
     */
    public static function regenerateRecoveryCodes(int $userId): array
    {
        [$codes, $json] = self::newRecoveryCodes();
        (new UserRepository())->updateRecoveryCodes($userId, $json);
        return $codes;
    }

    /** @return array{0: list<string>, 1: string} the codes and the JSON of their hashes */
    private static function newRecoveryCodes(): array
    {
        $codes = [];
        $max = strlen(self::RECOVERY_ALPHABET) - 1;
        while (count($codes) < self::RECOVERY_CODE_COUNT) {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= self::RECOVERY_ALPHABET[random_int(0, $max)];
            }
            $codes[] = substr($code, 0, 5) . '-' . substr($code, 5);
        }
        return [$codes, json_encode(array_map(self::hashRecoveryCode(...), $codes))];
    }

    /** Spaces, dashes and upper case do not matter when a code is typed in. */
    private static function hashRecoveryCode(string $code): string
    {
        return hash('sha256', strtolower((string) preg_replace('/[\s-]+/', '', $code)));
    }

    /** @return list<string> */
    private static function recoveryHashes(array $user): array
    {
        $hashes = json_decode((string) ($user['recovery_codes'] ?? ''), true);
        return is_array($hashes) ? array_values(array_filter($hashes, 'is_string')) : [];
    }
}
