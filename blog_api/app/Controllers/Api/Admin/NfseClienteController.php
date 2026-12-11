<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Models\NfseClienteModel;
use CodeIgniter\HTTP\ResponseInterface;

class NfseClienteController extends BaseApiController
{
    /**
     * GET /api/v1/admin/nfse/clientes
     * Paginated list with optional ?q= search across nome, documento, and email.
     */
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(20, 100);

        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $tipo   = strtoupper(trim((string) ($this->request->getGet('tipo_pessoa') ?? '')));

        $builder = db_connect()->table('nfse_clientes');

        if (in_array($tipo, [NfseClienteModel::TIPO_PF, NfseClienteModel::TIPO_PJ], true)) {
            $builder->where('tipo_pessoa', $tipo);
        }

        if ($search !== '') {
            $digits = preg_replace('/\D+/', '', $search) ?? '';
            $builder->groupStart()
                ->like('nome', $search)
                ->orLike('email', $search)
                ->orLike('documento', $digits !== '' ? $digits : $search)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('nome', 'ASC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        return $this->paginated($items, $total, $page, $perPage);
    }

    /**
     * GET /api/v1/admin/nfse/clientes/:id
     */
    public function show(int $id): ResponseInterface
    {
        $model   = new NfseClienteModel();
        $cliente = $model->find($id);

        if (! $cliente) {
            return $this->failNotFound('Cliente não encontrado.');
        }

        return $this->respond(['data' => $cliente]);
    }

    /**
     * POST /api/v1/admin/nfse/clientes
     */
    public function create(): ResponseInterface
    {
        $data   = $this->getPayload();
        $errors = $this->validateClientePayload($data);
        if ($errors !== []) {
            return $this->failValidationErrors($errors);
        }

        $normalized = $this->normalizePayload($data);
        $model      = new NfseClienteModel();

        if ($model->where('documento', $normalized['documento'])->first()) {
            return $this->failValidationErrors([
                'documento' => 'Já existe um cliente cadastrado com este CPF/CNPJ.',
            ]);
        }

        $id = $model->insert($normalized, true);

        return $this->respondCreated(['data' => $model->find($id)]);
    }

    /**
     * PUT/PATCH /api/v1/admin/nfse/clientes/:id
     */
    public function update(int $id): ResponseInterface
    {
        $model   = new NfseClienteModel();
        $cliente = $model->find($id);

        if (! $cliente) {
            return $this->failNotFound('Cliente não encontrado.');
        }

        $data   = $this->getPayload();
        $errors = $this->validateClientePayload($data);
        if ($errors !== []) {
            return $this->failValidationErrors($errors);
        }

        $normalized = $this->normalizePayload($data);

        $duplicate = $model
            ->where('documento', $normalized['documento'])
            ->where('id !=', $id)
            ->first();
        if ($duplicate) {
            return $this->failValidationErrors([
                'documento' => 'Já existe outro cliente cadastrado com este CPF/CNPJ.',
            ]);
        }

        $model->update($id, $normalized);

        return $this->respond(['data' => $model->find($id)]);
    }

    /**
     * DELETE /api/v1/admin/nfse/clientes/:id
     */
    public function delete(int $id): ResponseInterface
    {
        $model = new NfseClienteModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Cliente não encontrado.');
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Cliente removido com sucesso.']);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, string>
     */
    private function validateClientePayload(array $data): array
    {
        $rules = [
            'documento'             => 'required|min_length[11]|max_length[18]',
            'nome'                  => 'required|min_length[2]|max_length[255]',
            'email'                 => 'permit_empty|valid_email|max_length[255]',
            'telefone'              => 'permit_empty|max_length[30]',
            'inscricao_municipal'   => 'permit_empty|max_length[30]',
            'cep'                   => 'permit_empty|max_length[10]',
            'logradouro'            => 'permit_empty|max_length[255]',
            'numero'                => 'permit_empty|max_length[30]',
            'complemento'           => 'permit_empty|max_length[120]',
            'bairro'                => 'permit_empty|max_length[120]',
            'cidade'                => 'permit_empty|max_length[120]',
            'uf'                    => 'permit_empty|alpha|exact_length[2]',
            'codigo_municipio_ibge' => 'permit_empty|numeric|exact_length[7]',
            'observacoes'           => 'permit_empty|max_length[2000]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->validator->getErrors();
        }

        $docDigits = preg_replace('/\D+/', '', (string) $data['documento']) ?? '';
        if (! in_array(strlen($docDigits), [11, 14], true)) {
            return ['documento' => 'Informe um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.'];
        }

        if (! empty($data['cep'])) {
            $cepDigits = preg_replace('/\D+/', '', (string) $data['cep']) ?? '';
            if (strlen($cepDigits) !== 8) {
                return ['cep' => 'CEP deve conter exatamente 8 dígitos.'];
            }
        }

        return [];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data): array
    {
        $docDigits = preg_replace('/\D+/', '', (string) $data['documento']) ?? '';
        $cepDigits = isset($data['cep']) ? (preg_replace('/\D+/', '', (string) $data['cep']) ?? '') : '';
        $ibge      = isset($data['codigo_municipio_ibge']) ? (preg_replace('/\D+/', '', (string) $data['codigo_municipio_ibge']) ?? '') : '';
        $uf        = isset($data['uf']) ? strtoupper(trim((string) $data['uf'])) : '';

        return [
            'documento'             => $docDigits,
            'tipo_pessoa'           => strlen($docDigits) === 11 ? NfseClienteModel::TIPO_PF : NfseClienteModel::TIPO_PJ,
            'nome'                  => trim((string) $data['nome']),
            'email'                 => $this->nullableString($data['email'] ?? null),
            'telefone'              => $this->nullableString($data['telefone'] ?? null),
            'inscricao_municipal'   => $this->nullableString($data['inscricao_municipal'] ?? null),
            'cep'                   => $cepDigits !== '' ? $cepDigits : null,
            'logradouro'            => $this->nullableString($data['logradouro'] ?? null),
            'numero'                => $this->nullableString($data['numero'] ?? null),
            'complemento'           => $this->nullableString($data['complemento'] ?? null),
            'bairro'                => $this->nullableString($data['bairro'] ?? null),
            'cidade'                => $this->nullableString($data['cidade'] ?? null),
            'uf'                    => $uf !== '' ? $uf : null,
            'codigo_municipio_ibge' => $ibge !== '' ? $ibge : null,
            'observacoes'           => $this->nullableString($data['observacoes'] ?? null),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
