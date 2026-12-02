<?php

namespace App\Models;

use CodeIgniter\Model;

class SiteVisitModel extends Model
{
    protected $table            = 'site_visits';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'blog_post_id',
        'path',
        'ip_hash',
        'country',
        'country_code',
        'city',
        'browser',
        'os',
        'device_type',
        'referrer_source',
        'referrer_url',
        'utm_source',
        'created_at',
    ];
}
