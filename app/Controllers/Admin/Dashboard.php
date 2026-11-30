<?php

namespace App\Controllers\Admin;

use App\Libraries\DbBackup;
use App\Libraries\TrashService;

class Dashboard extends AdminBase
{
    public function index()
    {
        $db = db_connect();
        $c  = static fn (string $table, array $where = []) => (int) $db->table($table)->where('deleted_at', null)->where($where)->countAllResults();

        $stats = [
            'seekers'    => $c('users', ['role' => 'job_seeker']),
            'companies'  => $c('users', ['role' => 'company']),
            'admins'     => (int) $db->table('users')->where('deleted_at', null)->whereIn('role', ['admin', 'superadmin'])->countAllResults(),
            'jobs'       => $c('jobs'),
            'open_jobs'  => $c('jobs', ['status' => 'open']),
            'apps'       => $c('applications'),
            'pending'    => $c('applications', ['status' => 'pending']),
            'unverified' => $c('companies', ['is_verified' => 0]),
            'trash'      => array_sum(array_map([TrashService::class, 'count'], array_keys(TrashService::ENTITIES))),
        ];

        // Grafik sederhana: lamaran 7 hari terakhir.
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $days[date('Y-m-d', strtotime("-{$i} days"))] = 0;
        }
        $rows = $db->table('applications')->select('DATE(created_at) AS d, COUNT(*) AS n', false)
            ->where('deleted_at', null)->where('created_at >=', date('Y-m-d', strtotime('-6 days')) . ' 00:00:00')
            ->groupBy('DATE(created_at)', false)->get()->getResult();
        foreach ($rows as $r) {
            if (isset($days[$r->d])) {
                $days[$r->d] = (int) $r->n;
            }
        }

        $recentLogs = $db->table('audit_logs')->orderBy('id', 'DESC')->limit(8)->get()->getResult();

        $extra = [];
        if ($this->isSuper()) {
            $extra['pending_migrations'] = count(Migrate::pending());
            $backups                     = DbBackup::all();
            $extra['last_backup']        = $backups[0]['time'] ?? null;
        }

        return view('admin/dashboard', [
            'title'  => 'Dashboard Admin — ' . jp('siteName'),
            'stats'  => $stats,
            'days'   => $days,
            'logs'   => $recentLogs,
            'extra'  => $extra,
            'isSuper' => $this->isSuper(),
        ]);
    }
}
