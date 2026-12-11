<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNfseClientesTable extends Migration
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
            'documento' => [
                'type'       => 'VARCHAR',
                'constraint' => 14,
            ],
            'tipo_pessoa' => [
                'type'       => 'ENUM',
                'constraint' => ['PF', 'PJ'],
                'default'    => 'PJ',
            ],
            'nome' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'telefone' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'inscricao_municipal' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'cep' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => true,
            ],
            'logradouro' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'numero' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'complemento' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'bairro' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'cidade' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'uf' => [
                'type'       => 'CHAR',
                'constraint' => 2,
                'null'       => true,
            ],
            'codigo_municipio_ibge' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'null'       => true,
            ],
            'observacoes' => [
                'type' => 'TEXT',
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
        $this->forge->addUniqueKey('documento', 'uq_nfse_clientes_documento');
        $this->forge->addKey('nome');
        $this->forge->createTable('nfse_clientes');

        // Link optional cliente_id on nfse_emissoes (keeps tomador_* snapshot immutable)
        $this->forge->addColumn('nfse_emissoes', [
            'cliente_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'status',
            ],
        ]);
        $this->db->query(
            'ALTER TABLE `nfse_emissoes` ADD CONSTRAINT `fk_nfse_emissoes_cliente_id` '
            . 'FOREIGN KEY (`cliente_id`) REFERENCES `nfse_clientes`(`id`) ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    public function down(): void
    {
        if ($this->db->tableExists('nfse_emissoes') && $this->db->fieldExists('cliente_id', 'nfse_emissoes')) {
            try {
                $this->db->query('ALTER TABLE `nfse_emissoes` DROP FOREIGN KEY `fk_nfse_emissoes_cliente_id`');
            } catch (\Throwable) {
                // ignore if constraint doesn't exist
            }
            $this->forge->dropColumn('nfse_emissoes', 'cliente_id');
        }

        $this->forge->dropTable('nfse_clientes', true);
    }
}
