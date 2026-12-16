<?php

namespace App\Models;

use CodeIgniter\Model;

class NfseEmissaoModel extends Model
{
    public const AMBIENTE_HOMOLOGACAO = 'homologacao';
    public const AMBIENTE_PRODUCAO    = 'producao';

    public const STATUS_RESERVADA       = 'reservada';
    public const STATUS_ENVIADA         = 'enviada';
    public const STATUS_AUTORIZADA      = 'autorizada';
    public const STATUS_REJEITADA       = 'rejeitada';
    public const STATUS_CANCELADA       = 'cancelada';
    public const STATUS_ERRO_TRANSPORTE = 'erro_transporte';

    protected $table            = 'nfse_emissoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'serie',
        'numero_dps',
        'dps_id',
        'ambiente',
        'status',
        'cliente_id',
        'tomador_documento',
        'tomador_nome',
        'servico_codigo_trib_nac',
        'servico_descricao',
        'valor_servico',
        'chave_acesso',
        'dps_xml',
        'nfse_xml',
        'ultimo_retorno_json',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
