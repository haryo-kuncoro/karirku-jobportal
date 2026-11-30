<?php

namespace App\Controllers\Seeker;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    protected array $allowedRoles = ['job_seeker'];

    public function index()
    {
        $db  = db_connect();
        $uid = (int) $this->user->id;

        $count = static function (?string $status) use ($db, $uid): int {
            $b = $db->table('applications')->where('user_id', $uid)->where('deleted_at', null);
            if ($status) {
                $b->where('status', $status);
            }
            return (int) $b->countAllResults();
        };

        $recent = $db->table('applications a')
            ->select('a.id, a.status, a.created_at, j.title, j.deleted_at AS job_deleted, c.name AS company_name')
            ->join('jobs j', 'j.id = a.job_id')
            ->join('companies c', 'c.id = j.company_id')
            ->where('a.user_id', $uid)->where('a.deleted_at', null)
            ->orderBy('a.created_at', 'DESC')->limit(5)->get()->getResult();

        $profile = $db->table('seeker_profiles')->where('user_id', $uid)->get()->getRow();
        $complete = $profile && $profile->phone && $profile->headline && $profile->location && $profile->summary;

        return view('seeker/dashboard', [
            'title'    => 'Dashboard — ' . jp('siteName'),
            'stats'    => [
                'total'    => $count(null),
                'pending'  => $count('pending'),
                'reviewed' => $count('reviewed'),
                'accepted' => $count('accepted'),
                'rejected' => $count('rejected'),
            ],
            'recent'   => $recent,
            'complete' => (bool) $complete,
        ]);
    }
}
