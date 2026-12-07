<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'role_id', 'name', 'email', 'password', 'phone', 'status',
        'reset_token', 'reset_expires',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
    protected $hidden        = ['password', 'reset_token'];
}
