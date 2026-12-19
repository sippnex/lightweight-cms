<?php

declare(strict_types=1);

/** Admin accounts (table users). */
final class UserRepository
{
    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function emailTaken(string $email, int $exceptId): bool
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $exceptId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function updateProfile(int $id, string $name, string $email): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
        $stmt->execute([$name, $email, $id]);
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
    }

    /** Sets or (with nulls) clears the two-factor columns. See TwoFactor. */
    public function updateTwoFactor(int $id, ?string $secret, ?int $lastStep, ?string $recoveryCodes): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET totp_secret = ?, totp_last_step = ?, recovery_codes = ? WHERE id = ?');
        $stmt->execute([$secret, $lastStep, $recoveryCodes, $id]);
    }

    public function updateRecoveryCodes(int $id, string $recoveryCodes): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET recovery_codes = ? WHERE id = ?');
        $stmt->execute([$recoveryCodes, $id]);
    }

    /**
     * Records that the app code of $step was used. False if this or a later step was used already
     * (also by a request at the same moment), so that a code works only once.
     */
    public function claimTotpStep(int $id, int $step): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET totp_last_step = ? WHERE id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)'
        );
        $stmt->execute([$step, $id, $step]);
        return $stmt->rowCount() === 1;
    }

    /** Replaces the recovery codes only if they are still $old, so that a code works only once. */
    public function replaceRecoveryCodes(int $id, string $old, string $new): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET recovery_codes = ? WHERE id = ? AND recovery_codes = ?');
        $stmt->execute([$new, $id, $old]);
        return $stmt->rowCount() === 1;
    }

    /** The user linked to this account at the single sign-on provider. */
    public function findBySso(string $issuer, string $subject): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE oidc_issuer = ? AND oidc_subject = ? LIMIT 1');
        $stmt->execute([$issuer, $subject]);
        return $stmt->fetch() ?: null;
    }

    /** Links (or with nulls unlinks) an account at the single sign-on provider. */
    public function updateSso(int $id, ?string $issuer, ?string $subject): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET oidc_issuer = ?, oidc_subject = ? WHERE id = ?');
        $stmt->execute([$issuer, $subject, $id]);
    }
}
