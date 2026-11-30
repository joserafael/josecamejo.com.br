<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Models\BlogTagModel;
use CodeIgniter\HTTP\ResponseInterface;

class TagController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $model = new BlogTagModel();
        if ($language = $this->request->getGet('language')) {
            $model->where('language', $language);
        }

        return $this->respond(['data' => $model->orderBy('name', 'ASC')->findAll()]);
    }

    public function show(int $id): ResponseInterface
    {
        $tag = (new BlogTagModel())->find($id);
        if (! $tag) {
            return $this->failNotFound('Tag not found.');
        }

        return $this->respond(['data' => $tag]);
    }

    public function create(): ResponseInterface
    {
        $data  = $this->getPayload();
        $rules = [
            'name'        => 'required|min_length[1]|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'color'       => 'permit_empty|regex_match[/^#[0-9A-Fa-f]{6}$/]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $model = new BlogTagModel();
        $id    = $model->insert([
            'name'        => trim($data['name']),
            'slug'        => $this->generateUniqueSlug('blog_tags', ! empty($data['slug']) ? (string) $data['slug'] : (string) $data['name']),
            'description' => $data['description'] ?? null,
            'language'    => $data['language'] ?? 'pt',
            'is_active'   => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
            'color'       => $data['color'] ?? '#007bff',
        ]);

        return $this->respondCreated(['data' => $model->find($id)]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new BlogTagModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Tag not found.');
        }

        $data  = $this->getPayload();
        $rules = [
            'name'        => 'permit_empty|min_length[1]|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'color'       => 'permit_empty|regex_match[/^#[0-9A-Fa-f]{6}$/]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $update = [];
        foreach (['name', 'description', 'language', 'color'] as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        if (! empty($data['slug'])) {
            $update['slug'] = $this->generateUniqueSlug('blog_tags', (string) $data['slug'], $id);
        }
        if (array_key_exists('is_active', $data)) {
            $update['is_active'] = ! empty($data['is_active']) ? 1 : 0;
        }

        if ($update !== []) {
            $model->update($id, $update);
        }

        return $this->respond(['data' => $model->find($id)]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new BlogTagModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Tag not found.');
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Tag deleted successfully.']);
    }
}
