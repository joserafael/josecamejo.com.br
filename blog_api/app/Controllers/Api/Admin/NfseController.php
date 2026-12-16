<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Libraries\Nfse\NfseConfig;
use App\Libraries\Nfse\NfseConfigException;
use App\Libraries\Nfse\NfseException;
use App\Libraries\Nfse\NfseService;
use App\Libraries\Nfse\NfseTransportException;
use App\Models\NfseEmissaoModel;
use CodeIgniter\HTTP\ResponseInterface;

class NfseController extends BaseApiController
{
    private function makeService(): NfseService
    {
        return new NfseService();
    }

    /**
     * GET /api/v1/admin/nfse
     * Paginated list with optional ?status= and ?ambiente= filters.
     */
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(20, 100);

        $status   = trim((string) ($this->request->getGet('status') ?? ''));
        $ambiente = trim((string) ($this->request->getGet('ambiente') ?? ''));

        $allowedStatuses = [
            NfseEmissaoModel::STATUS_RESERVADA,
            NfseEmissaoModel::STATUS_ENVIADA,
            NfseEmissaoModel::STATUS_AUTORIZADA,
            NfseEmissaoModel::STATUS_REJEITADA,
            NfseEmissaoModel::STATUS_CANCELADA,
            NfseEmissaoModel::STATUS_ERRO_TRANSPORTE,
        ];

        $allowedAmbientes = [
            NfseEmissaoModel::AMBIENTE_HOMOLOGACAO,
            NfseEmissaoModel::AMBIENTE_PRODUCAO,
        ];

        $builder = db_connect()->table('nfse_emissoes');

        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $builder->where('status', $status);
        }
        if ($ambiente !== '' && in_array($ambiente, $allowedAmbientes, true)) {
            $builder->where('ambiente', $ambiente);
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $config = new NfseConfig();

        return $this->respond([
            'data'   => $items,
            'config' => $config->toSafeSummary(),
            'meta'   => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int) ceil($total / max(1, $perPage))),
            ],
        ]);
    }

    /**
     * GET /api/v1/admin/nfse/:id
     */
    public function show(int $id): ResponseInterface
    {
        $model   = new NfseEmissaoModel();
        $emissao = $model->find($id);

        if (! $emissao) {
            return $this->failNotFound('Emissão NFS-e não encontrada.');
        }

        return $this->respond(['data' => $emissao]);
    }

    /**
     * POST /api/v1/admin/nfse
     * Reserves sequence, builds & signs DPS XML, and transmits to Sefin Nacional.
     */
    public function create(): ResponseInterface
    {
        $data = $this->getPayload();

        $rules = [
            'cliente_id'              => 'permit_empty|is_natural_no_zero',
            'tomador_documento'       => 'required|min_length[11]|max_length[18]',
            'tomador_nome'            => 'required|min_length[2]|max_length[255]',
            'tomador_email'           => 'permit_empty|valid_email|max_length[255]',
            'servico_codigo_trib_nac' => 'required|min_length[6]|max_length[20]',
            'servico_codigo_trib_mun' => 'permit_empty|max_length[20]',
            'servico_codigo_nbs'      => 'permit_empty|max_length[20]',
            'servico_descricao'       => 'required|min_length[3]|max_length[2000]',
            'valor_servico'           => 'required|numeric|greater_than[0]',
            'd_compet'                => 'permit_empty|valid_date[Y-m-d]',
            'aliquota_issqn'          => 'permit_empty|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
            'tp_ret_issqn'            => 'permit_empty|in_list[1,2,3]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $docDigits = preg_replace('/\D+/', '', (string) $data['tomador_documento']) ?? '';
        if (! in_array(strlen($docDigits), [11, 14], true)) {
            return $this->failValidationErrors([
                'tomador_documento' => 'Informe um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.',
            ]);
        }

        $cTribDigits = preg_replace('/\D+/', '', (string) $data['servico_codigo_trib_nac']) ?? '';
        if (strlen($cTribDigits) !== 6) {
            return $this->failValidationErrors([
                'servico_codigo_trib_nac' => 'Informe o código de tributação nacional com 6 dígitos (ex: 010701).',
            ]);
        }

        try {
            $emissao = $this->makeService()->emitir($data);

            $statusCode = match ($emissao['status'] ?? '') {
                NfseEmissaoModel::STATUS_AUTORIZADA     => 201,
                NfseEmissaoModel::STATUS_ERRO_TRANSPORTE => 502,
                NfseEmissaoModel::STATUS_REJEITADA      => 422,
                default                                 => 201,
            };

            return $this->respond(['data' => $emissao], $statusCode);
        } catch (NfseConfigException $e) {
            return $this->respond([
                'error'   => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getHttpStatus());
        } catch (NfseException $e) {
            return $this->respond([
                'error'   => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getHttpStatus());
        }
    }

    /**
     * POST /api/v1/admin/nfse/:id/reenviar
     * Idempotent retry of the exact same DPS without burning a new numero_dps.
     */
    public function reenviar(int $id): ResponseInterface
    {
        try {
            $emissao = $this->makeService()->reenviar($id);

            $statusCode = match ($emissao['status'] ?? '') {
                NfseEmissaoModel::STATUS_AUTORIZADA     => 200,
                NfseEmissaoModel::STATUS_ERRO_TRANSPORTE => 502,
                NfseEmissaoModel::STATUS_REJEITADA      => 422,
                default                                 => 200,
            };

            return $this->respond(['data' => $emissao], $statusCode);
        } catch (NfseException $e) {
            return $this->respond([
                'error'   => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getHttpStatus());
        }
    }

    /**
     * POST /api/v1/admin/nfse/:id/cancelar
     * Registers cancellation event e101101 on Sefin Nacional.
     */
    public function cancelar(int $id): ResponseInterface
    {
        $data = $this->getPayload();

        $rules = [
            'c_motivo' => 'required|in_list[1,2,9]',
            'x_motivo' => 'required|min_length[15]|max_length[255]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        try {
            $emissao = $this->makeService()->cancelar(
                $id,
                (int) $data['c_motivo'],
                trim((string) $data['x_motivo'])
            );

            return $this->respond(['data' => $emissao], 200);
        } catch (NfseTransportException $e) {
            return $this->respond([
                'error'   => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getHttpStatus());
        } catch (NfseException $e) {
            return $this->respond([
                'error'   => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getHttpStatus());
        }
    }

    /**
     * GET /api/v1/admin/nfse/parametros/:cTribNac
     * Queries Indaiatuba/SP (IBGE 3520509) municipal parameters on ADN.
     */
    public function parametros(string $cTribNac): ResponseInterface
    {
        $competencia = $this->request->getGet('competencia');
        $compStr     = is_string($competencia) && trim($competencia) !== '' ? trim($competencia) : null;

        try {
            $result = $this->makeService()->consultarParametros($cTribNac, $compStr);

            return $this->respond([
                'data' => [
                    'municipio_ibge' => NfseConfig::MUNICIPIO_IBGE,
                    'c_trib_nac'     => $cTribNac,
                    'competencia'    => $compStr,
                    'url'            => $result['url'] ?? null,
                    'http_status'    => $result['http_status'],
                    'parametros'     => $result['body'] ?? $result['raw_body'],
                ],
            ], $result['http_status'] >= 200 && $result['http_status'] < 300 ? 200 : $result['http_status']);
        } catch (NfseException $e) {
            return $this->respond([
                'error'   => $e->getMessage(),
                'context' => $e->getContext(),
            ], $e->getHttpStatus());
        }
    }
}
