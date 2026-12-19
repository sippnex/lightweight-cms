<?php

declare(strict_types=1);

/**
 * Single sign-on with the OpenID Connect provider (Oidc). An admin first links their provider account
 * under My account (with the current password); from then on it logs them in. Accounts are matched by
 * the provider's fixed user ID (issuer + subject), never by email.
 * The provider sends the browser back to /admin/login, which calls callback().
 */
final class AdminSsoController
{
    /** Time to finish the login at the provider, in seconds. */
    private const FLOW_TIMEOUT = 10 * 60;

    /** POST /admin/login with "sso": off to the provider. */
    public function startLogin(): never
    {
        $this->start('login', null);
    }

    /** POST /admin/account/sso/connect: link a provider account, after the current password (and 2FA code). */
    public function connect(): void
    {
        verify_csrf();
        $this->requireEnabled('/admin/account');
        $user = Auth::user();
        $error = Auth::confirmPassword($user, (string) ($_POST['current_password'] ?? ''));
        $row = (new UserRepository())->find($user['id']) ?? [];
        // With two-factor authentication on, a stolen session plus password must not add a way around it.
        if ($error === null && TwoFactor::enabled($row) && TwoFactor::verify($user['id'], (string) ($_POST['code'] ?? '')) === null) {
            (new LoginThrottle())->failed($user['email']);
            $error = t('two_factor.code_wrong');
        }
        if ($error !== null) {
            flash('error', $error);
            redirect('/admin/account');
        }
        $this->start('link', $user['id']);
    }

    /** POST /admin/account/sso/disconnect */
    public function disconnect(): void
    {
        verify_csrf();
        $user = Auth::user();
        $error = Auth::confirmPassword($user, (string) ($_POST['current_password'] ?? ''));
        if ($error !== null) {
            flash('error', $error);
            redirect('/admin/account');
        }
        (new UserRepository())->updateSso($user['id'], null, null);
        Auth::refreshSession($user['id']);
        flash('success', t('sso.disconnected', ['provider' => Oidc::label()]));
        redirect('/admin/account');
    }

    /** GET /admin/login?state=…: the provider sends the browser back. */
    public function callback(): never
    {
        $flow = $_SESSION['oidc_flow'] ?? null;
        unset($_SESSION['oidc_flow']); // one use only
        if (!is_array($flow) || !hash_equals((string) $flow['state'], (string) ($_GET['state'] ?? ''))
            || time() - (int) $flow['since'] > self::FLOW_TIMEOUT) {
            flash('error', t('sso.failed', ['provider' => Oidc::label()]));
            redirect('/admin/login');
        }
        $linking = $flow['mode'] === 'link';
        $back = $linking ? '/admin/account' : '/admin/login';
        if (isset($_GET['error'])) {
            error_log('Single sign-on: provider returned ' . substr((string) $_GET['error'], 0, 100) . ': '
                . substr((string) ($_GET['error_description'] ?? ''), 0, 300));
            flash('error', t($_GET['error'] === 'access_denied' ? 'sso.cancelled' : 'sso.failed', ['provider' => Oidc::label()]));
            redirect($back);
        }
        try {
            $claims = Oidc::claimsFromCode((string) ($_GET['code'] ?? ''), (string) $flow['verifier'], (string) $flow['nonce']);
        } catch (OidcException $error) {
            error_log('Single sign-on failed: ' . $error->getMessage());
            flash('error', t('sso.failed', ['provider' => Oidc::label()]));
            redirect($back);
        }
        $users = new UserRepository();
        $linked = $users->findBySso((string) $claims['iss'], (string) $claims['sub']);
        if ($linking) {
            $this->finishLink($flow, $claims, $linked);
        }
        if ($linked === null) {
            flash('error', t('sso.not_linked', ['provider' => Oidc::label()]));
            redirect('/admin/login');
        }
        Auth::logInWithSso($linked);
        redirect('/admin');
    }

    private function finishLink(array $flow, array $claims, ?array $linked): never
    {
        $user = Auth::user();
        if ($user === null || $user['id'] !== (int) $flow['user_id']) {
            flash('error', t('login.required'));
            redirect('/admin/login');
        }
        if ($linked !== null && (int) $linked['id'] !== $user['id']) {
            flash('error', t('sso.already_linked', ['provider' => Oidc::label()]));
            redirect('/admin/account');
        }
        (new UserRepository())->updateSso($user['id'], (string) $claims['iss'], (string) $claims['sub']);
        Auth::refreshSession($user['id']);
        $account = $claims['preferred_username'] ?? $claims['email'] ?? $claims['name'] ?? '';
        flash('success', t('sso.connected', ['provider' => Oidc::label(), 'account' => is_string($account) ? $account : '']));
        redirect('/admin/account');
    }

    /** Remembers state, nonce and PKCE verifier in the session and sends the browser to the provider. */
    private function start(string $mode, ?int $userId): never
    {
        $back = $mode === 'link' ? '/admin/account' : '/admin/login';
        $this->requireEnabled($back);
        $flow = [
            'state' => Oidc::randomToken(),
            'nonce' => Oidc::randomToken(),
            'verifier' => Oidc::randomToken(),
            'mode' => $mode,
            'user_id' => $userId,
            'since' => time(),
        ];
        try {
            $url = Oidc::authorizationUrl($flow['state'], $flow['nonce'], $flow['verifier']);
        } catch (OidcException $error) {
            error_log('Single sign-on unavailable: ' . $error->getMessage());
            flash('error', t('sso.unavailable', ['provider' => Oidc::label()]));
            redirect($back);
        }
        $_SESSION['oidc_flow'] = $flow;
        redirect($url);
    }

    private function requireEnabled(string $back): void
    {
        if (!Oidc::enabled()) {
            flash('error', t('sso.disabled'));
            redirect($back);
        }
    }
}
