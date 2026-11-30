<?php

namespace App\Libraries;

/**
 * Stateless HMAC-signed math sum challenge for public forms (contact & comments).
 */
class MathChallenge
{
    private const TTL_SECONDS = 900; // 15 minutes

    private static function secret(): string
    {
        $key = (string) (env('encryption.key') ?: env('app.baseURL') ?: 'blog-josecamejo-math-secret');

        return hash('sha256', 'math-challenge:' . $key, true);
    }

    /**
     * Generate a simple addition question and signed token.
     *
     * @return array{question: string, token: string, expires_in: int}
     */
    public static function generate(): array
    {
        $a      = random_int(1, 15);
        $b      = random_int(1, 15);
        $answer = $a + $b;

        $payload = base64_encode(json_encode([
            'a'   => $answer,
            'exp' => time() + self::TTL_SECONDS,
            'n'   => bin2hex(random_bytes(8)),
        ], JSON_THROW_ON_ERROR));

        $sig = hash_hmac('sha256', $payload, self::secret());

        return [
            'question'   => "{$a} + {$b} = ?",
            'token'      => "{$payload}.{$sig}",
            'expires_in' => self::TTL_SECONDS,
        ];
    }

    /**
     * Validate a submitted token and answer.
     */
    public static function verify(?string $token, mixed $answer): bool
    {
        if (! is_string($token) || ! str_contains($token, '.')) {
            return false;
        }

        if ($answer === null || $answer === '' || ! is_numeric($answer)) {
            return false;
        }

        [$payload, $sig] = explode('.', $token, 2);
        $expectedSig     = hash_hmac('sha256', $payload, self::secret());

        if (! hash_equals($expectedSig, $sig)) {
            return false;
        }

        $decoded = json_decode((string) base64_decode($payload, true), true);
        if (! is_array($decoded) || ! isset($decoded['a'], $decoded['exp'])) {
            return false;
        }

        if ((int) $decoded['exp'] < time()) {
            return false;
        }

        return (int) $decoded['a'] === (int) $answer;
    }
}
