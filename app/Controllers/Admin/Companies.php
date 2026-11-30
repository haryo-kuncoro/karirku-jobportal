<?php

namespace App\Controllers\Admin;

use App\Libraries\Paginator;
use App\Models\CompanyModel;

class Companies extends AdminBase
{
    public function index()
    {
        $q      = $this->clean($this->request->getGet('q'));
        $filter = (string) $this->request->getGet('verifikasi');

        $b = db_connect()->table('companies c')
            ->select('c.id, c.name, c.industry, c.location, c.website, c.is_verified, c.created_at,'
                . ' u.name AS owner_name, u.email AS owner_email, u.is_active,'
                . ' (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id AND j.deleted_at IS NULL) AS total_jobs', false)
            ->join('users u', 'u.id = c.user_id')
            ->where('c.deleted_at', null)
            ->where('u.deleted_at', null);

        if ($q !== '') {
            $b->groupStart()->like('c.name', $q)->orLike('u.email', $q)->orLike('c.location', $q)->groupEnd();
        }
        if ($filter === '1' || $filter === '0') {
            $b->where('c.is_verified', (int) $filter);
        }

        return view('admin/companies', [
            'title'  => 'Perusahaan — ' . jp('siteName'),
            'page'   => Paginator::make($b, 'c.is_verified ASC, c.created_at DESC'),
            'q'      => $q,
            'filter' => $filter,
        ]);
    }

    public function verify($id = 0)
    {
        $company = (new CompanyModel())->find($this->id($id));
        if (! $company) {
            return $this->notFound();
        }

        $to = (int) $company->is_verified === 1 ? 0 : 1;
        (new CompanyModel())->update($company->id, ['is_verified' => $to]);
        audit(
            'company.verify',
            'companies',
            (int) $company->id,
            ($to ? 'Memverifikasi' : 'Mencabut verifikasi') . " perusahaan \"{$company->name}\".",
            ['is_verified' => $company->is_verified],
            ['is_verified' => $to]
        );

        return $this->ok('admin/perusahaan', $to ? 'Perusahaan terverifikasi; lowongannya kini tampil publik.' : 'Verifikasi perusahaan dicabut.');
    }
}
