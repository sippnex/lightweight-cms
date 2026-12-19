<?php

declare(strict_types=1);

/**
 * Checks an OpenID Connect ID token (a signed JWT): RSA signature (RS256, RS384 or RS512) with a key from
 * the provider's JWKS, issuer, audience, expiry and nonce. Returns its claims, or throws OidcException.
 */
final class OidcIdToken
{
    private const ALGORITHMS = ['RS256' => OPENSSL_ALGO_SHA256, 'RS384' => OPENSSL_ALGO_SHA384, 'RS512' => OPENSSL_ALGO_SHA512];
    /** Accepted clock difference between this server and the provider, in seconds. */
    private const LEEWAY = 120;

    /**
     * @param array $jwks the provider's key set ({"keys": [...]})
     * @return array<string, mixed> the claims
     */
    public static function verify(string $jwt, array $jwks, string $issuer, string $clientId, string $nonce, ?int $now = null): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new OidcException('ID token is not a JWT.');
        }
        [$headerPart, $payloadPart, $signaturePart] = $parts;
        $header = self::jsonPart($headerPart);
        $claims = self::jsonPart($payloadPart);

        $algorithm = self::ALGORITHMS[$header['alg'] ?? ''] ?? null;
        if ($algorithm === null) {
            throw new OidcException('Unsupported ID token algorithm: ' . (string) ($header['alg'] ?? 'none'));
        }
        $key = openssl_pkey_get_public(self::publicKey($jwks, isset($header['kid']) ? (string) $header['kid'] : null));
        if ($key === false) {
            throw new OidcException('Could not read the signing key.');
        }
        if (openssl_verify($headerPart . '.' . $payloadPart, self::base64UrlDecode($signaturePart), $key, $algorithm) !== 1) {
            throw new OidcException('Invalid ID token signature.');
        }

        $now ??= time();
        if (($claims['iss'] ?? null) !== $issuer) {
            throw new OidcException('Wrong issuer: ' . json_encode($claims['iss'] ?? null));
        }
        $audiences = is_array($claims['aud'] ?? null) ? $claims['aud'] : [$claims['aud'] ?? null];
        if (!in_array($clientId, $audiences, true)) {
            throw new OidcException('ID token is not meant for this client.');
        }
        if (count($audiences) > 1 && ($claims['azp'] ?? null) !== $clientId) {
            throw new OidcException('ID token with several audiences, but azp is not this client.');
        }
        if (!is_int($claims['exp'] ?? null) || $now > $claims['exp'] + self::LEEWAY) {
            throw new OidcException('ID token has expired.');
        }
        if (!is_int($claims['iat'] ?? null) || $claims['iat'] > $now + self::LEEWAY) {
            throw new OidcException('ID token is issued in the future.');
        }
        if (isset($claims['nbf']) && (!is_int($claims['nbf']) || $claims['nbf'] > $now + self::LEEWAY)) {
            throw new OidcException('ID token is not valid yet.');
        }
        if (!is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])) {
            throw new OidcException('Wrong nonce.');
        }
        if (!is_string($claims['sub'] ?? null) || $claims['sub'] === '' || strlen($claims['sub']) > 255) {
            throw new OidcException('Missing or invalid subject.');
        }
        return $claims;
    }

    public static function base64UrlDecode(string $data): string
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new OidcException('Invalid base64url data.');
        }
        return $decoded;
    }

    private static function jsonPart(string $part): array
    {
        $data = json_decode(self::base64UrlDecode($part), true);
        if (!is_array($data)) {
            throw new OidcException('Invalid JWT part.');
        }
        return $data;
    }

    /** The RSA key with this key ID as PEM. Without a key ID, the only RSA signing key of the set. */
    private static function publicKey(array $jwks, ?string $kid): string
    {
        $candidates = array_values(array_filter(
            is_array($jwks['keys'] ?? null) ? $jwks['keys'] : [],
            static fn ($key): bool => is_array($key) && ($key['kty'] ?? '') === 'RSA' && ($key['use'] ?? 'sig') === 'sig'
                && is_string($key['n'] ?? null) && is_string($key['e'] ?? null)
                && ($kid === null || ($key['kid'] ?? null) === $kid)
        ));
        if (count($candidates) !== 1) {
            throw new OidcException('No unique signing key for kid ' . json_encode($kid) . '.');
        }
        return self::rsaPem(self::base64UrlDecode($candidates[0]['n']), self::base64UrlDecode($candidates[0]['e']));
    }

    /** DER SubjectPublicKeyInfo for an RSA key from its modulus and exponent, as PEM. */
    private static function rsaPem(string $modulus, string $exponent): string
    {
        $integer = static fn (string $bytes): string => self::der(0x02, (ord($bytes[0] ?? "\0") > 0x7F ? "\0" : '') . $bytes);
        $rsaKey = self::der(0x30, $integer($modulus) . $integer($exponent));
        $algorithm = self::der(0x30, self::der(0x06, "\x2A\x86\x48\x86\xF7\x0D\x01\x01\x01") . "\x05\x00"); // rsaEncryption, NULL
        $info = self::der(0x30, $algorithm . self::der(0x03, "\0" . $rsaKey));
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($info), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function der(int $tag, string $content): string
    {
        $length = strlen($content);
        if ($length < 0x80) {
            return chr($tag) . chr($length) . $content;
        }
        $lengthBytes = ltrim(pack('N', $length), "\0");
        return chr($tag) . chr(0x80 | strlen($lengthBytes)) . $lengthBytes . $content;
    }
}
