<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPostSharesSupport extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('shares_count', 'blog_posts')) {
            $this->forge->addColumn('blog_posts', [
                'shares_count' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                    'after'      => 'views_count',
                ],
            ]);
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'blog_post_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'ip_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('blog_post_id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('blog_post_id', 'blog_posts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('blog_post_shares', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('blog_post_shares', true);

        if ($this->db->fieldExists('shares_count', 'blog_posts')) {
            $this->forge->dropColumn('blog_posts', 'shares_count');
        }
    }
}
