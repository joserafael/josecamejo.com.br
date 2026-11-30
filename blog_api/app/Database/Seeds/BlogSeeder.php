<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Default Admin User (idempotent)
        $admin = $this->db->table('users')->where('email', 'admin@blog.local')->get()->getRowArray();
        if (! $admin) {
            $this->db->table('users')->insert([
                'name'              => 'Jose Camejo',
                'email'             => 'admin@blog.local',
                'email_verified_at' => $now,
                'password'          => password_hash('password', PASSWORD_BCRYPT),
                'is_admin'          => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $adminId = (int) $this->db->insertID();
        } else {
            $adminId = (int) $admin['id'];
        }

        // 2. Sample Category
        $category = $this->db->table('blog_categories')->where('slug', 'technology')->get()->getRowArray();
        if (! $category) {
            $this->db->table('blog_categories')->insert([
                'name'        => 'Technology',
                'slug'        => 'technology',
                'description' => 'Software engineering, architecture, and web development.',
                'language'    => 'en',
                'is_active'   => 1,
                'sort_order'  => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        // 3. Sample Subcategory
        $subcategory = $this->db->table('blog_subcategories')->where('slug', 'backend')->get()->getRowArray();
        if (! $subcategory) {
            $this->db->table('blog_subcategories')->insert([
                'blog_category_id' => $categoryId,
                'name'             => 'Backend',
                'slug'             => 'backend',
                'description'      => 'APIs, databases, and server-side PHP.',
                'language'         => 'en',
                'is_active'        => 1,
                'sort_order'       => 1,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $subcategoryId = (int) $this->db->insertID();
        } else {
            $subcategoryId = (int) $subcategory['id'];
        }

        // 4. Sample Tags
        $tags = [
            ['name' => 'PHP', 'slug' => 'php', 'color' => '#777bb4', 'language' => 'en'],
            ['name' => 'CodeIgniter', 'slug' => 'codeigniter', 'color' => '#ee4623', 'language' => 'en'],
        ];
        $tagIds = [];
        foreach ($tags as $tag) {
            $existing = $this->db->table('blog_tags')->where('slug', $tag['slug'])->get()->getRowArray();
            if (! $existing) {
                $this->db->table('blog_tags')->insert([
                    'name'        => $tag['name'],
                    'slug'        => $tag['slug'],
                    'description' => null,
                    'language'    => $tag['language'],
                    'is_active'   => 1,
                    'color'       => $tag['color'],
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $tagIds[] = (int) $this->db->insertID();
            } else {
                $tagIds[] = (int) $existing['id'];
            }
        }

        // 5. Sample Published Post
        $post = $this->db->table('blog_posts')->where('slug', 'welcome-to-my-blog')->get()->getRowArray();
        if (! $post) {
            $this->db->table('blog_posts')->insert([
                'title'               => 'Welcome to My Personal Blog',
                'slug'                => 'welcome-to-my-blog',
                'excerpt'             => 'First post powered by the new CodeIgniter 4 Blog API.',
                'content'             => '<p>Welcome! This blog API supports multilingual posts, categories, subcategories, tags, media attachments, threaded comments, and contact messages.</p>',
                'featured_image'      => null,
                'meta_title'          => 'Welcome to My Personal Blog',
                'meta_description'    => 'First post powered by the new CodeIgniter 4 Blog API.',
                'language'            => 'en',
                'status'              => 'published',
                'is_featured'         => 1,
                'allow_comments'      => 1,
                'views_count'         => 0,
                'sort_order'          => 1,
                'published_at'        => $now,
                'blog_category_id'    => $categoryId,
                'blog_subcategory_id' => $subcategoryId,
                'user_id'             => $adminId,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $postId = (int) $this->db->insertID();

            foreach ($tagIds as $tagId) {
                $this->db->table('blog_post_tag')->insert([
                    'blog_post_id' => $postId,
                    'blog_tag_id'  => $tagId,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        }
    }
}
