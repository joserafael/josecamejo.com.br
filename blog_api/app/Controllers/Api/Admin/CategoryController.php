<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Models\BlogCategoryModel;
use CodeIgniter\HTTP\ResponseInterface;

class CategoryController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $model = new BlogCategoryModel();
        if ($language = $this->request->getGet('language')) {
            $model->where('language', $language);
        }

        $categories = $model->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();

        return $this->respond(['data' => $categories]);
    }

    public function show(int $id): ResponseInterface
    {
        $category = (new BlogCategoryModel())->find($id);
        if (! $category) {
            return $this->failNotFound('Category not found.');
        }

        return $this->respond(['data' => $category]);
    }

    public function create(): ResponseInterface
    {
        $data  = $this->getPayload();
        $rules = [
            'name'        => 'required|min_length[2]|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'  => 'permit_empty|integer',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $model = new BlogCategoryModel();
        $id    = $model->insert([
            'name'        => trim($data['name']),
            'slug'        => $this->generateUniqueSlug('blog_categories', ! empty($data['slug']) ? (string) $data['slug'] : (string) $data['name']),
            'description' => $data['description'] ?? null,
            'language'    => $data['language'] ?? 'pt',
            'is_active'   => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
            'sort_order'  => (int) ($data['sort_order'] ?? 0),
        ]);

        return $this->respondCreated(['data' => $model->find($id)]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new BlogCategoryModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Category not found.');
        }

        $data  = $this->getPayload();
        $rules = [
            'name'        => 'permit_empty|min_length[2]|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'  => 'permit_empty|integer',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $update = [];
        foreach (['name', 'description', 'language'] as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        if (! empty($data['slug'])) {
            $update['slug'] = $this->generateUniqueSlug('blog_categories', (string) $data['slug'], $id);
        }
        if (array_key_exists('is_active', $data)) {
            $update['is_active'] = ! empty($data['is_active']) ? 1 : 0;
        }
        if (array_key_exists('sort_order', $data)) {
            $update['sort_order'] = (int) $data['sort_order'];
        }

        if ($update !== []) {
            $model->update($id, $update);
        }

        return $this->respond(['data' => $model->find($id)]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new BlogCategoryModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Category not found.');
        }

        $postsCount = db_connect()->table('blog_posts')->where('blog_category_id', $id)->countAllResults();
        if ($postsCount > 0) {
            return $this->failResourceExists('Cannot delete category while posts are still assigned to it.');
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Category deleted successfully.']);
    }
}
