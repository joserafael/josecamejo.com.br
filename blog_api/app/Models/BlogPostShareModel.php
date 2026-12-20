<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogPostShareModel extends Model
{
    protected $table            = 'blog_post_shares';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'blog_post_id',
        'ip_hash',
        'created_at',
    ];
}
