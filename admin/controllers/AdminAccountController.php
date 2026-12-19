<?php

declare(strict_types=1);

/**
 * The account of the logged-in admin: name, email and password. Changing the email or the password needs
 * the current password. Wrong current passwords count towards the login rate limit (LoginThrottle).
 * Two-factor authentication is set up in AdminTwoFactorController.
 */
final class AdminAccountController
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function edit(): void
    {
        $user = Auth::user();
        $row = $this->users->find($user['id']) ?? [];
        render('admin/account/edit', [
            'title' => t('account.title'),
            'user' => $user,
            'twoFactorEnabled' => TwoFactor::enabled($row),
            'recoveryCodesLeft' => TwoFactor::remainingRecoveryCodes($row),
            'ssoLabel' => Oidc::enabled() ? Oidc::label() : null,
            'ssoLinked' => ($row['oidc_subject'] ?? null) !== null,
            'success' => flash('success'),
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function updateProfile(): void
    {
        verify_csrf();
        $user = Auth::user();
        $data = $this->validatedProfile($user);
        if ($data === null) {
            redirect('/admin/account');
        }
        $this->users->updateProfile($user['id'], $data['name'], $data['email']);
        flash('success', t('account.profile_saved'));
        redirect('/admin/account');
    }

    public function updatePassword(): void
    {
        verify_csrf();
        $user = Auth::user();
        $password = $this->validatedPassword($user);
        if ($password === null) {
            redirect('/admin/account');
        }
        Auth::changePassword($user['id'], $password);
        flash('success', t('account.password_saved'));
        redirect('/admin/account');
    }

    /** @return array{name:string, email:string}|null */
    private function validatedProfile(array $user): ?array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($name === '' || (preg_match_all('/./su', $name) ?: strlen($name)) > 120) {
            flash('error', t('account.name_invalid'));
            return null;
        }
        if (strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('error', t('account.email_invalid'));
            return null;
        }
        if (strcasecmp($email, $user['email']) !== 0) {
            if (!$this->currentPasswordOk($user)) {
                return null;
            }
            if ($this->users->emailTaken($email, $user['id'])) {
                flash('error', t('account.email_taken'));
                return null;
            }
        }
        return ['name' => $name, 'email' => $email];
    }

    private function validatedPassword(array $user): ?string
    {
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');
        if (!$this->currentPasswordOk($user)) {
            return null;
        }
        if (!hash_equals($new, $confirm)) {
            flash('error', t('account.password_mismatch'));
            return null;
        }
        $problem = Auth::passwordProblem($new, $user['email']);
        if ($problem !== null) {
            flash('error', t('account.password_' . $problem, [
                'min' => Auth::PASSWORD_MIN_LENGTH,
                'max' => Auth::PASSWORD_MAX_BYTES,
            ]));
            return null;
        }
        if (hash_equals((string) ($_POST['current_password'] ?? ''), $new)) {
            flash('error', t('account.password_unchanged'));
            return null;
        }
        return $new;
    }

    /** Checks the field "current password" (see Auth::confirmPassword()). Sets the error message. */
    private function currentPasswordOk(array $user): bool
    {
        $error = Auth::confirmPassword($user, (string) ($_POST['current_password'] ?? ''));
        if ($error !== null) {
            flash('error', $error);
        }
        return $error === null;
    }
}
