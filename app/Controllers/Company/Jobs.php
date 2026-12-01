<?php

namespace App\Controllers\Company;

use App\Libraries\Audit;
use App\Libraries\Paginator;
use App\Libraries\TrashService;
use App\Models\CategoryModel;
use App\Controllers\Concerns\ManagesJobForm;
use App\Models\JobDocumentModel;
use App\Models\JobModel;

class Jobs extends CompanyBase
{
    use ManagesJobForm;

    // ------------------------------------------------------------ daftar
    public function index()
    {
        $q      = $this->clean($this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');

        $b = db_connect()->table('jobs j')
            ->select('j.id, j.title, j.location, j.job_type, j.status, j.deadline, j.created_at,'
                . ' (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.deleted_at IS NULL) AS total_apps,'
                . ' (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.deleted_at IS NULL AND a.status = \'pending\') AS pending_apps', false)
            ->where('j.company_id', $this->company->id)
            ->where('j.posted_by_admin', null)
            ->where('j.deleted_at', null);

        if ($q !== '') {
            $b->groupStart()->like('j.title', $q)->orLike('j.location', $q)->groupEnd();
        }
        if (in_array($status, ['draft', 'open', 'closed'], true)) {
            $b->where('j.status', $status);
        }

        return view('company/jobs', [
            'title'   => 'Lowongan Saya — ' . jp('siteName'),
            'page'    => Paginator::make($b, 'j.created_at DESC, j.id DESC'),
            'q'       => $q,
            'status'  => $status,
            'company' => $this->company,
        ]);
    }

    // ------------------------------------------------------------ form
    public function create()
    {
        return view('company/job_form', [
            'title'      => 'Pasang Lowongan — ' . jp('siteName'),
            'job'        => null,
            'docs'       => [
                (object) ['id' => 0, 'label' => 'CV / Daftar Riwayat Hidup', 'is_required' => 1],
            ],
            'categories' => (new CategoryModel())->options(),
        ]);
    }

    public function edit($id = 0)
    {
        $job = $this->ownJob($this->id($id));
        if (! $job) {
            return $this->notFound();
        }

        return view('company/job_form', [
            'title'      => 'Ubah Lowongan — ' . jp('siteName'),
            'job'        => $job,
            'docs'       => (new JobDocumentModel())->allFor((int) $job->id),
            'categories' => (new CategoryModel())->options(),
        ]);
    }

    // ------------------------------------------------------------ simpan
    public function store()
    {
        $data = $this->collect();
        if ($data === null) {
            return $this->backWithErrors();
        }

        $db = db_connect();
        $db->transStart();
        $jobId = (new JobModel())->insert($data + ['company_id' => (int) $this->company->id], true);
        $this->syncDocs((int) $jobId, (array) $this->request->getPost('docs'));
        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->backWithErrors([], 'Lowongan gagal disimpan.');
        }

        audit('job.create', 'jobs', (int) $jobId, "Membuat lowongan \"{$data['title']}\" (status: {$data['status']}).", null, $data);

        return $this->ok('perusahaan/lowongan', 'Lowongan berhasil dibuat.');
    }

    public function update($id = 0)
    {
        $job = $this->ownJob($this->id($id));
        if (! $job) {
            return $this->notFound();
        }

        $data = $this->collect();
        if ($data === null) {
            return $this->backWithErrors();
        }

        [$old, $new] = Audit::diff($job, $data, array_keys($data));

        $db = db_connect();
        $db->transStart();
        (new JobModel())->update($job->id, $data);
        $this->syncDocs((int) $job->id, (array) $this->request->getPost('docs'));
        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->backWithErrors([], 'Lowongan gagal diperbarui.');
        }

        audit('job.update', 'jobs', (int) $job->id, "Memperbarui lowongan \"{$data['title']}\".", $old, $new);

        return $this->ok('perusahaan/lowongan', 'Lowongan berhasil diperbarui.');
    }

    // ------------------------------------------------------------ status / hapus
    public function status($id = 0)
    {
        $job    = $this->ownJob($this->id($id));
        $status = (string) $this->request->getPost('status');
        if (! $job || ! in_array($status, ['draft', 'open', 'closed'], true)) {
            return $this->notFound();
        }

        (new JobModel())->update($job->id, ['status' => $status]);
        audit('job.status', 'jobs', (int) $job->id, "Mengubah status lowongan \"{$job->title}\".", ['status' => $job->status], ['status' => $status]);

        return $this->ok('perusahaan/lowongan', 'Status lowongan diperbarui.');
    }

    public function delete($id = 0)
    {
        $job = $this->ownJob($this->id($id));
        if (! $job) {
            return $this->notFound();
        }

        TrashService::softDelete('jobs', (int) $job->id);
        audit('job.delete', 'jobs', (int) $job->id, "Memindahkan lowongan \"{$job->title}\" ke tong sampah.");

        return $this->ok('perusahaan/lowongan', 'Lowongan dipindahkan ke tong sampah. Anda dapat memulihkannya kapan saja.');
    }

    // ------------------------------------------------------------ tong sampah milik perusahaan
    public function trash()
    {
        $q = $this->clean($this->request->getGet('q'));
        $b = db_connect()->table('jobs j')
            ->select('j.id, j.title, j.location, j.deleted_at')
            ->where('j.company_id', $this->company->id)
            ->where('j.posted_by_admin', null)
            ->where('j.deleted_at IS NOT NULL', null, false);
        if ($q !== '') {
            $b->like('j.title', $q);
        }

        return view('company/trash', [
            'title' => 'Tong Sampah — ' . jp('siteName'),
            'page'  => Paginator::make($b, 'j.deleted_at DESC'),
            'q'     => $q,
        ]);
    }

    public function restore($id = 0)
    {
        $job = $this->ownJob($this->id($id), true);
        if (! $job) {
            return $this->notFound();
        }

        TrashService::restore('jobs', (int) $job->id);
        audit('job.restore', 'jobs', (int) $job->id, "Memulihkan lowongan \"{$job->title}\" dari tong sampah.");

        return $this->ok('perusahaan/lowongan', 'Lowongan berhasil dipulihkan.');
    }
}
