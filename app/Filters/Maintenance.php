<?php

namespace App\Filters;

use App\Libraries\Auth;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Mode pemeliharaan: hanya admin/superadmin yang dapat mengakses; pengunjung lain melihat halaman 503. */
class Maintenance implements FilterInterface
{
    /** Path yang tetap terbuka agar admin bisa masuk dan logo tampil. */
    private const OPEN = ['masuk', 'keluar', 'captcha', 'brand'];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! config('Jobportal')->maintenanceMode) {
            return null;
        }

        helper(['url', 'app']);
        $path  = trim(uri_string(), '/');
        $first = explode('/', $path)[0] ?? '';
        if (in_array($first, self::OPEN, true)) {
            return null;
        }

        $user = Auth::user();
        if ($user && in_array($user->role, ['admin', 'superadmin'], true)) {
            return null;
        }

        return service('response')
            ->setStatusCode(503)
            ->setHeader('Retry-After', '3600')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(view('errors/maintenance'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
