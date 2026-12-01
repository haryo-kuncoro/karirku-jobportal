<?php

namespace App\Controllers\Admin;

use App\Libraries\Paginator;

/** Ringkasan seluruh lamaran (baca saja) untuk pemantauan. */
class Applications extends AdminBase
{
    public function index()
    {
        $q      = $this->clean($this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');

        $b = db_connect()->table('applications a')
            ->select('a.id, a.status, a.created_at, a.decided_at, s.id AS applicant_id, s.avatar AS applicant_avatar, s.name AS applicant_name, s.email AS applicant_email,'
                . ' j.title AS job_title, j.posted_by_admin, c.name AS company_name,'
                . ' (SELECT COUNT(*) FROM application_files f WHERE f.application_id = a.id) AS total_files', false)
            ->join('users s', 's.id = a.user_id')
            ->join('jobs j', 'j.id = a.job_id')
            ->join('companies c', 'c.id = j.company_id')
            ->where('a.deleted_at', null);

        if ($q !== '') {
            $b->groupStart()->like('s.name', $q)->orLike('s.email', $q)->orLike('j.title', $q)->orLike('c.name', $q)->groupEnd();
        }
        if (in_array($status, ['pending', 'reviewed', 'accepted', 'rejected'], true)) {
            $b->where('a.status', $status);
        }

        return view('admin/applications', [
            'title'  => 'Lamaran — ' . jp('siteName'),
            'page'   => Paginator::make($b, 'a.created_at DESC, a.id DESC'),
            'q'      => $q,
            'status' => $status,
        ]);
    }
}
