<?php

namespace App\Controllers\Admin;

use App\Libraries\Paginator;
use App\Libraries\TrashService;
use App\Models\JobModel;

/** Moderasi lowongan oleh admin. */
class Jobs extends AdminBase
{
    public function index()
    {
        $q      = $this->clean($this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');

        $b = db_connect()->table('jobs j')
            ->select('j.id, j.public_token, j.title, j.location, j.job_type, j.status, j.deadline, j.created_at, c.name AS company_name, c.is_verified,'
                . ' (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.deleted_at IS NULL) AS total_apps', false)
            ->join('companies c', 'c.id = j.company_id')
            ->where('j.deleted_at', null);

        if ($q !== '') {
            $b->groupStart()->like('j.title', $q)->orLike('c.name', $q)->orLike('j.location', $q)->groupEnd();
        }
        if (in_array($status, ['draft', 'open', 'closed'], true)) {
            $b->where('j.status', $status);
        }

        return view('admin/jobs', [
            'title'  => 'Lowongan — ' . jp('siteName'),
            'page'   => Paginator::make($b, 'j.created_at DESC, j.id DESC'),
            'q'      => $q,
            'status' => $status,
        ]);
    }

    public function status($id = 0)
    {
        $job    = (new JobModel())->find($this->id($id));
        $status = (string) $this->request->getPost('status');
        if (! $job || ! in_array($status, ['draft', 'open', 'closed'], true)) {
            return $this->notFound();
        }

        (new JobModel())->update($job->id, ['status' => $status]);
        audit('job.status', 'jobs', (int) $job->id, "Admin mengubah status lowongan \"{$job->title}\".", ['status' => $job->status], ['status' => $status]);

        return $this->ok('admin/lowongan', 'Status lowongan diperbarui.');
    }

    public function delete($id = 0)
    {
        $job = (new JobModel())->find($this->id($id));
        if (! $job) {
            return $this->notFound();
        }

        TrashService::softDelete('jobs', (int) $job->id);
        audit('job.delete', 'jobs', (int) $job->id, "Admin memindahkan lowongan \"{$job->title}\" ke tong sampah.");

        return $this->ok('admin/lowongan', 'Lowongan dipindahkan ke tong sampah.');
    }
}
