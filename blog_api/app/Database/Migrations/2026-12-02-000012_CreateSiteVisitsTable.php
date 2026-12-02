<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSiteVisitsTable extends Migration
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
            'blog_post_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'ip_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'country' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'Unknown',
            ],
            'country_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
            ],
            'city' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'default'    => 'Unknown',
            ],
            'browser' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'default'    => 'Unknown',
            ],
            'os' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'default'    => 'Unknown',
            ],
            'device_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'desktop',
            ],
            'referrer_source' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'default'    => 'Direct',
            ],
            'referrer_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'utm_source' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('created_at');
        $this->forge->addKey('blog_post_id');
        $this->forge->addKey('country');
        $this->forge->addKey('referrer_source');
        $this->forge->addForeignKey('blog_post_id', 'blog_posts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('site_visits');
    }

    public function down(): void
    {
        $this->forge->dropTable('site_visits', true);
    }
}
