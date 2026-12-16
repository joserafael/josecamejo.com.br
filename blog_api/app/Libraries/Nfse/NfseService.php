<?php

namespace App\Libraries\Nfse;

use App\Models\NfseEmissaoModel;
use CodeIgniter\Database\BaseConnection;

class NfseService
{
    private NfseConfig $config;
    private DpsBuilder $builder;
    private XmlSigner $signer;
    private SefinClientInterface $client;
    private NfseEmissaoModel $model;
    private BaseConnection $db;

    public function __construct(
        ?NfseConfig $config = null,
        ?DpsBuilder $builder = null,
        ?XmlSigner $signer = null,
        ?SefinClientInterface $client = null,
        ?NfseEmissaoModel $model = null,
        ?BaseConnection $db = null
    ) {
        $this->config  = $config ?? new NfseConfig();
        $this->builder = $builder ?? new DpsBuilder();
        $this->signer  = $signer ?? new XmlSigner();
        $this->client  = $client ?? new SefinClient($this->config);
        $this->model   = $model ?? new NfseEmissaoModel();
        $this->db      = $db ?? db_connect();
    }

    public function getConfig(): NfseConfig
    {
        return $this->config;
    }

    /**
     * Reserves (ambiente, serie, numero_dps) in MySQL BEFORE signing and transmitting.
     * On timeout or HTTP 5xx, preserves the same dps_id and signed XML with status='erro_transporte'.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function emitir(array $payload, bool $requireCertFiles = true): array
    {
        $this->config->validateForEmission($requireCertFiles);

        $ambiente = $this->config->ambiente;
        $serie    = $this->config->getNormalizedSerie();

        // 1. Reserve sequence atomically in MySQL BEFORE signing/sending
        $emissao = $this->reservarNumeracao($ambiente, $serie, $payload);

        // 2. Build & sign DPS XML
        $dpsData = array_merge($payload, [
            'serie'      => $emissao['serie'],
            'numero_dps' => $emissao['numero_dps'],
            'dps_id'     => $emissao['dps_id'],
        ]);

        $built     = $this->builder->build($dpsData, $this->config);
        $signedXml = $this->signer->sign(
            $built['xml'],
            $this->config->certPemPath,
            $this->config->keyPemPath,
            'infDPS'
        );

        $this->model->update($emissao['id'], [
            'dps_xml' => $signedXml,
            'status'  => NfseEmissaoModel::STATUS_ENVIADA,
        ]);

        // 3. Transmit to Sefin Nacional
        return $this->transmitirDps((int) $emissao['id'], $signedXml);
    }

    /**
     * Idempotent retry of an existing DPS without burning a new numero_dps.
     * Reuses the exact same (ambiente, serie, numero_dps, dps_id) and signed dps_xml.
     *
     * @return array<string, mixed>
     */
    public function reenviar(int $id, bool $requireCertFiles = true): array
    {
        $emissao = $this->model->find($id);
        if (! $emissao) {
            throw new NfseException('Emissão NFS-e não encontrada.', 404);
        }

        $blockedStatuses = [
            NfseEmissaoModel::STATUS_AUTORIZADA,
            NfseEmissaoModel::STATUS_CANCELADA,
        ];
        if (in_array($emissao['status'], $blockedStatuses, true)) {
            throw new NfseException(
                "Não é possível reenviar uma emissão com status '{$emissao['status']}'.",
                409
            );
        }

        $this->config->validateForEmission($requireCertFiles);

        $signedXml = (string) ($emissao['dps_xml'] ?? '');
        if (trim($signedXml) === '') {
            // Was reserved but failed before signing: build & sign using the SAME reserved numero_dps and dps_id
            $built = $this->builder->build([
                'serie'                   => $emissao['serie'],
                'numero_dps'              => $emissao['numero_dps'],
                'dps_id'                  => $emissao['dps_id'],
                'tomador_documento'       => $emissao['tomador_documento'],
                'tomador_nome'            => $emissao['tomador_nome'],
                'servico_codigo_trib_nac' => $emissao['servico_codigo_trib_nac'],
                'servico_descricao'       => $emissao['servico_descricao'],
                'valor_servico'           => $emissao['valor_servico'],
            ], $this->config);

            $signedXml = $this->signer->sign(
                $built['xml'],
                $this->config->certPemPath,
                $this->config->keyPemPath,
                'infDPS'
            );

            $this->model->update($id, [
                'dps_xml' => $signedXml,
            ]);
        }

        $this->model->update($id, [
            'status' => NfseEmissaoModel::STATUS_ENVIADA,
        ]);

        return $this->transmitirDps($id, $signedXml);
    }

    /**
     * Registers cancellation event (e101101) for an authorized NFS-e.
     *
     * @return array<string, mixed>
     */
    public function cancelar(int $id, int $cMotivo, string $xMotivo, bool $requireCertFiles = true): array
    {
        $emissao = $this->model->find($id);
        if (! $emissao) {
            throw new NfseException('Emissão NFS-e não encontrada.', 404);
        }

        if ($emissao['status'] !== NfseEmissaoModel::STATUS_AUTORIZADA) {
            throw new NfseException(
                "Somente NFS-e com status 'autorizada' pode ser cancelada (status atual: '{$emissao['status']}').",
                409
            );
        }

        $chaveAcesso = trim((string) ($emissao['chave_acesso'] ?? ''));
        if ($chaveAcesso === '') {
            throw new NfseException('Emissão não possui chave de acesso registrada para cancelamento.', 422);
        }

        $this->config->validateForEmission($requireCertFiles);

        $evento      = $this->builder->buildCancelamentoEvento($chaveAcesso, $cMotivo, $xMotivo, $this->config);
        $signedEvent = $this->signer->sign(
            $evento['xml'],
            $this->config->certPemPath,
            $this->config->keyPemPath,
            'infPedReg'
        );

        try {
            $response = $this->client->registrarEventoCancelamento($chaveAcesso, $signedEvent);
        } catch (NfseTransportException $e) {
            $this->model->update($id, [
                'ultimo_retorno_json' => json_encode([
                    'operacao' => 'cancelamento',
                    'error'    => $e->getMessage(),
                    'context'  => $e->getContext(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            throw $e;
        }

        $retornoJson = json_encode([
            'operacao'    => 'cancelamento',
            'http_status' => $response['http_status'],
            'body'        => $response['body'] ?? $response['raw_body'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($response['http_status'] >= 200 && $response['http_status'] < 300) {
            $this->model->update($id, [
                'status'              => NfseEmissaoModel::STATUS_CANCELADA,
                'ultimo_retorno_json' => $retornoJson,
            ]);
        } else {
            $this->model->update($id, [
                'ultimo_retorno_json' => $retornoJson,
            ]);
            throw new NfseException(
                'Sefin Nacional rejeitou o pedido de cancelamento (HTTP ' . $response['http_status'] . ').',
                $response['http_status'] >= 400 && $response['http_status'] < 500 ? $response['http_status'] : 422,
                ['retorno' => $response['body'] ?? $response['raw_body']]
            );
        }

        return (array) $this->model->find($id);
    }

    /**
     * Queries Indaiatuba/SP (3520509) municipal parameters for a given cTribNac.
     *
     * @return array<string, mixed>
     */
    public function consultarParametros(string $cTribNac, ?string $competencia = null): array
    {
        $cleanCode = preg_replace('/[^0-9.]/', '', trim($cTribNac)) ?? '';
        if ($cleanCode === '') {
            throw new NfseException('Código de tributação nacional (cTribNac) inválido.', 422);
        }

        return $this->client->consultarParametrosMunicipais(
            $cleanCode,
            $competencia,
            NfseConfig::MUNICIPIO_IBGE
        );
    }

    /**
     * Atomically reserves the next (ambiente, serie, numero_dps) in MySQL.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function reservarNumeracao(string $ambiente, string $serie, array $payload): array
    {
        $tomadorDoc = preg_replace('/\D+/', '', (string) ($payload['tomador_documento'] ?? '')) ?? '';
        $cTribNac   = preg_replace('/\D+/', '', (string) ($payload['servico_codigo_trib_nac'] ?? '')) ?? '';

        $this->db->transBegin();

        try {
            // Lock latest sequence row for (ambiente, serie) to prevent concurrent duplicate numero_dps
            $query = $this->db->query(
                'SELECT COALESCE(MAX(numero_dps), 0) AS max_num FROM nfse_emissoes WHERE ambiente = ? AND serie = ? FOR UPDATE',
                [$ambiente, $serie]
            );
            $row       = $query ? $query->getRowArray() : null;
            $nextNum   = ((int) ($row['max_num'] ?? 0)) + 1;
            $dpsId     = DpsBuilder::buildDpsId(NfseConfig::MUNICIPIO_IBGE, $this->config->cnpj, $serie, $nextNum);

            $clienteId = isset($payload['cliente_id']) && is_numeric($payload['cliente_id']) && (int) $payload['cliente_id'] > 0
                ? (int) $payload['cliente_id']
                : null;

            $insertId = $this->model->insert([
                'serie'                   => $serie,
                'numero_dps'              => $nextNum,
                'dps_id'                  => $dpsId,
                'ambiente'                => $ambiente,
                'status'                  => NfseEmissaoModel::STATUS_RESERVADA,
                'cliente_id'              => $clienteId,
                'tomador_documento'       => $tomadorDoc,
                'tomador_nome'            => trim((string) ($payload['tomador_nome'] ?? '')),
                'servico_codigo_trib_nac' => $cTribNac,
                'servico_descricao'       => trim((string) ($payload['servico_descricao'] ?? '')),
                'valor_servico'           => number_format((float) ($payload['valor_servico'] ?? 0), 2, '.', ''),
            ], true);

            if (! $insertId) {
                throw new NfseException('Falha ao reservar numeração de DPS no banco de dados.', 500);
            }

            $this->db->transCommit();

            return (array) $this->model->find($insertId);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Transmits an already-signed DPS XML to Sefin Nacional and persists the outcome.
     *
     * @return array<string, mixed>
     */
    private function transmitirDps(int $id, string $signedXml): array
    {
        try {
            $response = $this->client->enviarDps($signedXml);
        } catch (NfseTransportException $e) {
            $this->model->update($id, [
                'status'              => NfseEmissaoModel::STATUS_ERRO_TRANSPORTE,
                'ultimo_retorno_json' => json_encode([
                    'operacao'    => 'emissao',
                    'error'       => $e->getMessage(),
                    'http_status' => $e->getHttpStatus(),
                    'context'     => $e->getContext(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            return (array) $this->model->find($id);
        }

        $body       = $response['body'];
        $httpStatus = $response['http_status'];
        $retorno    = json_encode([
            'operacao'    => 'emissao',
            'http_status' => $httpStatus,
            'body'        => $body ?? $response['raw_body'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($httpStatus >= 200 && $httpStatus < 300) {
            $chaveAcesso = is_array($body) ? (string) ($body['chaveAcesso'] ?? $body['idDps'] ?? '') : '';
            $nfseXml     = null;

            if (is_array($body) && ! empty($body['nfseXmlGZipB64']) && is_string($body['nfseXmlGZipB64'])) {
                $decoded = base64_decode($body['nfseXmlGZipB64'], true);
                if ($decoded !== false) {
                    $inflated = @gzdecode($decoded);
                    $nfseXml  = $inflated !== false ? $inflated : $decoded;
                }
            }

            $this->model->update($id, [
                'status'              => NfseEmissaoModel::STATUS_AUTORIZADA,
                'chave_acesso'        => $chaveAcesso !== '' ? $chaveAcesso : null,
                'nfse_xml'            => $nfseXml,
                'ultimo_retorno_json' => $retorno,
            ]);
        } else {
            $this->model->update($id, [
                'status'              => NfseEmissaoModel::STATUS_REJEITADA,
                'ultimo_retorno_json' => $retorno,
            ]);
        }

        return (array) $this->model->find($id);
    }
}
