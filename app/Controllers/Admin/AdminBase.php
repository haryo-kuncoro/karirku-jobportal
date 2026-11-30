<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/** Dasar controller panel admin: superadmin & admin. */
abstract class AdminBase extends BaseController
{
    protected array $allowedRoles = ['superadmin', 'admin'];

    protected function isSuper(): bool
    {
        return $this->user->role === 'superadmin';
    }
}
