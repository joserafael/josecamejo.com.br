<?php

namespace Tests\Feature;

use App\Database\Seeds\BlogSeeder;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AuthApiTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = BlogSeeder::class;

    private function loginAsAdmin(): string
    {
        $res = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'       => 'admin@blog.local',
            'password'    => 'password',
            'device_name' => 'phpunit',
        ]);

        $res->assertStatus(200);
        $json = json_decode($res->getJSON(), true);

        return $json['token'];
    }

    public function testLoginMeAndLogoutFlow(): void
    {
        // Invalid credentials
        $bad = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'    => 'admin@blog.local',
            'password' => 'wrongpassword',
        ]);
        $bad->assertStatus(401);

        // Missing token on /me
        $unauth = $this->get('/api/v1/auth/me');
        $unauth->assertStatus(401);

        // Valid login
        $token = $this->loginAsAdmin();

        $me = $this->withHeaders(['Authorization' => "Bearer {$token}"])->get('/api/v1/auth/me');
        $me->assertStatus(200);
        $meJson = json_decode($me->getJSON(), true);
        $this->assertSame('admin@blog.local', $meJson['user']['email']);
        $this->assertTrue($meJson['user']['is_admin']);

        // Logout revokes token
        $logout = $this->withHeaders(['Authorization' => "Bearer {$token}"])->post('/api/v1/auth/logout');
        $logout->assertStatus(200);

        $afterLogout = $this->withHeaders(['Authorization' => "Bearer {$token}"])->get('/api/v1/auth/me');
        $afterLogout->assertStatus(401);
    }

    public function testUpdateProfileAndPassword(): void
    {
        $token = $this->loginAsAdmin();

        // Update name only (no password required)
        $res = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->put('/api/v1/auth/profile', [
                'name'  => 'José Rafael Camejo',
                'email' => 'admin@blog.local',
            ]);
        $res->assertStatus(200);

        // Change email without current_password -> 400
        $failEmail = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->put('/api/v1/auth/profile', [
                'name'  => 'José Rafael Camejo',
                'email' => 'new-admin@blog.local',
            ]);
        $failEmail->assertStatus(400);

        // Change email with valid current_password -> 200
        $okEmail = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->put('/api/v1/auth/profile', [
                'name'             => 'José Rafael Camejo',
                'email'            => 'new-admin@blog.local',
                'current_password' => 'password',
            ]);
        $okEmail->assertStatus(200);

        // Update password with wrong current password -> 400
        $failPass = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->put('/api/v1/auth/password', [
                'current_password'          => 'incorrect',
                'new_password'              => 'SuperSecret123',
                'new_password_confirmation' => 'SuperSecret123',
            ]);
        $failPass->assertStatus(400);

        // Update password with valid current password -> 200
        $okPass = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->put('/api/v1/auth/password', [
                'current_password'          => 'password',
                'new_password'              => 'SuperSecret123',
                'new_password_confirmation' => 'SuperSecret123',
            ]);
        $okPass->assertStatus(200);

        // Login with new email & new password
        $relogin = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'    => 'new-admin@blog.local',
            'password' => 'SuperSecret123',
        ]);
        $relogin->assertStatus(200);
    }

    public function testNonAdminCannotAccessAdminRoutes(): void
    {
        (new UserModel())->insert([
            'name'     => 'Regular User',
            'email'    => 'reader@blog.local',
            'password' => password_hash('readerpass123', PASSWORD_BCRYPT),
            'is_admin' => 0,
        ]);

        $login = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'    => 'reader@blog.local',
            'password' => 'readerpass123',
        ]);
        $login->assertStatus(200);
        $token = json_decode($login->getJSON(), true)['token'];

        $adminRes = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get('/api/v1/admin/posts');
        $adminRes->assertStatus(403);
    }
}
