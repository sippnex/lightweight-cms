<?php

declare(strict_types=1);

/**
 * Time-based one-time passwords (RFC 6238) as used by authenticator apps: HMAC-SHA1, 6 digits,
 * 30-second steps. Secrets are Base32 (RFC 4648) without padding.
 */
final class Totp
{
    public const PERIOD = 30;
    public const DIGITS = 6;
    /** Accepted clock difference between server and phone, in steps (before and after). */
    private const DRIFT = 1;

    /** A new random secret of 160 bits, Base32. */
    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    /** The code for the step that contains $time. */
    public static function code(string $secret, ?int $time = null): string
    {
        return self::codeForStep($secret, intdiv($time ?? time(), self::PERIOD));
    }

    /**
     * Checks $code against the steps around $time. Returns the matching step, or null. Steps up to
     * $lastStep are refused, so that a code cannot be used twice.
     */
    public static function verify(string $secret, string $code, ?int $lastStep = null, ?int $time = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (preg_match('/^\d{' . self::DIGITS . '}$/D', $code) !== 1) {
            return null;
        }
        $current = intdiv($time ?? time(), self::PERIOD);
        $match = null;
        // Check every step, so that the time taken does not depend on which one matches.
        for ($step = $current - self::DRIFT; $step <= $current + self::DRIFT; $step++) {
            if (hash_equals(self::codeForStep($secret, $step), $code) && ($lastStep === null || $step > $lastStep)) {
                $match ??= $step;
            }
        }
        return $match;
    }

    /**
     * The otpauth:// link that authenticator apps read from the QR code. SHA1, 6 digits and 30 seconds
     * are the defaults of every app, so they are left out: a shorter link gives a QR code that is easier to scan.
     */
    public static function uri(string $secret, string $issuer, string $account): string
    {
        $label = rawurlencode($issuer) . ':' . rawurlencode($account);
        return 'otpauth://totp/' . $label . '?' . http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private static function codeForStep(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::base32Decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
        return str_pad((string) ($value % 10 ** self::DIGITS), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function base32Encode(string $bytes): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    public static function base32Decode(string $text): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $text = strtoupper(preg_replace('/[\s=]/', '', $text) ?? '');
        $bits = '';
        foreach (str_split($text) as $char) {
            $index = strpos($alphabet, $char);
            if ($index === false) {
                throw new InvalidArgumentException('Invalid Base32.');
            }
            $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr((int) bindec($byte));
            }
        }
        return $out;
    }
}
