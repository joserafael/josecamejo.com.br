<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogCommentModel extends Model
{
    protected $table            = 'blog_comments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'blog_post_id',
        'parent_id',
        'author_name',
        'author_email',
        'author_website',
        'content',
        'status',
        'ip_address',
        'user_agent',
        'approved_at',
        'approved_by',
    ];

    /**
     * Build a nested comment tree for public responses (hiding sensitive fields).
     */
    public function getApprovedTreeForPost(int $postId): array
    {
        $rows = $this->select('id, blog_post_id, parent_id, author_name, author_website, content, approved_at, created_at')
            ->where('blog_post_id', $postId)
            ->where('status', 'approved')
            ->orderBy('created_at', 'ASC')
            ->findAll();

        $byId = [];
        foreach ($rows as $row) {
            $row['replies']      = [];
            $byId[$row['id']] = $row;
        }

        $tree = [];
        foreach ($byId as $id => &$comment) {
            $parentId = $comment['parent_id'];
            if ($parentId !== null && isset($byId[$parentId])) {
                $byId[$parentId]['replies'][] = &$comment;
            } else {
                $tree[] = &$comment;
            }
        }
        unset($comment);

        return $tree;
    }
}
