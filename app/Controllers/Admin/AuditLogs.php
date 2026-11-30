<?php

namespace App\Controllers\Admin;

use App\Libraries\Paginator;

/** Penelusuran audit log (baca saja). */
class AuditLogs extends AdminBase
{
    public function index()
    {
        $db   = db_connect();
        $q    = $this->clean($this->request->getGet('q'));
        $role = (string) $this->request->getGet('peran');
        $act  = (string) $this->request->getGet('aksi');
        $from = $this->clean($this->request->getGet('dari'));
        $to   = $this->clean($this->request->getGet('sampai'));

        $b = $db->table('audit_logs l');

        if ($q !== '') {
            $b->groupStart()
                ->like('l.description', $q)->orLike('l.user_name', $q)->orLike('l.action', $q)->orLike('l.ip_address', $q)
                ->groupEnd();
        }
        if (in_array($role, ['superadmin', 'admin', 'company', 'job_seeker'], true)) {
            $b->where('l.user_role', $role);
        }
        if ($act !== '' && preg_match('/^[a-z_]{2,30}$/', $act)) {
            $b->like('l.action', $act . '.', 'after');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $b->where('l.created_at >=', $from . ' 00:00:00');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $b->where('l.created_at <=', $to . ' 23:59:59');
        }

        $groups = array_map(
            static fn ($r) => $r['grp'],
            $db->query("SELECT DISTINCT SUBSTRING_INDEX(action, '.', 1) AS grp FROM audit_logs ORDER BY grp")->getResultArray()
        );

        return view('admin/audit_logs', [
            'title'  => 'Audit Log — ' . jp('siteName'),
            'page'   => Paginator::make($b, 'l.id DESC', 20),
            'q'      => $q,
            'role'   => $role,
            'act'    => $act,
            'from'   => $from,
            'to'     => $to,
            'groups' => $groups,
        ]);
    }
}
