<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBlogCommentsTable extends Migration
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
            ],
            'parent_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'author_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'author_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'author_website' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'content' => [
                'type' => 'TEXT',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected'],
                'default'    => 'pending',
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'approved_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'approved_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addKey(['blog_post_id', 'status'], false, false, 'blog_comments_blog_post_id_status_index');
        $this->forge->addKey('parent_id', false, false, 'blog_comments_parent_id_index');
        $this->forge->addKey('status', false, false, 'blog_comments_status_index');
        $this->forge->addForeignKey('blog_post_id', 'blog_posts', 'id', 'CASCADE', 'CASCADE', 'blog_comments_blog_post_id_foreign');
        $this->forge->addForeignKey('parent_id', 'blog_comments', 'id', 'CASCADE', 'CASCADE', 'blog_comments_parent_id_foreign');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE', 'blog_comments_approved_by_foreign');
        $this->forge->createTable('blog_comments', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('blog_comments', true);
    }
}
