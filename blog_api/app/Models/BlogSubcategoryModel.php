<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogSubcategoryModel extends Model
{
    protected $table            = 'blog_subcategories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'blog_category_id',
        'name',
        'slug',
        'description',
        'language',
        'is_active',
        'sort_order',
    ];
}
