<?php

namespace Tests\Feature;

use App\Database\Seeds\BlogSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class NfseAdminApiTest extends CIUnitTestCase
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
            'email'    => 'admin@blog.local',
            'password' => 'password',
        ]);
        $res->assertStatus(200);
        $json = json_decode($res->getJSON(), true);

        return (string) $json['token'];
    }

    public function testNfseEndpointsRequireAdminAuthentication(): void
    {
        $unauth = $this->get('/api/v1/admin/nfse');
        $unauth->assertStatus(401);

        $unauthPost = $this->withBodyFormat('json')->post('/api/v1/admin/nfse', []);
        $unauthPost->assertStatus(401);
    }

    public function testAdminCanListNfseEmissionsAndSeeSafeConfigSummary(): void
    {
        $token = $this->loginAsAdmin();

        $res = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('/api/v1/admin/nfse?ambiente=homologacao');

        $res->assertStatus(200);
        $json = json_decode($res->getJSON(), true);

        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('meta', $json);
        $this->assertArrayHasKey('config', $json);
        $this->assertSame('3520509', $json['config']['municipio_ibge']);
    }

    public function testAdminCreateValidatesPayload(): void
    {
        $token = $this->loginAsAdmin();

        $res = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->post('/api/v1/admin/nfse', [
                'tomador_documento'       => '123',
                'tomador_nome'            => '',
                'servico_codigo_trib_nac' => '01',
                'servico_descricao'       => '',
                'valor_servico'           => 0,
            ]);

        $res->assertStatus(400);
    }
}
