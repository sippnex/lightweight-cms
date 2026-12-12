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
        if ($email === '' || $password === '' || !Auth::attempt($email, $password)) {
            flash('error', t('login.failed'));
            redirect('/admin/login');
        }
        redirect('/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/admin/login');
    }
}
