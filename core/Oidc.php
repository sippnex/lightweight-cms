<?php

declare(strict_types=1);

/**
 * Single sign-on with one OpenID Connect provider (Microsoft Entra ID, Google, Keycloak, …), configured
 * in the config key "oidc". Authorization code flow with PKCE, state and nonce. The provider sends the
 * browser back to /admin/login (see redirectUri()). Needs the PHP extensions curl and openssl.
 * Provider settings (discovery document, keys) are read fresh at every login: logins are rare.
 */
final class Oidc
{
    private const TIMEOUT = 10;

    public static function enabled(): bool
    {
        $oidc = self::config();
        return !empty($oidc['enabled']) && self::issuer() !== '' && trim((string) ($oidc['client_id'] ?? '')) !== '';
    }

    /** Name of the provider on the buttons, for example "Microsoft". */
    public static function label(): string
    {
        $label = trim((string) (self::config()['label'] ?? ''));
        return $label !== '' ? $label : 'SSO';
    }

    /**
     * The URL the provider sends the browser back to, which must be registered at the provider:
     * base_url (if set) or the current scheme and host, plus /admin/login.
     */
    public static function redirectUri(): string
    {
        $base = rtrim((string) config('base_url', ''), '/');
        if ($base === '') {
            $base = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        return $base . '/admin/login';
    }

    /**
     * Origin of the issuer (scheme and host), for form-action in the admin's Content Security Policy.
     * Null when single sign-on is off.
     */
    public static function formActionOrigin(): ?string
    {
        return self::enabled() ? self::origin(self::issuer()) : null;
    }

    /** The provider's login page for a new flow. */
    public static function authorizationUrl(string $state, string $nonce, string $codeVerifier): string
    {
        $endpoint = self::endpoint(self::discovery(), 'authorization_endpoint');
        // The browser only follows the redirect to origins in form-action (see formActionOrigin()).
        $issuerOrigin = self::origin(self::issuer());
        if ($issuerOrigin === null || self::origin($endpoint) !== $issuerOrigin) {
            throw new OidcException('The authorization endpoint is not on the host of the issuer: ' . $endpoint);
        }
        $query = http_build_query([
            'response_type' => 'code',
            'response_mode' => 'query',
            'client_id' => self::clientId(),
            'redirect_uri' => self::redirectUri(),
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => self::base64Url(hash('sha256', $codeVerifier, true)),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
        return $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . $query;
    }

    /**
     * Exchanges the code from the callback for tokens and returns the verified claims of the ID token.
     *
     * @return array<string, mixed>
     */
    public static function claimsFromCode(string $code, string $codeVerifier, string $nonce): array
    {
        if ($code === '') {
            throw new OidcException('Callback without code.');
        }
        $discovery = self::discovery();
        $fields = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => self::redirectUri(),
            'code_verifier' => $codeVerifier,
        ];
        // client_secret_basic is the default of the standard; some providers only allow client_secret_post.
        $methods = $discovery['token_endpoint_auth_methods_supported'] ?? ['client_secret_basic'];
        $secret = (string) (self::config()['client_secret'] ?? '');
        $basic = null;
        if (is_array($methods) && !in_array('client_secret_basic', $methods, true) && in_array('client_secret_post', $methods, true)) {
            $fields += ['client_id' => self::clientId(), 'client_secret' => $secret];
        } else {
            $basic = rawurlencode(self::clientId()) . ':' . rawurlencode($secret);
            $fields['client_id'] = self::clientId();
        }
        $tokens = self::request(self::endpoint($discovery, 'token_endpoint'), $fields, $basic);
        if (!is_string($tokens['id_token'] ?? null)) {
            throw new OidcException('Token response without id_token.');
        }
        $jwks = self::request(self::endpoint($discovery, 'jwks_uri'));
        return OidcIdToken::verify($tokens['id_token'], $jwks, self::issuer(), self::clientId(), $nonce);
    }

    /** A random value for state, nonce and the PKCE code verifier. */
    public static function randomToken(): string
    {
        return self::base64Url(random_bytes(32));
    }

    private static function config(): array
    {
        $oidc = config('oidc', []);
        return is_array($oidc) ? $oidc : [];
    }

    private static function issuer(): string
    {
        return trim((string) (self::config()['issuer'] ?? ''));
    }

    private static function clientId(): string
    {
        return trim((string) (self::config()['client_id'] ?? ''));
    }

    private static function discovery(): array
    {
        $issuer = self::issuer();
        $discovery = self::request(rtrim($issuer, '/') . '/.well-known/openid-configuration');
        if (($discovery['issuer'] ?? null) !== $issuer) {
            throw new OidcException('Discovery document of another issuer: ' . json_encode($discovery['issuer'] ?? null));
        }
        return $discovery;
    }

    private static function endpoint(array $discovery, string $name): string
    {
        $url = $discovery[$name] ?? null;
        if (!is_string($url) || !self::allowedUrl($url)) {
            throw new OidcException("Missing or insecure {$name} in the discovery document.");
        }
        return $url;
    }

    /** Only HTTPS. Plain HTTP only while debug is on, for a test provider on the own machine. */
    private static function allowedUrl(string $url): bool
    {
        return str_starts_with($url, 'https://') || (config('debug', false) === true && str_starts_with($url, 'http://'));
    }

    /**
     * GET (or POST with form fields) that expects a JSON object.
     *
     * @param array<string, string>|null $fields
     */
    private static function request(string $url, ?array $fields = null, ?string $basicAuth = null): array
    {
        if (!self::allowedUrl($url)) {
            throw new OidcException('Refusing insecure URL: ' . $url);
        }
        if (!function_exists('curl_init')) {
            throw new OidcException('The PHP extension curl is missing.');
        }
        $curl = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($basicAuth !== null) {
            $headers[] = 'Authorization: Basic ' . base64_encode($basicAuth);
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => self::TIMEOUT,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($fields !== null) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($fields, '', '&'));
        }
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        if ($body === false || $status !== 200) {
            $detail = is_string($body) ? substr($body, 0, 300) : $error;
            throw new OidcException("Request to {$url} failed (HTTP {$status}): {$detail}");
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new OidcException("Response of {$url} is not a JSON object.");
        }
        return $data;
    }

    /** Scheme, host and port of a URL, for example https://login.microsoftonline.com */
    private static function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }
        $origin = strtolower($parts['scheme']) . '://' . strtolower($parts['host']);
        $origin = isset($parts['port']) ? $origin . ':' . $parts['port'] : $origin;
        // Only plain host names: the value ends up in a header.
        return preg_match('#^https?://[a-z0-9.-]+(:\d+)?$#D', $origin) === 1 ? $origin : null;
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
