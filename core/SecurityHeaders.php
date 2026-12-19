<?php

declare(strict_types=1);

/**
 * HTTP security headers. bootstrap.php sends the basic ones for every page; public/index.php adds the
 * strict ones for the admin. Themes and plugins that load scripts or styles from other servers in the admin
 * must be added to ADMIN_CSP.
 */
final class SecurityHeaders
{
    /**
     * The admin runs only its own scripts and Quill from jsDelivr. Inline scripts and on…="" attributes are
     * blocked, so an injected script cannot run there. Inline styles stay allowed (style="" in views, Quill).
     */
    private const ADMIN_CSP = "default-src 'self'; "
        . "script-src 'self' https://cdn.jsdelivr.net; "
        . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' https: data: blob:; "
        . "connect-src 'self'; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    /**
     * The public site gets a CSP that does not limit themes and their scripts, but forbids plugins
     * (<object>), changing the base URL of links, and being framed by other websites (clickjacking).
     */
    private const PUBLIC_CSP = "object-src 'none'; base-uri 'self'; frame-ancestors 'self'";

    public static function sendBasic(): void
    {
        if (headers_sent()) {
            return;
        }
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-Frame-Options: SAMEORIGIN');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Content-Security-Policy: ' . self::PUBLIC_CSP);
        // Browsers then use HTTPS for a year. Only sent over HTTPS, so plain HTTP setups keep working.
        if (is_https()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    public static function sendAdmin(): void
    {
        if (headers_sent()) {
            return;
        }
        $csp = self::ADMIN_CSP;
        // The single sign-on buttons are forms whose answer redirects to the provider: allow its origin.
        $sso = Oidc::formActionOrigin();
        if ($sso !== null) {
            $csp = str_replace("form-action 'self'", "form-action 'self' " . $sso, $csp);
        }
        header('Content-Security-Policy: ' . $csp);
        header('X-Frame-Options: DENY');
        // Admin pages contain unpublished content: never keep them in shared or browser caches.
        header('Cache-Control: no-store');
    }
}
