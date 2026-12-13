<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'user';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['username', 'display_name', 'avatar', 'password_hash', 'last_login_at'];

    public function findByUsername(string $username): ?array
    {
        return $this->where('username', strtolower(trim($username)))->first();
    }
}
