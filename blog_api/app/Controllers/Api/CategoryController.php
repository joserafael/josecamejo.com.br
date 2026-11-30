<?php

namespace App\Controllers\Api;

use App\Models\BlogCategoryModel;
use App\Models\BlogSubcategoryModel;
use CodeIgniter\HTTP\ResponseInterface;

class CategoryController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $categoryModel = new BlogCategoryModel();
        $categoryModel->where('is_active', 1);

        if ($language = $this->request->getGet('language')) {
            $categoryModel->where('language', $language);
        }

        $categories = $categoryModel
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();

        if ($categories !== []) {
            $ids = array_column($categories, 'id');
            $subModel = new BlogSubcategoryModel();
            $subs = $subModel->whereIn('blog_category_id', $ids)
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->findAll();

            $subsByCat = [];
            foreach ($subs as $sub) {
                $subsByCat[$sub['blog_category_id']][] = $sub;
            }

            foreach ($categories as &$cat) {
                $cat['subcategories'] = $subsByCat[$cat['id']] ?? [];
            }
            unset($cat);
        }

        return $this->respond(['data' => $categories]);
    }

    public function show(string $slug): ResponseInterface
    {
        $category = (new BlogCategoryModel())
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->first();

        if (! $category) {
            return $this->failNotFound('Category not found.');
        }

        $category['subcategories'] = (new BlogSubcategoryModel())
            ->where('blog_category_id', $category['id'])
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();

        return $this->respond(['data' => $category]);
    }
}
