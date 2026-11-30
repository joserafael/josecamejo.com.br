<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBlogSubcategoriesTable extends Migration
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
            'blog_category_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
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
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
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
        $this->forge->addUniqueKey('slug', 'blog_subcategories_slug_unique');
        $this->forge->addKey(['blog_category_id', 'is_active', 'sort_order'], false, false, 'blog_subcategories_cat_active_sort_index');
        $this->forge->addKey(['language', 'is_active'], false, false, 'blog_subcategories_language_is_active_index');
        $this->forge->addForeignKey('blog_category_id', 'blog_categories', 'id', 'CASCADE', 'CASCADE', 'blog_subcategories_blog_category_id_foreign');
        $this->forge->createTable('blog_subcategories', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('blog_subcategories', true);
    }
}
