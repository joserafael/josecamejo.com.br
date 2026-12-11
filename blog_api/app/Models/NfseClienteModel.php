<?php

namespace App\Models;

use CodeIgniter\Model;

class NfseClienteModel extends Model
{
    public const TIPO_PF = 'PF';
    public const TIPO_PJ = 'PJ';

    protected $table            = 'nfse_clientes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'documento',
        'tipo_pessoa',
        'nome',
        'email',
        'telefone',
        'inscricao_municipal',
        'cep',
        'logradouro',
        'numero',
        'complemento',
        'bairro',
        'cidade',
        'uf',
        'codigo_municipio_ibge',
        'observacoes',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
