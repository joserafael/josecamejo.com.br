<?php

namespace Tests\Unit;

use App\Libraries\Nfse\DpsBuilder;
use App\Libraries\Nfse\NfseConfig;
use App\Libraries\Nfse\NfseService;
use App\Libraries\Nfse\NfseTransportException;
use App\Libraries\Nfse\SefinClientInterface;
use App\Libraries\Nfse\XmlSigner;
use App\Models\NfseEmissaoModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class NfseServiceIdempotencyTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    /**
     * @return array{certPem: string, keyPem: string}
     */
    private function generateEphemeralCertificate(): array
    {
        $privKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $csr  = openssl_csr_new(['commonName' => 'NFSE IDEMPOTENCY TEST'], $privKey, ['digest_alg' => 'sha256']);
        $x509 = openssl_csr_sign($csr, null, $privKey, 1, ['digest_alg' => 'sha256']);

        openssl_x509_export($x509, $certPem);
        openssl_pkey_export($privKey, $keyPem);

        return ['certPem' => $certPem, 'keyPem' => $keyPem];
    }

    public function testTransportErrorPreservesDpsIdAndAllowsIdempotentRetryWithoutBurningSequence(): void
    {
        $creds  = $this->generateEphemeralCertificate();
        $config = new NfseConfig([
            'ambiente'      => NfseEmissaoModel::AMBIENTE_HOMOLOGACAO,
            'certPemPath'   => $creds['certPem'],
            'keyPemPath'    => $creds['keyPem'],
            'cnpj'          => '12345678000195',
            'im'            => '123456',
            'serie'         => '00001',
            'opSimpNac'     => '3',
            'regEspTrib'    => '0',
            'schemaVersion' => '1.01',
            'verAplic'      => 'BlogNfse_1.0',
        ]);

        $fakeClient = new class () implements SefinClientInterface {
            public int $enviarCalls = 0;

            /** @var list<string> */
            public array $sentXmls = [];

            public function enviarDps(string $signedDpsXml): array
            {
                $this->enviarCalls++;
                $this->sentXmls[] = $signedDpsXml;

                if ($this->enviarCalls === 1) {
                    throw new NfseTransportException('Simulated timeout on first attempt', 504);
                }

                $nfseXml = '<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse"><infNFSe><nNFSe>100</nNFSe></infNFSe></NFSe>';

                return [
                    'http_status' => 201,
                    'body'        => [
                        'chaveAcesso'    => '35205092212345678000195000000000000126120000000001',
                        'nfseXmlGZipB64' => base64_encode((string) gzencode($nfseXml, 9)),
                    ],
                    'raw_body' => '{}',
                ];
            }

            public function registrarEventoCancelamento(string $chaveAcesso, string $signedEventoXml): array
            {
                return [
                    'http_status' => 200,
                    'body'        => ['status' => 'cancelada', 'chaveAcesso' => $chaveAcesso],
                    'raw_body'    => '{}',
                ];
            }

            public function consultarParametrosMunicipais(
                string $cTribNac,
                ?string $competencia = null,
                string $codigoMunicipio = NfseConfig::MUNICIPIO_IBGE
            ): array {
                return [
                    'http_status' => 200,
                    'body'        => ['aliquota' => 2.0, 'municipio' => $codigoMunicipio, 'cTribNac' => $cTribNac],
                    'raw_body'    => '{}',
                    'url'         => 'https://adn.producaorestrita.nfse.gov.br/parametrizacao/3520509/' . $cTribNac,
                ];
            }
        };

        $model   = new NfseEmissaoModel();
        $service = new NfseService($config, new DpsBuilder(), new XmlSigner(), $fakeClient, $model);

        // 1st attempt: fails with timeout -> status = erro_transporte, numero_dps = 1 preserved
        $first = $service->emitir([
            'tomador_documento'       => '12345678901',
            'tomador_nome'            => 'Tomador Idempotente',
            'servico_codigo_trib_nac' => '010701',
            'servico_descricao'       => 'Desenvolvimento de API REST',
            'valor_servico'           => 2000.00,
        ], false);

        $this->assertSame(NfseEmissaoModel::STATUS_ERRO_TRANSPORTE, $first['status']);
        $this->assertSame(1, (int) $first['numero_dps']);
        $this->assertSame(45, strlen($first['dps_id']));
        $this->assertNotEmpty($first['dps_xml']);
        $this->assertSame(1, $model->countAll());

        // 2nd attempt (idempotent retry): reuses exact same dps_id, numero_dps, and signed XML
        $retried = $service->reenviar((int) $first['id'], false);

        $this->assertSame(NfseEmissaoModel::STATUS_AUTORIZADA, $retried['status']);
        $this->assertSame($first['id'], $retried['id']);
        $this->assertSame($first['dps_id'], $retried['dps_id']);
        $this->assertSame((int) $first['numero_dps'], (int) $retried['numero_dps']);
        $this->assertSame('35205092212345678000195000000000000126120000000001', $retried['chave_acesso']);
        $this->assertStringContainsString('<nNFSe>100</nNFSe>', (string) $retried['nfse_xml']);
        $this->assertSame(1, $model->countAll(), 'Retry must not create a second row or burn numero_dps.');
        $this->assertSame(2, $fakeClient->enviarCalls);
        $this->assertSame($fakeClient->sentXmls[0], $fakeClient->sentXmls[1], 'Signed XML must be byte-identical on retry.');

        // 3rd action: cancel authorized NFS-e
        $cancelled = $service->cancelar((int) $retried['id'], 2, 'Serviço cancelado em teste de integração.', false);
        $this->assertSame(NfseEmissaoModel::STATUS_CANCELADA, $cancelled['status']);
    }
}
