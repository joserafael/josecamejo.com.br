<?php

namespace App\Libraries;

use App\Models\PersonalAccessTokenModel;
use App\Models\UserModel;

/**
 * Sanctum-compatible Bearer token authentication backed by personal_access_tokens.
 */
class TokenAuth
{
    public const TOKENABLE_TYPE = 'App\\Models\\UserModel';

    private static ?array $currentUser  = null;
    private static ?array $currentToken = null;

    public static function createToken(
        int $userId,
        string $name = 'api',
        array $abilities = ['*'],
        ?string $expiresAt = null
    ): string {
        $plainText = bin2hex(random_bytes(32));
        $hashed    = hash('sha256', $plainText);

        $tokenModel = new PersonalAccessTokenModel();
        $id         = $tokenModel->insert([
            'tokenable_type' => self::TOKENABLE_TYPE,
            'tokenable_id'   => $userId,
            'name'           => $name,
            'token'          => $hashed,
            'abilities'      => json_encode($abilities),
            'expires_at'     => $expiresAt,
        ]);

        return "{$id}|{$plainText}";
    }

    public static function authenticate(string $bearerToken): ?array
    {
        $bearerToken = trim($bearerToken);
        if ($bearerToken === '') {
            return null;
        }

        $tokenModel = new PersonalAccessTokenModel();
        $record     = null;

        if (str_contains($bearerToken, '|')) {
            [$id, $plainText] = explode('|', $bearerToken, 2);
            if (! ctype_digit($id) || $plainText === '') {
                return null;
            }
            $candidate = $tokenModel->find((int) $id);
            if ($candidate && hash_equals($candidate['token'], hash('sha256', $plainText))) {
                $record = $candidate;
            }
        } else {
            $record = $tokenModel->where('token', hash('sha256', $bearerToken))->first();
        }

        if (! $record) {
            return null;
        }

        if (! empty($record['expires_at']) && strtotime($record['expires_at']) < time()) {
            return null;
        }

        $userModel = new UserModel();
        $user      = $userModel->find((int) $record['tokenable_id']);
        if (! $user) {
            return null;
        }

        $tokenModel->update($record['id'], ['last_used_at' => date('Y-m-d H:i:s')]);

        self::$currentToken = $record;
        self::$currentUser  = $userModel->sanitize($user);

        return self::$currentUser;
    }

    public static function user(): ?array
    {
        return self::$currentUser;
    }

    public static function token(): ?array
    {
        return self::$currentToken;
    }

    public static function revokeCurrent(): void
    {
        if (self::$currentToken !== null) {
            (new PersonalAccessTokenModel())->delete(self::$currentToken['id']);
            self::$currentToken = null;
            self::$currentUser  = null;
        }
    }

    public static function revokeAll(int $userId): void
    {
        (new PersonalAccessTokenModel())
            ->where('tokenable_id', $userId)
            ->delete();
        self::$currentToken = null;
        self::$currentUser  = null;
    }
}
