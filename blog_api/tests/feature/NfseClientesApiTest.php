<?php

namespace Tests\Feature;

use App\Database\Seeds\BlogSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class NfseClientesApiTest extends CIUnitTestCase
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

    public function testClientesEndpointsRequireAuthentication(): void
    {
        $this->get('/api/v1/admin/nfse/clientes')->assertStatus(401);
        $this->withBodyFormat('json')->post('/api/v1/admin/nfse/clientes', [])->assertStatus(401);
    }

    public function testAdminCanCrudAndSearchNfseClientes(): void
    {
        $token   = $this->loginAsAdmin();
        $headers = ['Authorization' => 'Bearer ' . $token];

        // Create PJ client (formatted CNPJ normalized to 14 digits)
        $create = $this->withHeaders($headers)
            ->withBodyFormat('json')
            ->post('/api/v1/admin/nfse/clientes', [
                'documento'             => '12.345.678/0001-95',
                'nome'                  => 'Acme Tecnologia Ltda',
                'email'                 => 'financeiro@acme.com.br',
                'telefone'              => '(19) 99999-1234',
                'cep'                   => '13330-000',
                'cidade'                => 'Indaiatuba',
                'uf'                    => 'sp',
                'codigo_municipio_ibge' => '3520509',
            ]);

        $create->assertStatus(201);
        $created = json_decode($create->getJSON(), true)['data'];
        $this->assertSame('12345678000195', $created['documento']);
        $this->assertSame('PJ', $created['tipo_pessoa']);
        $this->assertSame('SP', $created['uf']);
        $this->assertSame('13330000', $created['cep']);
        $clienteId = (int) $created['id'];

        // Duplicate document -> 400 validation error
        $dup = $this->withHeaders($headers)
            ->withBodyFormat('json')
            ->post('/api/v1/admin/nfse/clientes', [
                'documento' => '12345678000195',
                'nome'      => 'Outra Empresa',
            ]);
        $dup->assertStatus(400);

        // Search by name and by digits
        $searchName = $this->withHeaders($headers)->get('/api/v1/admin/nfse/clientes?q=Acme');
        $searchName->assertStatus(200);
        $searchNameJson = json_decode($searchName->getJSON(), true);
        $this->assertCount(1, $searchNameJson['data']);

        $searchDoc = $this->withHeaders($headers)->get('/api/v1/admin/nfse/clientes?q=12.345.678');
        $searchDoc->assertStatus(200);
        $searchDocJson = json_decode($searchDoc->getJSON(), true);
        $this->assertCount(1, $searchDocJson['data']);

        // Update
        $update = $this->withHeaders($headers)
            ->withBodyFormat('json')
            ->patch("/api/v1/admin/nfse/clientes/{$clienteId}", [
                'documento' => '12345678000195',
                'nome'      => 'Acme Software S/A',
                'email'     => 'fiscal@acme.com.br',
            ]);
        $update->assertStatus(200);
        $updated = json_decode($update->getJSON(), true)['data'];
        $this->assertSame('Acme Software S/A', $updated['nome']);

        // Delete
        $delete = $this->withHeaders($headers)->delete("/api/v1/admin/nfse/clientes/{$clienteId}");
        $delete->assertStatus(200);

        $missing = $this->withHeaders($headers)->get("/api/v1/admin/nfse/clientes/{$clienteId}");
        $missing->assertStatus(404);
    }
}
