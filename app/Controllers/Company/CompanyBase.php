<?php

namespace App\Controllers\Company;

use App\Controllers\BaseController;
use App\Libraries\Auth;
use App\Models\CompanyModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use Psr\Log\LoggerInterface;

/** Dasar controller perusahaan: memuat data perusahaan milik pengguna yang masuk. */
abstract class CompanyBase extends BaseController
{
    protected array $allowedRoles = ['company'];

    protected ?object $company = null;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->company = (new CompanyModel())->forUser((int) $this->user->id);
        if (! $this->company) {
            Auth::logout();
            session()->setFlashdata('error', 'Data perusahaan tidak ditemukan. Hubungi administrator.');
            throw new RedirectException('masuk');
        }
    }

    /** Lowongan milik perusahaan ini (belum di tong sampah). */
    protected function ownJob(int $id, bool $trashed = false): ?object
    {
        $b = db_connect()->table('jobs')->where('id', $id)->where('company_id', $this->company->id)->where('posted_by_admin', null);
        $trashed ? $b->where('deleted_at IS NOT NULL', null, false) : $b->where('deleted_at', null);

        return $b->get()->getRow();
    }
}
