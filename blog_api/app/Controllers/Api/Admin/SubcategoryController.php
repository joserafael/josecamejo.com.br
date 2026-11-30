<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Models\BlogCategoryModel;
use App\Models\BlogSubcategoryModel;
use CodeIgniter\HTTP\ResponseInterface;

class SubcategoryController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $model = new BlogSubcategoryModel();
        if ($categoryId = $this->request->getGet('blog_category_id')) {
            $model->where('blog_category_id', (int) $categoryId);
        }
        if ($language = $this->request->getGet('language')) {
            $model->where('language', $language);
        }

        return $this->respond([
            'data' => $model->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function show(int $id): ResponseInterface
    {
        $subcategory = (new BlogSubcategoryModel())->find($id);
        if (! $subcategory) {
            return $this->failNotFound('Subcategory not found.');
        }

        return $this->respond(['data' => $subcategory]);
    }

    public function create(): ResponseInterface
    {
        $data  = $this->getPayload();
        $rules = [
            'blog_category_id' => 'required|is_natural_no_zero',
            'name'             => 'required|min_length[2]|max_length[255]',
            'slug'             => 'permit_empty|max_length[255]',
            'description'      => 'permit_empty|string',
            'language'         => 'permit_empty|in_list[pt,en,es]',
            'is_active'        => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'       => 'permit_empty|integer',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        if (! (new BlogCategoryModel())->find((int) $data['blog_category_id'])) {
            return $this->failValidationErrors(['blog_category_id' => 'Parent category does not exist.']);
        }

        $model = new BlogSubcategoryModel();
        $id    = $model->insert([
            'blog_category_id' => (int) $data['blog_category_id'],
            'name'             => trim($data['name']),
            'slug'             => $this->generateUniqueSlug('blog_subcategories', ! empty($data['slug']) ? (string) $data['slug'] : (string) $data['name']),
            'description'      => $data['description'] ?? null,
            'language'         => $data['language'] ?? 'pt',
            'is_active'        => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
            'sort_order'       => (int) ($data['sort_order'] ?? 0),
        ]);

        return $this->respondCreated(['data' => $model->find($id)]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new BlogSubcategoryModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Subcategory not found.');
        }

        $data  = $this->getPayload();
        $rules = [
            'blog_category_id' => 'permit_empty|is_natural_no_zero',
            'name'             => 'permit_empty|min_length[2]|max_length[255]',
            'slug'             => 'permit_empty|max_length[255]',
            'description'      => 'permit_empty|string',
            'language'         => 'permit_empty|in_list[pt,en,es]',
            'is_active'        => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'       => 'permit_empty|integer',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $update = [];
        if (array_key_exists('blog_category_id', $data)) {
            if (! (new BlogCategoryModel())->find((int) $data['blog_category_id'])) {
                return $this->failValidationErrors(['blog_category_id' => 'Parent category does not exist.']);
            }
            $update['blog_category_id'] = (int) $data['blog_category_id'];
        }
        foreach (['name', 'description', 'language'] as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        if (! empty($data['slug'])) {
            $update['slug'] = $this->generateUniqueSlug('blog_subcategories', (string) $data['slug'], $id);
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
        $model = new BlogSubcategoryModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Subcategory not found.');
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Subcategory deleted successfully.']);
    }
}
