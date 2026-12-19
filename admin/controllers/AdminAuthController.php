<?php

declare(strict_types=1);

/**
 * Login and logout. With two-factor authentication, the login has a second step on the same URL:
 * after the password, /admin/login asks for the code (see Auth::pendingLogin()). Single sign-on also
 * uses this URL: the button posts "sso", and the provider sends the browser back with ?state=…
 * (AdminSsoController). So the only admin URL without the login check stays /admin/login.
 */
final class AdminAuthController
{
    public function loginForm(): void
    {
        if (isset($_GET['state'])) {
            (new AdminSsoController())->callback();
        }
        if (Auth::check()) {
            redirect('/admin');
        }
        $pending = Auth::pendingLogin();
        render($pending ? 'admin/auth/two-factor' : 'admin/auth/login', [
            'title' => t($pending ? 'two_factor.login_title' : 'login.title'),
            'error' => flash('error'),
            'ssoLabel' => Oidc::enabled() ? Oidc::label() : null,
        ], 'admin/layouts/admin-guest');
    }

    public function login(): void
    {
        verify_csrf();
        if (isset($_POST['sso'])) {
            (new AdminSsoController())->startLogin();
        }
        if (isset($_POST['cancel'])) {
            Auth::cancelPendingLogin();
            redirect('/admin/login');
        }
        if (isset($_POST['code'])) {
            $this->verifyCode();
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($email === '' || $password === '') {
            flash('error', t('login.failed'));
            redirect('/admin/login');
        }
        $throttle = new LoginThrottle();
        if (!$throttle->allows($email)) {
            flash('error', t('login.throttled', ['minutes' => LoginThrottle::WINDOW]));
            redirect('/admin/login');
        }
        if (!Auth::attempt($email, $password)) {
            $throttle->failed($email);
            flash('error', t('login.failed'));
            redirect('/admin/login');
        }
        // With two-factor authentication, earlier failures are only cleared once the code was right too.
        if (Auth::pendingLogin() !== null) {
            redirect('/admin/login');
        }
        $throttle->succeeded($email);
        redirect('/admin');
    }

    public function logout(): void
    {
        verify_csrf();
        Auth::logout();
        redirect('/admin/login');
    }

    /** Second step: the code from the app or a recovery code. Wrong codes count like wrong passwords. */
    private function verifyCode(): never
    {
        $pending = Auth::pendingLogin();
        if ($pending === null) {
            flash('error', t('two_factor.login_expired'));
            redirect('/admin/login');
        }
        $throttle = new LoginThrottle();
        if (!$throttle->allows($pending['email'])) {
            flash('error', t('login.throttled', ['minutes' => LoginThrottle::WINDOW]));
            redirect('/admin/login');
        }
        $method = TwoFactor::verify($pending['user_id'], (string) $_POST['code']);
        if ($method === null) {
            $throttle->failed($pending['email']);
            flash('error', t('two_factor.code_wrong'));
            redirect('/admin/login');
        }
        $throttle->succeeded($pending['email']);
        if (!Auth::completePendingLogin()) {
            flash('error', t('two_factor.login_expired'));
            redirect('/admin/login');
        }
        if ($method === 'recovery') {
            $left = TwoFactor::remainingRecoveryCodes((new UserRepository())->find($pending['user_id']) ?? []);
            flash('success', t('two_factor.recovery_used', ['count' => $left]));
        }
        redirect('/admin');
    }
}
