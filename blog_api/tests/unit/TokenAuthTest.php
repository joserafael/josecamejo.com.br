<?php

namespace Tests\Unit;

use App\Libraries\TokenAuth;
use App\Models\PersonalAccessTokenModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class TokenAuthTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    private function createUser(bool $isAdmin = true): int
    {
        $userModel = new UserModel();

        return (int) $userModel->insert([
            'name'     => 'Test User',
            'email'    => 'token-test@example.com',
            'password' => password_hash('secret123', PASSWORD_BCRYPT),
            'is_admin' => $isAdmin ? 1 : 0,
        ]);
    }

    public function testCreateAuthenticateAndRevokeToken(): void
    {
        $userId = $this->createUser(true);
        $token  = TokenAuth::createToken($userId, 'phpunit');

        $this->assertStringContainsString('|', $token);

        $user = TokenAuth::authenticate($token);
        $this->assertNotNull($user);
        $this->assertSame($userId, $user['id']);
        $this->assertTrue($user['is_admin']);
        $this->assertArrayNotHasKey('password', $user);

        TokenAuth::revokeCurrent();
        $this->assertNull(TokenAuth::authenticate($token));
    }

    public function testRejectsInvalidAndExpiredTokens(): void
    {
        $userId = $this->createUser();

        $this->assertNull(TokenAuth::authenticate(''));
        $this->assertNull(TokenAuth::authenticate('999|nonexistent'));

        $expiredToken = TokenAuth::createToken(
            $userId,
            'expired',
            ['*'],
            date('Y-m-d H:i:s', time() - 60)
        );
        $this->assertNull(TokenAuth::authenticate($expiredToken));
    }

    public function testRevokeAllRemovesEveryTokenForUser(): void
    {
        $userId = $this->createUser();
        $t1     = TokenAuth::createToken($userId, 'dev1');
        $t2     = TokenAuth::createToken($userId, 'dev2');

        $this->assertSame(2, (new PersonalAccessTokenModel())->where('tokenable_id', $userId)->countAllResults());

        TokenAuth::revokeAll($userId);

        $this->assertSame(0, (new PersonalAccessTokenModel())->where('tokenable_id', $userId)->countAllResults());
        $this->assertNull(TokenAuth::authenticate($t1));
        $this->assertNull(TokenAuth::authenticate($t2));
    }
}
