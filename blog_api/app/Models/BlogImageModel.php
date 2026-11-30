<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogImageModel extends Model
{
    protected $table            = 'blog_images';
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
        'alt_text',
        'filename',
        'original_filename',
        'path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'language',
        'is_active',
        'sort_order',
    ];
}
