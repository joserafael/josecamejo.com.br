<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBlogPostPivotsTables extends Migration
{
    public function up(): void
    {
        // blog_post_image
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
            'blog_image_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'caption' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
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
        $this->forge->addUniqueKey(['blog_post_id', 'blog_image_id'], 'blog_post_image_post_image_unique');
        $this->forge->addKey(['blog_post_id', 'sort_order'], false, false, 'blog_post_image_post_sort_index');
        $this->forge->addForeignKey('blog_post_id', 'blog_posts', 'id', 'CASCADE', 'CASCADE', 'blog_post_image_blog_post_id_foreign');
        $this->forge->addForeignKey('blog_image_id', 'blog_images', 'id', 'CASCADE', 'CASCADE', 'blog_post_image_blog_image_id_foreign');
        $this->forge->createTable('blog_post_image', true, ['ENGINE' => 'InnoDB']);

        // blog_post_tag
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
            'blog_tag_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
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
        $this->forge->addUniqueKey(['blog_post_id', 'blog_tag_id'], 'blog_post_tag_post_tag_unique');
        $this->forge->addForeignKey('blog_post_id', 'blog_posts', 'id', 'CASCADE', 'CASCADE', 'blog_post_tag_blog_post_id_foreign');
        $this->forge->addForeignKey('blog_tag_id', 'blog_tags', 'id', 'CASCADE', 'CASCADE', 'blog_post_tag_blog_tag_id_foreign');
        $this->forge->createTable('blog_post_tag', true, ['ENGINE' => 'InnoDB']);

        // blog_post_video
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
            'blog_video_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'caption' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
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
        $this->forge->addUniqueKey(['blog_post_id', 'blog_video_id'], 'blog_post_video_post_video_unique');
        $this->forge->addKey(['blog_post_id', 'sort_order'], false, false, 'blog_post_video_post_sort_index');
        $this->forge->addForeignKey('blog_post_id', 'blog_posts', 'id', 'CASCADE', 'CASCADE', 'blog_post_video_blog_post_id_foreign');
        $this->forge->addForeignKey('blog_video_id', 'blog_videos', 'id', 'CASCADE', 'CASCADE', 'blog_post_video_blog_video_id_foreign');
        $this->forge->createTable('blog_post_video', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('blog_post_video', true);
        $this->forge->dropTable('blog_post_tag', true);
        $this->forge->dropTable('blog_post_image', true);
    }
}
