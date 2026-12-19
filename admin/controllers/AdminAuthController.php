<?php

declare(strict_types=1);

final class AdminAuthController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        render('admin/auth/login', [
            'title' => t('login.title'),
            'error' => flash('error'),
        ], 'admin/layouts/admin-guest');
    }

    public function login(): void
    {
        verify_csrf();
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
        $throttle->succeeded($email);
        redirect('/admin');
    }

    public function logout(): void
    {
        verify_csrf();
        Auth::logout();
        redirect('/admin/login');
    }
}
