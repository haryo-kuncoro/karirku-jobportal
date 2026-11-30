<?php

namespace App\Models;

class UserModel extends BaseModel
{
    protected $table      = 'users';
    protected $primaryKey = 'id';

    protected $allowedFields = ['name', 'email', 'password', 'role', 'is_active', 'email_verified_at', 'last_login_at', 'password_changed_at', 'avatar'];
}
