<?php

namespace App\Controllers\Company;

class Dashboard extends CompanyBase
{
    public function index()
    {
        $db  = db_connect();
        $cid = (int) $this->company->id;

        $jobs = function (?string $status = null) use ($db, $cid): int {
            $b = $db->table('jobs')->where('company_id', $cid)->where('posted_by_admin', null)->where('deleted_at', null);
            if ($status) {
                $b->where('status', $status);
            }
            return (int) $b->countAllResults();
        };

        $apps = function (?string $status = null) use ($db, $cid): int {
            $b = $db->table('applications a')->join('jobs j', 'j.id = a.job_id')
                ->where('j.company_id', $cid)->where('j.posted_by_admin', null)->where('j.deleted_at', null)->where('a.deleted_at', null);
            if ($status) {
                $b->where('a.status', $status);
            }
            return (int) $b->countAllResults();
        };

        $recent = $db->table('applications a')
            ->select('a.id, a.status, a.created_at, u.id AS applicant_id, u.avatar AS applicant_avatar, u.name AS applicant_name, j.title AS job_title')
            ->join('jobs j', 'j.id = a.job_id')
            ->join('users u', 'u.id = a.user_id')
            ->where('j.company_id', $cid)->where('j.posted_by_admin', null)->where('j.deleted_at', null)->where('a.deleted_at', null)
            ->orderBy('a.created_at', 'DESC')->limit(6)->get()->getResult();

        return view('company/dashboard', [
            'title'   => 'Dashboard Perusahaan — ' . jp('siteName'),
            'company' => $this->company,
            'stats'   => [
                'jobs'     => $jobs(),
                'open'     => $jobs('open'),
                'apps'     => $apps(),
                'pending'  => $apps('pending'),
                'accepted' => $apps('accepted'),
            ],
            'recent'  => $recent,
        ]);
    }
}
