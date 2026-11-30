<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBlogTagsTable extends Migration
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
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'language' => [
                'type'       => 'ENUM',
                'constraint' => ['pt', 'en', 'es'],
                'default'    => 'pt',
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'color' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'default'    => '#007bff',
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug', 'blog_tags_slug_unique');
        $this->forge->addKey('is_active', false, false, 'blog_tags_is_active_index');
        $this->forge->addKey(['language', 'is_active'], false, false, 'blog_tags_language_is_active_index');
        $this->forge->createTable('blog_tags', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('blog_tags', true);
    }
}
