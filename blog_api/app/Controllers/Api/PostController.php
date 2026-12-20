<?php

namespace App\Controllers\Api;

use App\Libraries\GeoIpResolver;
use App\Libraries\MathChallenge;
use App\Models\BlogCommentModel;
use App\Models\BlogPostModel;
use App\Models\BlogPostShareModel;
use CodeIgniter\HTTP\ResponseInterface;

class PostController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(12, 50);

        $model   = new BlogPostModel();
        $db      = db_connect();
        $builder = $db->table('blog_posts')
            ->select('blog_posts.*')
            ->where('blog_posts.status', 'published')
            ->groupStart()
                ->where('blog_posts.published_at <=', date('Y-m-d H:i:s'))
                ->orWhere('blog_posts.published_at', null)
            ->groupEnd();

        if ($language = $this->request->getGet('language')) {
            $builder->where('blog_posts.language', $language);
        }

        if ($featured = $this->request->getGet('featured')) {
            if (in_array(strtolower((string) $featured), ['1', 'true'], true)) {
                $builder->where('blog_posts.is_featured', 1);
            }
        }

        if ($category = $this->request->getGet('category')) {
            if (ctype_digit((string) $category)) {
                $builder->where('blog_posts.blog_category_id', (int) $category);
            } else {
                $builder->join('blog_categories', 'blog_categories.id = blog_posts.blog_category_id')
                    ->where('blog_categories.slug', $category);
            }
        }

        if ($subcategory = $this->request->getGet('subcategory')) {
            if (ctype_digit((string) $subcategory)) {
                $builder->where('blog_posts.blog_subcategory_id', (int) $subcategory);
            } else {
                $builder->join('blog_subcategories', 'blog_subcategories.id = blog_posts.blog_subcategory_id')
                    ->where('blog_subcategories.slug', $subcategory);
            }
        }

        if ($tag = $this->request->getGet('tag')) {
            $builder->join('blog_post_tag', 'blog_post_tag.blog_post_id = blog_posts.id');
            if (ctype_digit((string) $tag)) {
                $builder->where('blog_post_tag.blog_tag_id', (int) $tag);
            } else {
                $builder->join('blog_tags', 'blog_tags.id = blog_post_tag.blog_tag_id')
                    ->where('blog_tags.slug', $tag);
            }
            $builder->distinct();
        }

        if ($search = $this->request->getGet('search')) {
            $builder->groupStart()
                ->like('blog_posts.title', $search)
                ->orLike('blog_posts.excerpt', $search)
                ->orLike('blog_posts.content', $search)
            ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $posts = $builder
            ->orderBy('blog_posts.is_featured', 'DESC')
            ->orderBy('blog_posts.published_at', 'DESC')
            ->orderBy('blog_posts.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $posts = $model->hydrateRelations($posts, false);

        return $this->paginated($posts, $total, $page, $perPage);
    }

    public function show(string $slug): ResponseInterface
    {
        $model = new BlogPostModel();
        $post  = $model->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (! $post) {
            return $this->failNotFound('Post not found.');
        }

        // Increment view counter atomically
        db_connect()->table('blog_posts')
            ->where('id', $post['id'])
            ->set('views_count', 'views_count + 1', false)
            ->update();
        $post['views_count'] = (int) $post['views_count'] + 1;

        [$hydrated]           = $model->hydrateRelations([$post], true);
        $hydrated['comments'] = (new BlogCommentModel())->getApprovedTreeForPost((int) $post['id']);

        return $this->respond(['data' => $hydrated]);
    }

    public function share(string $slug): ResponseInterface
    {
        $model = new BlogPostModel();
        $post  = $model->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (! $post) {
            return $this->failNotFound('Post not found.');
        }

        $db = db_connect();
        $db->table('blog_posts')
            ->where('id', $post['id'])
            ->set('shares_count', 'shares_count + 1', false)
            ->update();

        $clientIp = GeoIpResolver::extractClientIp($this->request);
        (new BlogPostShareModel())->insert([
            'blog_post_id' => (int) $post['id'],
            'ip_hash'      => GeoIpResolver::hashIp($clientIp),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $freshRow    = $db->table('blog_posts')->select('shares_count')->where('id', $post['id'])->get()->getRowArray();
        $sharesCount = (int) ($freshRow['shares_count'] ?? ((int) ($post['shares_count'] ?? 0) + 1));

        return $this->respondCreated([
            'data' => [
                'post_id'      => (int) $post['id'],
                'slug'         => (string) $post['slug'],
                'shares_count' => $sharesCount,
            ],
        ]);
    }

    public function comments(string $slug): ResponseInterface
    {
        $post = (new BlogPostModel())
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (! $post) {
            return $this->failNotFound('Post not found.');
        }

        $comments = (new BlogCommentModel())->getApprovedTreeForPost((int) $post['id']);

        return $this->respond(['data' => $comments]);
    }

    public function storeComment(string $slug): ResponseInterface
    {
        $post = (new BlogPostModel())
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (! $post) {
            return $this->failNotFound('Post not found.');
        }

        if (empty($post['allow_comments'])) {
            return $this->failForbidden('Comments are disabled for this post.');
        }

        $data  = $this->getPayload();
        $rules = [
            'author_name'    => 'required|min_length[2]|max_length[255]',
            'author_email'   => 'required|valid_email|max_length[255]',
            'author_website' => 'permit_empty|valid_url_strict|max_length[255]',
            'content'        => 'required|min_length[2]|max_length[5000]',
            'parent_id'      => 'permit_empty|is_natural_no_zero',
            'captcha_token'  => 'required|string',
            'captcha_answer' => 'required|integer',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        if (! MathChallenge::verify($data['captcha_token'] ?? null, $data['captcha_answer'] ?? null)) {
            return $this->failValidationErrors([
                'captcha_answer' => 'Incorrect or expired math verification answer.',
            ]);
        }

        $commentModel = new BlogCommentModel();
        $parentId     = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($parentId !== null) {
            $parent = $commentModel->where('id', $parentId)
                ->where('blog_post_id', $post['id'])
                ->where('status', 'approved')
                ->first();
            if (! $parent) {
                return $this->failValidationErrors(['parent_id' => 'Parent comment not found for this post.']);
            }
        }

        $authorEmail   = strtolower(trim($data['author_email']));
        $approvedCount = $commentModel
            ->where('LOWER(author_email)', $authorEmail)
            ->where('status', 'approved')
            ->countAllResults();

        $autoApproved = $approvedCount >= 2;
        $status       = $autoApproved ? 'approved' : 'pending';
        $approvedAt   = $autoApproved ? date('Y-m-d H:i:s') : null;

        $id = $commentModel->insert([
            'blog_post_id'   => (int) $post['id'],
            'parent_id'      => $parentId,
            'author_name'    => trim($data['author_name']),
            'author_email'   => $authorEmail,
            'author_website' => ! empty($data['author_website']) ? trim($data['author_website']) : null,
            'content'        => trim($data['content']),
            'status'         => $status,
            'approved_at'    => $approvedAt,
            'ip_address'     => $this->request->getIPAddress(),
            'user_agent'     => substr((string) $this->request->getUserAgent(), 0, 255),
        ]);

        $created = $commentModel->select('id, blog_post_id, parent_id, author_name, author_website, content, status, approved_at, created_at')
            ->find($id);

        return $this->respondCreated([
            'message'       => $autoApproved
                ? 'Comment published automatically.'
                : 'Comment submitted and awaiting moderation.',
            'auto_approved' => $autoApproved,
            'data'          => $created,
        ]);
    }
}
