<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Models\BlogVideoModel;
use CodeIgniter\HTTP\ResponseInterface;

class VideoController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(20, 100);

        $builder = db_connect()->table('blog_videos');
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
        $video = (new BlogVideoModel())->find($id);
        if (! $video) {
            return $this->failNotFound('Video not found.');
        }

        return $this->respond(['data' => $video]);
    }

    public function create(): ResponseInterface
    {
        $file = $this->request->getFile('file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->failValidationErrors(['file' => 'A valid video file is required.']);
        }

        $rules = [
            'file'        => 'uploaded[file]|mime_in[file,video/mp4,video/webm,video/ogg,video/quicktime]|max_size[file,102400]',
            'thumbnail'   => 'permit_empty|is_image[thumbnail]|max_size[thumbnail,5120]',
            'title'       => 'permit_empty|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'width'       => 'permit_empty|is_natural',
            'height'      => 'permit_empty|is_natural',
            'duration'    => 'permit_empty|is_natural',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'  => 'permit_empty|is_natural',
        ];

        if (! $this->validate($rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $uploadDir = FCPATH . 'uploads/videos';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $originalName = $file->getClientName();
        $mimeType     = $file->getMimeType();
        $fileSize     = $file->getSize();
        $newName      = $file->getRandomName();
        $file->move($uploadDir, $newName);

        $thumbnailPath = null;
        $thumb         = $this->request->getFile('thumbnail');
        if ($thumb && $thumb->isValid() && ! $thumb->hasMoved()) {
            $thumbDir = FCPATH . 'uploads/videos/thumbnails';
            if (! is_dir($thumbDir)) {
                mkdir($thumbDir, 0775, true);
            }
            $thumbName = $thumb->getRandomName();
            $thumb->move($thumbDir, $thumbName);
            $thumbnailPath = 'uploads/videos/thumbnails/' . $thumbName;
        }

        $post  = $this->request->getPost();
        $title = ! empty($post['title']) ? trim((string) $post['title']) : pathinfo($originalName, PATHINFO_FILENAME);

        $model = new BlogVideoModel();
        $id    = $model->insert([
            'title'             => $title,
            'slug'              => $this->generateUniqueSlug('blog_videos', ! empty($post['slug']) ? (string) $post['slug'] : $title),
            'description'       => $post['description'] ?? null,
            'filename'          => $newName,
            'original_filename' => $originalName,
            'path'              => 'uploads/videos/' . $newName,
            'mime_type'         => $mimeType,
            'file_size'         => $fileSize,
            'width'             => isset($post['width']) && $post['width'] !== '' ? (int) $post['width'] : null,
            'height'            => isset($post['height']) && $post['height'] !== '' ? (int) $post['height'] : null,
            'duration'          => isset($post['duration']) && $post['duration'] !== '' ? (int) $post['duration'] : null,
            'thumbnail_path'    => $thumbnailPath,
            'language'          => $post['language'] ?? 'pt',
            'is_active'         => array_key_exists('is_active', $post) ? (! empty($post['is_active']) ? 1 : 0) : 1,
            'sort_order'        => (int) ($post['sort_order'] ?? 1),
        ]);

        return $this->respondCreated(['data' => $model->find($id)]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new BlogVideoModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Video not found.');
        }

        $data  = $this->getPayload();
        $rules = [
            'title'       => 'permit_empty|max_length[255]',
            'slug'        => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|string',
            'width'       => 'permit_empty|is_natural',
            'height'      => 'permit_empty|is_natural',
            'duration'    => 'permit_empty|is_natural',
            'language'    => 'permit_empty|in_list[pt,en,es]',
            'is_active'   => 'permit_empty|in_list[0,1,true,false]',
            'sort_order'  => 'permit_empty|is_natural',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $update = [];
        foreach (['title', 'description', 'language'] as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        foreach (['width', 'height', 'duration', 'sort_order'] as $intField) {
            if (array_key_exists($intField, $data)) {
                $update[$intField] = $data[$intField] === null || $data[$intField] === '' ? null : (int) $data[$intField];
            }
        }
        if (! empty($data['slug'])) {
            $update['slug'] = $this->generateUniqueSlug('blog_videos', (string) $data['slug'], $id);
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
        $model = new BlogVideoModel();
        $video = $model->find($id);
        if (! $video) {
            return $this->failNotFound('Video not found.');
        }

        foreach (['path', 'thumbnail_path'] as $col) {
            if (! empty($video[$col])) {
                $fullPath = FCPATH . ltrim((string) $video[$col], '/');
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Video deleted successfully.']);
    }
}
