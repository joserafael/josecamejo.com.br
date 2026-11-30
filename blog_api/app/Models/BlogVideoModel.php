<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogVideoModel extends Model
{
    protected $table            = 'blog_videos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'title',
        'slug',
        'description',
        'filename',
        'original_filename',
        'path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'duration',
        'thumbnail_path',
        'language',
        'is_active',
        'sort_order',
    ];
}
