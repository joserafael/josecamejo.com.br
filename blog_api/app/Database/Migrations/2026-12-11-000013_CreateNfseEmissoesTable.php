<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNfseEmissoesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'serie' => [
                'type'       => 'VARCHAR',
                'constraint' => 5,
            ],
            'numero_dps' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'dps_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
            ],
            'ambiente' => [
                'type'       => 'ENUM',
                'constraint' => ['homologacao', 'producao'],
                'default'    => 'homologacao',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['reservada', 'enviada', 'autorizada', 'rejeitada', 'cancelada', 'erro_transporte'],
                'default'    => 'reservada',
            ],
            'tomador_documento' => [
                'type'       => 'VARCHAR',
                'constraint' => 14,
            ],
            'tomador_nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'servico_codigo_trib_nac' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'servico_descricao' => [
                'type' => 'TEXT',
            ],
            'valor_servico' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
            ],
            'chave_acesso' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
            ],
            'dps_xml' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'nfse_xml' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'ultimo_retorno_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('dps_id', 'uq_nfse_dps_id');
        $this->forge->addUniqueKey(['ambiente', 'serie', 'numero_dps'], 'uq_nfse_ambiente_serie_numero');
        $this->forge->addKey('status');
        $this->forge->addKey('ambiente');
        $this->forge->addKey('chave_acesso');
        $this->forge->addKey('created_at');
        $this->forge->createTable('nfse_emissoes');
    }

    public function down(): void
    {
        $this->forge->dropTable('nfse_emissoes', true);
    }
}
