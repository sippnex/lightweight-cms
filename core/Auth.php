<?php

declare(strict_types=1);

final class Auth
{
    /** Shortest allowed password (see passwordProblem()). */
    public const PASSWORD_MIN_LENGTH = 12;

    /** bcrypt only uses the first 72 bytes of a password. */
    public const PASSWORD_MAX_BYTES = 72;

    /** An admin session ends after this many seconds without a request. */
    public const IDLE_TIMEOUT = 2 * 60 * 60;

    /**
     * Checked when the email is unknown, so that a wrong email takes as long as a wrong password
     * and the response time does not tell which emails have an account.
     */
    private const DUMMY_HASH = '$2y$10$lgqo3TFYoxT5o3crnyt3uuXbYqcB4VkC47/AozdDP5qr33jS4I9QG';

    /** The logged-in user of this request, loaded once (false: not loaded yet). */
    private static array|null|false $user = false;

    public static function attempt(string $email, string $password): bool
    {
        $users = new UserRepository();
        $user = $users->findByEmail($email);
        if (!$user) {
            password_verify($password, self::DUMMY_HASH);
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }
        // Stronger hashing in a newer PHP version applies at the next login.
        $hash = $user['password_hash'];
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $users->updatePasswordHash((int) $user['id'], $hash);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_seen'] = time();
        $_SESSION['password_fingerprint'] = self::fingerprint($hash);
        self::$user = false;
        return true;
    }

    /**
     * Whether $password is allowed for the account with $email: null if it is, else the reason
     * ('too_short', 'too_long' or 'is_email'), which callers turn into a message.
     */
    public static function passwordProblem(string $password, string $email): ?string
    {
        // Characters, not bytes (without depending on mbstring). Invalid UTF-8 counts by bytes.
        $length = preg_match_all('/./su', $password) ?: strlen($password);
        return match (true) {
            $length < self::PASSWORD_MIN_LENGTH => 'too_short',
            strlen($password) > self::PASSWORD_MAX_BYTES => 'too_long',
            $email !== '' && strcasecmp(trim($password), trim($email)) === 0 => 'is_email',
            default => null,
        };
    }

    /** Sets a new password for the logged-in user. Other sessions of this user end, this one stays. */
    public static function changePassword(int $id, string $password): void
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        (new UserRepository())->updatePasswordHash($id, $hash);
        session_regenerate_id(true);
        $_SESSION['password_fingerprint'] = self::fingerprint($hash);
        self::$user = false;
    }

    /** Whether $password is the current password of the user. */
    public static function verifyPassword(int $id, string $password): bool
    {
        $user = (new UserRepository())->find($id);
        return $user !== null && password_verify($password, $user['password_hash']);
    }

    /**
     * Whether an admin is logged in. Ends the login after IDLE_TIMEOUT without a request, and when the
     * user no longer exists.
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', t('login.required'));
            redirect('/admin/login');
        }
    }

    public static function logout(): void
    {
        self::$user = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }

    /** @return array{id:int, name:string, email:string}|null */
    public static function user(): ?array
    {
        if (self::$user !== false) {
            return self::$user;
        }
        self::$user = null;
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id === 0) {
            return null;
        }
        if (time() - (int) ($_SESSION['last_seen'] ?? 0) > self::IDLE_TIMEOUT) {
            self::forget();
            return null;
        }
        $user = (new UserRepository())->find($id);
        // Gone, or the password was changed in another session: log out.
        if (!$user || !hash_equals(self::fingerprint($user['password_hash']), (string) ($_SESSION['password_fingerprint'] ?? ''))) {
            self::forget();
            return null;
        }
        $_SESSION['last_seen'] = time();
        self::$user = ['id' => (int) $user['id'], 'name' => (string) $user['name'], 'email' => (string) $user['email']];
        return self::$user;
    }

    /** Ends the login but keeps the session, for example for the flash message on the login page. */
    private static function forget(): void
    {
        unset($_SESSION['user_id'], $_SESSION['last_seen'], $_SESSION['password_fingerprint']);
        session_regenerate_id(true);
    }

    /**
     * Short value derived from the password hash, kept in the session. When the password changes, the
     * hash changes, and sessions with the old value end (see user()).
     */
    private static function fingerprint(string $hash): string
    {
        return substr(hash('sha256', $hash), 0, 32);
    }
}
