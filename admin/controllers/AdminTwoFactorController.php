<?php

declare(strict_types=1);

/**
 * Two-factor authentication of the logged-in admin (TwoFactor): set up with an authenticator app,
 * new recovery codes, turn off. Setup keeps the new secret in the session until a code confirms it.
 * Recovery codes are shown once, on the page after the change.
 */
final class AdminTwoFactorController
{
    /** Time to finish the setup, in seconds. */
    private const SETUP_TIMEOUT = 15 * 60;

    public function start(): void
    {
        verify_csrf();
        if ($this->enabled()) {
            redirect('/admin/account');
        }
        $_SESSION['two_factor_setup'] = ['secret' => Totp::generateSecret(), 'since' => time()];
        redirect('/admin/account/two-factor');
    }

    public function setup(): void
    {
        $secret = $this->setupSecret();
        $user = Auth::user();
        $uri = Totp::uri($secret, site_name(), $user['email']);
        render('admin/account/two-factor-setup', [
            'title' => t('two_factor.setup_title'),
            'qrSvg' => QrCode::encode($uri)->svg(t('two_factor.qr_label')),
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function enable(): void
    {
        verify_csrf();
        $secret = $this->setupSecret();
        $user = Auth::user();
        $error = Auth::confirmPassword($user, (string) ($_POST['current_password'] ?? ''));
        if ($error !== null) {
            flash('error', $error);
            redirect('/admin/account/two-factor');
        }
        $step = Totp::verify($secret, (string) ($_POST['code'] ?? ''));
        if ($step === null) {
            flash('error', t('two_factor.setup_code_wrong'));
            redirect('/admin/account/two-factor');
        }
        unset($_SESSION['two_factor_setup']);
        $codes = TwoFactor::enable($user['id'], $secret, $step);
        Auth::refreshSession($user['id']);
        $this->showRecoveryCodes($codes, t('two_factor.enabled_message'));
    }

    public function recoveryCodes(): void
    {
        $codes = $_SESSION['recovery_codes_once'] ?? null;
        unset($_SESSION['recovery_codes_once']);
        if (!is_array($codes) || $codes === []) {
            redirect('/admin/account');
        }
        render('admin/account/recovery-codes', [
            'title' => t('two_factor.recovery_title'),
            'codes' => $codes,
            'success' => flash('success'),
        ], 'admin/layouts/admin');
    }

    public function regenerate(): void
    {
        verify_csrf();
        $user = $this->confirmedUser();
        $this->showRecoveryCodes(TwoFactor::regenerateRecoveryCodes($user['id']), t('two_factor.regenerated_message'));
    }

    public function disable(): void
    {
        verify_csrf();
        $user = $this->confirmedUser();
        TwoFactor::disable($user['id']);
        Auth::refreshSession($user['id']);
        flash('success', t('two_factor.disabled_message'));
        redirect('/admin/account');
    }

    private function enabled(): bool
    {
        return TwoFactor::enabled((new UserRepository())->find(Auth::user()['id']) ?? []);
    }

    /** The secret of the setup in progress. Without one (or when it is too old), back to the account page. */
    private function setupSecret(): string
    {
        $setup = $_SESSION['two_factor_setup'] ?? null;
        if (!is_array($setup) || $this->enabled()) {
            redirect('/admin/account');
        }
        if (time() - (int) $setup['since'] > self::SETUP_TIMEOUT) {
            unset($_SESSION['two_factor_setup']);
            flash('error', t('two_factor.setup_expired'));
            redirect('/admin/account');
        }
        return (string) $setup['secret'];
    }

    /**
     * The logged-in user, after checking the current password and a code from the app or a recovery code.
     * Wrong values count towards the login rate limit. Otherwise back to the account page with an error.
     */
    private function confirmedUser(): array
    {
        $user = Auth::user();
        if (!$this->enabled()) {
            redirect('/admin/account');
        }
        $error = Auth::confirmPassword($user, (string) ($_POST['current_password'] ?? ''));
        if ($error === null && TwoFactor::verify($user['id'], (string) ($_POST['code'] ?? '')) === null) {
            (new LoginThrottle())->failed($user['email']);
            $error = t('two_factor.code_wrong');
        }
        if ($error !== null) {
            flash('error', $error);
            redirect('/admin/account');
        }
        return $user;
    }

    /** @param list<string> $codes */
    private function showRecoveryCodes(array $codes, string $message): never
    {
        $_SESSION['recovery_codes_once'] = $codes;
        flash('success', $message);
        redirect('/admin/account/two-factor/recovery-codes');
    }
}
