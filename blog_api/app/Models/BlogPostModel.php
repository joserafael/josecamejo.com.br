<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogPostModel extends Model
{
    protected $table            = 'blog_posts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'meta_title',
        'meta_description',
        'language',
        'status',
        'is_featured',
        'allow_comments',
        'views_count',
        'shares_count',
        'sort_order',
        'published_at',
        'blog_category_id',
        'blog_subcategory_id',
        'user_id',
    ];

    /**
     * Hydrate category, subcategory, author, tags, images, and videos for a list of posts.
     */
    public function hydrateRelations(array $posts, bool $includeMedia = false): array
    {
        if ($posts === []) {
            return [];
        }

        $postIds        = array_column($posts, 'id');
        $categoryIds    = array_values(array_unique(array_filter(array_column($posts, 'blog_category_id'))));
        $subcategoryIds = array_values(array_unique(array_filter(array_column($posts, 'blog_subcategory_id'))));
        $userIds        = array_values(array_unique(array_filter(array_column($posts, 'user_id'))));

        $categories = [];
        if ($categoryIds !== []) {
            foreach ($this->db->table('blog_categories')->whereIn('id', $categoryIds)->get()->getResultArray() as $row) {
                $categories[$row['id']] = $row;
            }
        }

        $subcategories = [];
        if ($subcategoryIds !== []) {
            foreach ($this->db->table('blog_subcategories')->whereIn('id', $subcategoryIds)->get()->getResultArray() as $row) {
                $subcategories[$row['id']] = $row;
            }
        }

        $authors = [];
        if ($userIds !== []) {
            foreach ($this->db->table('users')->select('id, name, email')->whereIn('id', $userIds)->get()->getResultArray() as $row) {
                $authors[$row['id']] = $row;
            }
        }

        $tagsByPost = [];
        $tagRows    = $this->db->table('blog_post_tag')
            ->select('blog_post_tag.blog_post_id, blog_tags.*')
            ->join('blog_tags', 'blog_tags.id = blog_post_tag.blog_tag_id')
            ->whereIn('blog_post_tag.blog_post_id', $postIds)
            ->get()
            ->getResultArray();
        foreach ($tagRows as $row) {
            $pid = $row['blog_post_id'];
            unset($row['blog_post_id']);
            $tagsByPost[$pid][] = $row;
        }

        $imagesByPost = [];
        $videosByPost = [];
        if ($includeMedia) {
            $imageRows = $this->db->table('blog_post_image')
                ->select('blog_post_image.blog_post_id, blog_post_image.sort_order AS pivot_sort_order, blog_post_image.caption, blog_images.*')
                ->join('blog_images', 'blog_images.id = blog_post_image.blog_image_id')
                ->whereIn('blog_post_image.blog_post_id', $postIds)
                ->orderBy('blog_post_image.sort_order', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($imageRows as $row) {
                $pid = $row['blog_post_id'];
                unset($row['blog_post_id']);
                $imagesByPost[$pid][] = $row;
            }

            $videoRows = $this->db->table('blog_post_video')
                ->select('blog_post_video.blog_post_id, blog_post_video.sort_order AS pivot_sort_order, blog_post_video.caption, blog_videos.*')
                ->join('blog_videos', 'blog_videos.id = blog_post_video.blog_video_id')
                ->whereIn('blog_post_video.blog_post_id', $postIds)
                ->orderBy('blog_post_video.sort_order', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($videoRows as $row) {
                $pid = $row['blog_post_id'];
                unset($row['blog_post_id']);
                $videosByPost[$pid][] = $row;
            }
        }

        foreach ($posts as &$post) {
            $pid                 = $post['id'];
            $post['category']    = $categories[$post['blog_category_id']] ?? null;
            $post['subcategory'] = $post['blog_subcategory_id'] ? ($subcategories[$post['blog_subcategory_id']] ?? null) : null;
            $post['author']      = $authors[$post['user_id']] ?? null;
            $post['tags']        = $tagsByPost[$pid] ?? [];
            if ($includeMedia) {
                $post['images'] = $imagesByPost[$pid] ?? [];
                $post['videos'] = $videosByPost[$pid] ?? [];
            }
        }
        unset($post);

        return $posts;
    }

    public function syncTags(int $postId, array $tagIds): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('blog_post_tag')->where('blog_post_id', $postId)->delete();

        $uniqueIds = array_values(array_unique(array_map('intval', $tagIds)));
        foreach ($uniqueIds as $tagId) {
            if ($tagId > 0) {
                $this->db->table('blog_post_tag')->insert([
                    'blog_post_id' => $postId,
                    'blog_tag_id'  => $tagId,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        }
    }

    public function syncImages(int $postId, array $images): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('blog_post_image')->where('blog_post_id', $postId)->delete();

        $seen = [];
        foreach ($images as $index => $item) {
            $imageId = is_array($item) ? (int) ($item['blog_image_id'] ?? $item['id'] ?? 0) : (int) $item;
            if ($imageId <= 0 || isset($seen[$imageId])) {
                continue;
            }
            $seen[$imageId] = true;

            $this->db->table('blog_post_image')->insert([
                'blog_post_id'  => $postId,
                'blog_image_id' => $imageId,
                'sort_order'    => is_array($item) ? (int) ($item['sort_order'] ?? $index) : $index,
                'caption'       => is_array($item) ? ($item['caption'] ?? null) : null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    public function syncVideos(int $postId, array $videos): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('blog_post_video')->where('blog_post_id', $postId)->delete();

        $seen = [];
        foreach ($videos as $index => $item) {
            $videoId = is_array($item) ? (int) ($item['blog_video_id'] ?? $item['id'] ?? 0) : (int) $item;
            if ($videoId <= 0 || isset($seen[$videoId])) {
                continue;
            }
            $seen[$videoId] = true;

            $this->db->table('blog_post_video')->insert([
                'blog_post_id'  => $postId,
                'blog_video_id' => $videoId,
                'sort_order'    => is_array($item) ? (int) ($item['sort_order'] ?? $index) : $index,
                'caption'       => is_array($item) ? ($item['caption'] ?? null) : null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }
}
