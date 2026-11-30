<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'name',
        'email',
        'email_verified_at',
        'password',
        'is_admin',
        'remember_token',
    ];

    public function sanitize(array $user): array
    {
        unset($user['password'], $user['remember_token']);
        $user['id']       = (int) $user['id'];
        $user['is_admin'] = (bool) $user['is_admin'];

        return $user;
    }
}
