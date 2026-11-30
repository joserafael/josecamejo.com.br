<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Libraries\TokenAuth;
use App\Models\BlogCommentModel;
use CodeIgniter\HTTP\ResponseInterface;

class CommentController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(20, 100);

        $builder = db_connect()->table('blog_comments')
            ->select('blog_comments.*, blog_posts.title AS post_title, blog_posts.slug AS post_slug')
            ->join('blog_posts', 'blog_posts.id = blog_comments.blog_post_id');

        if ($status = $this->request->getGet('status')) {
            $builder->where('blog_comments.status', $status);
        }
        if ($postId = $this->request->getGet('blog_post_id')) {
            $builder->where('blog_comments.blog_post_id', (int) $postId);
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('blog_comments.created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        return $this->paginated($items, $total, $page, $perPage);
    }

    public function approve(int $id): ResponseInterface
    {
        $model = new BlogCommentModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Comment not found.');
        }

        $user = TokenAuth::user();
        $model->update($id, [
            'status'      => 'approved',
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => $user ? (int) $user['id'] : null,
        ]);

        return $this->respond(['data' => $model->find($id)]);
    }

    public function reject(int $id): ResponseInterface
    {
        $model = new BlogCommentModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Comment not found.');
        }

        $model->update($id, [
            'status'      => 'rejected',
            'approved_at' => null,
            'approved_by' => null,
        ]);

        return $this->respond(['data' => $model->find($id)]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new BlogCommentModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Comment not found.');
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Comment deleted successfully.']);
    }
}
