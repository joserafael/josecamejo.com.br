<?php

namespace App\Controllers\Api;

use App\Models\BlogTagModel;
use CodeIgniter\HTTP\ResponseInterface;

class TagController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $model = new BlogTagModel();
        $model->where('is_active', 1);

        if ($language = $this->request->getGet('language')) {
            $model->where('language', $language);
        }

        $tags = $model->orderBy('name', 'ASC')->findAll();

        return $this->respond(['data' => $tags]);
    }
}
