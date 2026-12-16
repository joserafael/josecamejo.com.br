<?php

namespace Tests\Unit;

use App\Libraries\Nfse\DpsBuilder;
use App\Libraries\Nfse\NfseConfig;
use App\Libraries\Nfse\NfseConfigException;
use App\Libraries\Nfse\XmlSigner;
use CodeIgniter\Test\CIUnitTestCase;

final class NfseDpsAndSignerTest extends CIUnitTestCase
{
    /**
     * Generates an ephemeral RSA-2048 keypair + self-signed X.509 cert in memory (no hardcoded certs).
     *
     * @return array{certPem: string, keyPem: string}
     */
    private function generateEphemeralCertificate(): array
    {
        $privKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $this->assertNotFalse($privKey, 'OpenSSL failed to generate RSA keypair.');

        $csr = openssl_csr_new([
            'commonName'       => 'NFSE TEST EMITTER',
            'organizationName' => 'Test Org',
            'countryName'      => 'BR',
        ], $privKey, ['digest_alg' => 'sha256']);
        $this->assertNotFalse($csr, 'OpenSSL failed to generate CSR.');

        $x509 = openssl_csr_sign($csr, null, $privKey, 1, ['digest_alg' => 'sha256']);
        $this->assertNotFalse($x509, 'OpenSSL failed to self-sign certificate.');

        openssl_x509_export($x509, $certPem);
        openssl_pkey_export($privKey, $keyPem);

        return [
            'certPem' => $certPem,
            'keyPem'  => $keyPem,
        ];
    }

    public function testBuildDpsIdHasExact45CharactersAndValidFormat(): void
    {
        $dpsId = DpsBuilder::buildDpsId('3520509', '12.345.678/0001-95', '1', 42);

        $this->assertSame(45, strlen($dpsId));
        $this->assertSame('DPS352050921234567800019500001000000000000042', $dpsId);
    }

    public function testDpsBuilderGeneratesCompactXmlWithIndaiatubaIbgeAndBrasiliaOffset(): void
    {
        $config = new NfseConfig([
            'ambiente'      => 'homologacao',
            'cnpj'          => '12345678000195',
            'im'            => '98765',
            'serie'         => '00001',
            'opSimpNac'     => '3',
            'regEspTrib'    => '0',
            'schemaVersion' => '1.01',
            'verAplic'      => 'BlogNfse_1.0',
        ]);

        $builder = new DpsBuilder();
        $result  = $builder->build([
            'numero_dps'              => 7,
            'tomador_documento'       => '12345678901',
            'tomador_nome'            => 'Tomador Teste',
            'servico_codigo_trib_nac' => '010701',
            'servico_descricao'       => 'Desenvolvimento de software',
            'valor_servico'           => 1250.5,
        ], $config);

        $this->assertSame(45, strlen($result['dps_id']));
        $this->assertStringEndsWith('-03:00', $result['dh_emi']);
        $this->assertStringContainsString('xmlns="http://www.sped.fazenda.gov.br/nfse"', $result['xml']);
        $this->assertStringContainsString('<cLocEmi>3520509</cLocEmi>', $result['xml']);
        $this->assertStringContainsString('<tpAmb>2</tpAmb>', $result['xml']);
        $this->assertStringContainsString('<vServ>1250.50</vServ>', $result['xml']);
        // No pretty-print indentation between tags
        $this->assertStringNotContainsString("\n  <", $result['xml']);
    }

    public function testXmlSignerSignsInfDpsAndVerifiesDigestWithoutWhitespaceMutation(): void
    {
        $creds  = $this->generateEphemeralCertificate();
        $config = new NfseConfig([
            'ambiente'      => 'homologacao',
            'cnpj'          => '12345678000195',
            'im'            => '98765',
            'serie'         => '00001',
            'opSimpNac'     => '3',
            'regEspTrib'    => '0',
            'schemaVersion' => '1.01',
            'verAplic'      => 'BlogNfse_1.0',
        ]);

        $builder = new DpsBuilder();
        $built   = $builder->build([
            'numero_dps'              => 1,
            'tomador_documento'       => '12345678901',
            'tomador_nome'            => 'Cliente Exemplo',
            'servico_codigo_trib_nac' => '010701',
            'servico_descricao'       => 'Consultoria de TI',
            'valor_servico'           => 500.00,
        ], $config);

        $signer    = new XmlSigner();
        $signedXml = $signer->sign($built['xml'], $creds['certPem'], $creds['keyPem'], 'infDPS');

        $this->assertStringContainsString('<Signature xmlns="http://www.w3.org/2000/09/xmldsig#">', $signedXml);
        $this->assertStringContainsString('Algorithm="http://www.w3.org/2001/10/xml-exc-c14n#"', $signedXml);
        $this->assertStringContainsString('Algorithm="http://www.w3.org/2001/04/xmldsig-more#rsa-sha256"', $signedXml);
        $this->assertStringContainsString('URI="#' . $built['dps_id'] . '"', $signedXml);
        $this->assertStringNotContainsString('<ds:Signature', $signedXml);

        // Must pass digest + signature verification untouched
        $this->assertTrue($signer->verify($signedXml, $creds['certPem']));
        $this->assertTrue($signer->verify($signedXml));

        // Mutating whitespace inside signed <infDPS> must break digest verification
        $mutated = str_replace('<cLocEmi>3520509</cLocEmi>', "<cLocEmi> 3520509 </cLocEmi>", $signedXml);
        $this->assertFalse($signer->verify($mutated, $creds['certPem']));
    }

    public function testCancelamentoEventoXmlSignsAndVerifies(): void
    {
        $creds  = $this->generateEphemeralCertificate();
        $config = new NfseConfig([
            'ambiente' => 'homologacao',
            'cnpj'     => '12345678000195',
            'verAplic' => 'BlogNfse_1.0',
        ]);

        $builder = new DpsBuilder();
        $evento  = $builder->buildCancelamentoEvento(
            '35205092212345678000195000000000000126120000000001',
            2,
            'Serviço não prestado conforme acordo entre as partes.',
            $config
        );

        $signer    = new XmlSigner();
        $signedXml = $signer->sign($evento['xml'], $creds['certPem'], $creds['keyPem'], 'infPedReg');

        $this->assertStringContainsString('<e101101>', $signedXml);
        $this->assertTrue($signer->verify($signedXml, $creds['certPem']));
    }

    public function testConfigThrowsExplicitExceptionWhenRequiredEnvVarsMissing(): void
    {
        $config = new NfseConfig([
            'ambiente'    => 'homologacao',
            'cnpj'        => '',
            'certPemPath' => '',
            'keyPemPath'  => '',
        ]);

        try {
            $config->validateForEmission(true);
            $this->fail('Expected NfseConfigException was not thrown.');
        } catch (NfseConfigException $e) {
            $missing = $e->getContext()['missing_env'] ?? [];
            $this->assertContains('NFSE_CNPJ', $missing);
            $this->assertContains('NFSE_CERT_PEM_PATH', $missing);
            $this->assertContains('NFSE_KEY_PEM_PATH', $missing);
        }
    }
}
