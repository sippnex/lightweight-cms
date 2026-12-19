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

    /** Time to enter the two-factor code after the password, in seconds. */
    public const PENDING_TIMEOUT = 5 * 60;

    /**
     * Checked when the email is unknown, so that a wrong email takes as long as a wrong password
     * and the response time does not tell which emails have an account.
     */
    private const DUMMY_HASH = '$2y$10$lgqo3TFYoxT5o3crnyt3uuXbYqcB4VkC47/AozdDP5qr33jS4I9QG';

    /** The logged-in user of this request, loaded once (false: not loaded yet). */
    private static array|null|false $user = false;

    /**
     * Checks email and password. If they are right, the user is logged in, or, with two-factor
     * authentication, the login waits for the code (see pendingLogin()). Returns whether they were right.
     */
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
            $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            $users->updatePasswordHash((int) $user['id'], $user['password_hash']);
        }
        session_regenerate_id(true);
        if (TwoFactor::enabled($user)) {
            $_SESSION['pending_login'] = [
                'user_id' => (int) $user['id'],
                'email' => (string) $user['email'],
                'since' => time(),
                'fingerprint' => self::fingerprint($user),
            ];
            return true;
        }
        self::logIn($user);
        return true;
    }

    /**
     * The login waiting for the two-factor code: user id and email, or null if there is none or it took
     * longer than PENDING_TIMEOUT.
     *
     * @return array{user_id:int, email:string}|null
     */
    public static function pendingLogin(): ?array
    {
        $pending = $_SESSION['pending_login'] ?? null;
        if (!is_array($pending)) {
            return null;
        }
        if (time() - (int) $pending['since'] > self::PENDING_TIMEOUT) {
            unset($_SESSION['pending_login']);
            return null;
        }
        return ['user_id' => (int) $pending['user_id'], 'email' => (string) $pending['email']];
    }

    /** Finishes the pending login once the code was right. False if the account changed meanwhile. */
    public static function completePendingLogin(): bool
    {
        $pending = $_SESSION['pending_login'] ?? null;
        unset($_SESSION['pending_login']);
        $user = is_array($pending) ? (new UserRepository())->find((int) $pending['user_id']) : null;
        if ($user === null || !hash_equals(self::fingerprint($user), (string) $pending['fingerprint'])) {
            return false;
        }
        self::logIn($user);
        return true;
    }

    /**
     * Logs in a user whose account at the single sign-on provider was verified (AdminSsoController).
     * The provider is trusted for the second factor, so the two-factor step of this CMS is skipped.
     */
    public static function logInWithSso(array $user): void
    {
        unset($_SESSION['pending_login']);
        self::logIn($user);
    }

    public static function cancelPendingLogin(): void
    {
        unset($_SESSION['pending_login']);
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
        (new UserRepository())->updatePasswordHash($id, password_hash($password, PASSWORD_DEFAULT));
        self::refreshSession($id);
    }

    /**
     * Call after a change to the password, two-factor authentication or single sign-on: the current session stays
     * logged in (with a new ID), other sessions of this user end.
     */
    public static function refreshSession(int $id): void
    {
        $user = (new UserRepository())->find($id);
        if ($user === null) {
            return;
        }
        session_regenerate_id(true);
        $_SESSION['auth_fingerprint'] = self::fingerprint($user);
        self::$user = false;
    }

    /**
     * Checks the current password of the logged-in user before a sensitive change, with the rate limit
     * of the login: wrong passwords count as failed logins. Returns null if it is right, else an error message.
     *
     * @param array{id:int, email:string} $user
     */
    public static function confirmPassword(array $user, string $password): ?string
    {
        $throttle = new LoginThrottle();
        if (!$throttle->allows($user['email'])) {
            return t('login.throttled', ['minutes' => LoginThrottle::WINDOW]);
        }
        $row = (new UserRepository())->find($user['id']);
        if ($row === null || !password_verify($password, $row['password_hash'])) {
            $throttle->failed($user['email']);
            return t('account.current_password_wrong');
        }
        return null;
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
        // Gone, or the password or two-factor setting was changed in another session: log out.
        if (!$user || !hash_equals(self::fingerprint($user), (string) ($_SESSION['auth_fingerprint'] ?? ''))) {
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
        unset($_SESSION['user_id'], $_SESSION['last_seen'], $_SESSION['auth_fingerprint'], $_SESSION['pending_login']);
        session_regenerate_id(true);
    }

    private static function logIn(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_seen'] = time();
        $_SESSION['auth_fingerprint'] = self::fingerprint($user);
        self::$user = false;
    }

    /**
     * Short value derived from the password hash, the two-factor secret and the linked single sign-on
     * account, kept in the session. When one of them changes, sessions with the old value end (see user()).
     */
    private static function fingerprint(array $user): string
    {
        $parts = [$user['password_hash'], $user['totp_secret'] ?? '', $user['oidc_issuer'] ?? '', $user['oidc_subject'] ?? ''];
        return substr(hash('sha256', implode("\0", $parts)), 0, 32);
    }
}
