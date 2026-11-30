<?php

namespace App\Controllers\Admin;

/** Dasar controller khusus superadmin (backup, migrasi). */
abstract class SuperBase extends AdminBase
{
    protected array $allowedRoles = ['superadmin'];
}
