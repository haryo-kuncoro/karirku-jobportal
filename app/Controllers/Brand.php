<?php

namespace App\Controllers;

use App\Libraries\BrandImage;
use App\Libraries\FileStore;

/** Menyajikan logo/favicon website (publik, tetapi berkas tetap di writable — tidak ada URL langsung). */
class Brand extends \CodeIgniter\Controller
{
    // Sengaja tidak memakai BaseController: gambar publik tidak perlu memulai sesi (menghindari kunci sesi antar permintaan).
    protected $helpers = ['app'];

    public function image($kind = '')
    {
        $kind = (string) $kind;
        if (! isset(BrandImage::KINDS[$kind])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $stored = (string) jp(BrandImage::KINDS[$kind][0]);
        $path   = $stored !== '' ? FileStore::path('branding', $stored) : '';
        if ($path === '' || ! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $etag = '"' . $stored . '"';
        if ($this->request->getHeaderLine('If-None-Match') === $etag) {
            return $this->response->setStatusCode(304)->setHeader('ETag', $etag);
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'image/png')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setHeader('ETag', $etag)
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'")
            ->setBody((string) file_get_contents($path));
    }
}
