<?php

namespace App\Controllers;

use App\Libraries\Auth;

/** /dashboard: mengarahkan pengguna ke dasbor sesuai perannya. */
class Dashboard extends BaseController
{
    protected array $allowedRoles = ['superadmin', 'admin', 'company', 'job_seeker'];

    public function index()
    {
        return redirect()->to(Auth::homeFor($this->user->role));
    }
}
