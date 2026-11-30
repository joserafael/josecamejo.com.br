<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Models\BlogImageModel;
use CodeIgniter\HTTP\ResponseInterface;

class ImageController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(20, 100);

        $builder = db_connect()->table('blog_images');
        if ($language = $this->request->getGet('language')) {
            $builder->where('language', $language);
        }
        if ($this->request->getGet('is_active') !== null) {
            $builder->where('is_active', (int) $this->request->getGet('is_active'));
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        return $this->paginated($items, $total, $page, $perPage);
    }

    public function show(int $id): ResponseInterface
    {
        $image = (new BlogImageModel())->find($id);
        if (! $image) {
            return $this->failNotFound('Image not found.');
        }

        return $this->respond(['data' => $image]);
    }

    public function create(): ResponseInterface
    {
        $file = $this->request->getFile('file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->failValidationErrors(['file' => 'A valid image file is required.']);
        }

        $rules = [
            'file'        => 'uploaded[file]|is_image[file]|max_size[file,10240]',
            'title'       => 'permit_empty|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'alt_text'    => 'permit_empty|max_length[255]',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'  => 'permit_empty|is_natural',
        ];

        if (! $this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $uploadDir = FCPATH . 'uploads/images';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $originalName = $file->getClientName();
        $mimeType     = $file->getMimeType();
        $fileSize     = $file->getSize();
        $newName      = $file->getRandomName();
        $file->move($uploadDir, $newName);

        $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $newName;
        $dims     = @getimagesize($fullPath);
        $width    = is_array($dims) ? (int) $dims[0] : null;
        $height   = is_array($dims) ? (int) $dims[1] : null;

        $post  = $this->request->getPost();
        $title = ! empty($post['title']) ? trim((string) $post['title']) : pathinfo($originalName, PATHINFO_FILENAME);

        $model = new BlogImageModel();
        $id    = $model->insert([
            'title'             => $title,
            'slug'              => $this->generateUniqueSlug('blog_images', ! empty($post['slug']) ? (string) $post['slug'] : $title),
            'description'       => $post['description'] ?? null,
            'alt_text'          => $post['alt_text'] ?? null,
            'filename'          => $newName,
            'original_filename' => $originalName,
            'path'              => 'uploads/images/' . $newName,
            'mime_type'         => $mimeType,
            'file_size'         => $fileSize,
            'width'             => $width,
            'height'            => $height,
            'language'          => $post['language'] ?? 'pt',
            'is_active'         => array_key_exists('is_active', $post) ? (! empty($post['is_active']) ? 1 : 0) : 1,
            'sort_order'        => (int) ($post['sort_order'] ?? 1),
        ]);

        return $this->respondCreated(['data' => $model->find($id)]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new BlogImageModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Image not found.');
        }

        $data  = $this->getPayload();
        $rules = [
            'title'       => 'permit_empty|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'alt_text'    => 'permit_empty|max_length[255]',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'  => 'permit_empty|is_natural',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $update = [];
        foreach (['title', 'description', 'alt_text', 'language'] as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        if (! empty($data['slug'])) {
            $update['slug'] = $this->generateUniqueSlug('blog_images', (string) $data['slug'], $id);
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
        $model = new BlogImageModel();
        $image = $model->find($id);
        if (! $image) {
            return $this->failNotFound('Image not found.');
        }

        $fullPath = FCPATH . ltrim((string) $image['path'], '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Image deleted successfully.']);
    }
}
