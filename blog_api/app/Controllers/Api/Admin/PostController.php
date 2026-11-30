<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Libraries\TokenAuth;
use App\Models\BlogCategoryModel;
use App\Models\BlogPostModel;
use App\Models\BlogSubcategoryModel;
use CodeIgniter\HTTP\ResponseInterface;

class PostController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(15, 100);

        $model   = new BlogPostModel();
        $builder = db_connect()->table('blog_posts');

        if ($status = $this->request->getGet('status')) {
            $builder->where('status', $status);
        }
        if ($language = $this->request->getGet('language')) {
            $builder->where('language', $language);
        }
        if ($categoryId = $this->request->getGet('blog_category_id')) {
            $builder->where('blog_category_id', (int) $categoryId);
        }
        if ($search = $this->request->getGet('search')) {
            $builder->groupStart()
                ->like('title', $search)
                ->orLike('excerpt', $search)
            ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $posts = $builder
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $posts = $model->hydrateRelations($posts, false);

        return $this->paginated($posts, $total, $page, $perPage);
    }

    public function show(int $id): ResponseInterface
    {
        $model = new BlogPostModel();
        $post  = $model->find($id);

        if (! $post) {
            return $this->failNotFound('Post not found.');
        }

        [$hydrated] = $model->hydrateRelations([$post], true);

        return $this->respond(['data' => $hydrated]);
    }

    public function create(): ResponseInterface
    {
        $data  = $this->getPayload();
        $rules = [
            'title'               => 'required|min_length[2]|max_length[255]',
            'slug'                => 'permit_empty|max_length[255]',
            'excerpt'             => 'permit_empty|string',
            'content'             => 'required|string',
            'featured_image'      => 'permit_empty|max_length[255]',
            'meta_title'          => 'permit_empty|max_length[255]',
            'meta_description'    => 'permit_empty|string',
            'language'            => 'permit_empty|in_list[pt,en,es]',
            'status'              => 'permit_empty|in_list[draft,published,archived]',
            'is_featured'         => 'permit_empty|in_list[0,1,true,false]',
            'allow_comments'      => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'          => 'permit_empty|integer',
            'published_at'        => 'permit_empty|valid_date[Y-m-d H:i:s]',
            'blog_category_id'    => 'required|is_natural_no_zero',
            'blog_subcategory_id' => 'permit_empty|is_natural_no_zero',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        if (! (new BlogCategoryModel())->find((int) $data['blog_category_id'])) {
            return $this->failValidationErrors(['blog_category_id' => 'Category does not exist.']);
        }

        $subcategoryId = ! empty($data['blog_subcategory_id']) ? (int) $data['blog_subcategory_id'] : null;
        if ($subcategoryId !== null && ! (new BlogSubcategoryModel())->find($subcategoryId)) {
            return $this->failValidationErrors(['blog_subcategory_id' => 'Subcategory does not exist.']);
        }

        $status      = $data['status'] ?? 'draft';
        $publishedAt = $data['published_at'] ?? ($status === 'published' ? date('Y-m-d H:i:s') : null);
        $slugSource  = ! empty($data['slug']) ? (string) $data['slug'] : (string) $data['title'];
        $user        = TokenAuth::user();

        $model = new BlogPostModel();
        $id    = (int) $model->insert([
            'title'               => trim($data['title']),
            'slug'                => $this->generateUniqueSlug('blog_posts', $slugSource),
            'excerpt'             => $data['excerpt'] ?? null,
            'content'             => $data['content'],
            'featured_image'      => $data['featured_image'] ?? null,
            'meta_title'          => $data['meta_title'] ?? null,
            'meta_description'    => $data['meta_description'] ?? null,
            'language'            => $data['language'] ?? 'en',
            'status'              => $status,
            'is_featured'         => ! empty($data['is_featured']) ? 1 : 0,
            'allow_comments'      => array_key_exists('allow_comments', $data) ? (! empty($data['allow_comments']) ? 1 : 0) : 1,
            'sort_order'          => (int) ($data['sort_order'] ?? 0),
            'published_at'        => $publishedAt,
            'blog_category_id'    => (int) $data['blog_category_id'],
            'blog_subcategory_id' => $subcategoryId,
            'user_id'             => (int) $user['id'],
        ]);

        if (isset($data['tag_ids']) && is_array($data['tag_ids'])) {
            $model->syncTags($id, $data['tag_ids']);
        }
        if (isset($data['images']) && is_array($data['images'])) {
            $model->syncImages($id, $data['images']);
        }
        if (isset($data['videos']) && is_array($data['videos'])) {
            $model->syncVideos($id, $data['videos']);
        }

        [$hydrated] = $model->hydrateRelations([$model->find($id)], true);

        return $this->respondCreated(['data' => $hydrated]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new BlogPostModel();
        $post  = $model->find($id);

        if (! $post) {
            return $this->failNotFound('Post not found.');
        }

        $data  = $this->getPayload();
        $rules = [
            'title'               => 'permit_empty|min_length[2]|max_length[255]',
            'slug'                => 'permit_empty|max_length[255]',
            'excerpt'             => 'permit_empty|string',
            'content'             => 'permit_empty|string',
            'featured_image'      => 'permit_empty|max_length[255]',
            'meta_title'          => 'permit_empty|max_length[255]',
            'meta_description'    => 'permit_empty|string',
            'language'            => 'permit_empty|in_list[pt,en,es]',
            'status'              => 'permit_empty|in_list[draft,published,archived]',
            'is_featured'         => 'permit_empty|in_list[0,1,true,false]',
            'allow_comments'      => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'          => 'permit_empty|integer',
            'published_at'        => 'permit_empty|valid_date[Y-m-d H:i:s]',
            'blog_category_id'    => 'permit_empty|is_natural_no_zero',
            'blog_subcategory_id' => 'permit_empty|is_natural_no_zero',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $update = [];
        foreach (['title', 'excerpt', 'content', 'featured_image', 'meta_title', 'meta_description', 'language', 'status'] as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }

        if (array_key_exists('slug', $data) && $data['slug'] !== '') {
            $update['slug'] = $this->generateUniqueSlug('blog_posts', (string) $data['slug'], $id);
        }

        if (array_key_exists('is_featured', $data)) {
            $update['is_featured'] = ! empty($data['is_featured']) ? 1 : 0;
        }
        if (array_key_exists('allow_comments', $data)) {
            $update['allow_comments'] = ! empty($data['allow_comments']) ? 1 : 0;
        }
        if (array_key_exists('sort_order', $data)) {
            $update['sort_order'] = (int) $data['sort_order'];
        }
        if (array_key_exists('blog_category_id', $data)) {
            if (! (new BlogCategoryModel())->find((int) $data['blog_category_id'])) {
                return $this->failValidationErrors(['blog_category_id' => 'Category does not exist.']);
            }
            $update['blog_category_id'] = (int) $data['blog_category_id'];
        }
        if (array_key_exists('blog_subcategory_id', $data)) {
            if ($data['blog_subcategory_id'] === null || $data['blog_subcategory_id'] === '') {
                $update['blog_subcategory_id'] = null;
            } else {
                if (! (new BlogSubcategoryModel())->find((int) $data['blog_subcategory_id'])) {
                    return $this->failValidationErrors(['blog_subcategory_id' => 'Subcategory does not exist.']);
                }
                $update['blog_subcategory_id'] = (int) $data['blog_subcategory_id'];
            }
        }
        if (array_key_exists('published_at', $data)) {
            $update['published_at'] = $data['published_at'] ?: null;
        } elseif (($update['status'] ?? null) === 'published' && empty($post['published_at'])) {
            $update['published_at'] = date('Y-m-d H:i:s');
        }

        if ($update !== []) {
            $model->update($id, $update);
        }

        if (array_key_exists('tag_ids', $data) && is_array($data['tag_ids'])) {
            $model->syncTags($id, $data['tag_ids']);
        }
        if (array_key_exists('images', $data) && is_array($data['images'])) {
            $model->syncImages($id, $data['images']);
        }
        if (array_key_exists('videos', $data) && is_array($data['videos'])) {
            $model->syncVideos($id, $data['videos']);
        }

        [$hydrated] = $model->hydrateRelations([$model->find($id)], true);

        return $this->respond(['data' => $hydrated]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new BlogPostModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Post not found.');
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Post deleted successfully.']);
    }
}
