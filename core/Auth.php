<?php

declare(strict_types=1);

final class Auth
{
    /** Shortest allowed password (also checked by bin/install.php). */
    public const PASSWORD_MIN_LENGTH = 12;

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
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            password_verify($password, self::DUMMY_HASH);
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }
        // Stronger hashing in a newer PHP version applies at the next login.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $update = Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_seen'] = time();
        self::$user = false;
        return true;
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
        $stmt = Database::pdo()->prepare('SELECT id, name, email FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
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
        unset($_SESSION['user_id'], $_SESSION['last_seen'], $_SESSION['user_name'], $_SESSION['user_email']);
        session_regenerate_id(true);
    }
}
