<?php

namespace App\Controllers\Admin;

use App\Controllers\Concerns\ManagesJobForm;
use App\Libraries\Audit;
use App\Libraries\Paginator;
use App\Libraries\TrashService;
use App\Models\CategoryModel;
use App\Models\JobDocumentModel;
use App\Models\JobModel;

/** Moderasi lowongan + lowongan yang diunggah & dikelola langsung oleh admin. */
class Jobs extends AdminBase
{
    use ManagesJobForm;

    public function index()
    {
        $q      = $this->clean($this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');
        $source = (string) $this->request->getGet('sumber');

        $b = db_connect()->table('jobs j')
            ->select('j.id, j.public_token, j.title, j.location, j.job_type, j.status, j.deadline, j.created_at, j.posted_by_admin, j.pinned_at, c.name AS company_name, c.is_verified,'
                . ' (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id AND a.deleted_at IS NULL) AS total_apps', false)
            ->join('companies c', 'c.id = j.company_id')
            ->where('j.deleted_at', null);

        if ($q !== '') {
            $b->groupStart()->like('j.title', $q)->orLike('c.name', $q)->orLike('j.location', $q)->groupEnd();
        }
        if (in_array($status, ['draft', 'open', 'closed'], true)) {
            $b->where('j.status', $status);
        }

        if ($source === 'admin') {
            $b->where('j.posted_by_admin IS NOT NULL', null, false);
        } elseif ($source === 'perusahaan') {
            $b->where('j.posted_by_admin', null);
        }

        return view('admin/jobs', [
            'title'  => 'Lowongan — ' . jp('siteName'),
            'page'   => Paginator::make($b, 'j.created_at DESC, j.id DESC'),
            'q'      => $q,
            'status' => $status,
            'source' => $source,
        ]);
    }

    // ------------------------------------------------------------ lowongan unggahan admin
    public function create()
    {
        return view('company/job_form', $this->formData(null, 'Pasang Lowongan (Admin)', [
            (object) ['id' => 0, 'label' => 'CV / Daftar Riwayat Hidup', 'is_required' => 1],
        ]));
    }

    public function edit($id = 0)
    {
        $job = $this->adminJob($this->id($id));
        if (! $job) {
            return $this->notFound();
        }

        return view('company/job_form', $this->formData($job, 'Ubah Lowongan (Admin)', (new JobDocumentModel())->allFor((int) $job->id)));
    }

    public function store()
    {
        $data = $this->collect();
        $cid  = $this->companyChoice();
        if ($cid === null) {
            $this->errors = ($data === null ? $this->errors : []) + ['company_id' => 'Pilih perusahaan yang valid (terverifikasi & aktif).'];
            $data = null;
        }
        if ($data === null) {
            return $this->backWithErrors();
        }

        $db = db_connect();
        $db->transStart();
        $jobId = (new JobModel())->insert($data + ['company_id' => $cid, 'posted_by_admin' => (int) $this->user->id], true);
        $this->syncDocs((int) $jobId, (array) $this->request->getPost('docs'));
        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->backWithErrors([], 'Lowongan gagal disimpan.');
        }

        audit('job.create', 'jobs', (int) $jobId, "Admin membuat lowongan \"{$data['title']}\" (status: {$data['status']}).", null, $data + ['company_id' => $cid]);

        return $this->ok('admin/lowongan', 'Lowongan berhasil dibuat. Pelamar dikelola dari menu Lowongan → ikon pelamar.');
    }

    public function update($id = 0)
    {
        $job = $this->adminJob($this->id($id));
        if (! $job) {
            return $this->notFound();
        }

        $data = $this->collect();
        $cid  = $this->companyChoice();
        if ($cid === null) {
            $this->errors = ($data === null ? $this->errors : []) + ['company_id' => 'Pilih perusahaan yang valid (terverifikasi & aktif).'];
            $data = null;
        }
        if ($data === null) {
            return $this->backWithErrors();
        }
        $data['company_id'] = $cid;

        [$old, $new] = Audit::diff($job, $data, array_keys($data));

        $db = db_connect();
        $db->transStart();
        (new JobModel())->update($job->id, $data);
        $this->syncDocs((int) $job->id, (array) $this->request->getPost('docs'));
        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->backWithErrors([], 'Lowongan gagal diperbarui.');
        }

        audit('job.update', 'jobs', (int) $job->id, "Admin memperbarui lowongan \"{$data['title']}\".", $old, $new);

        return $this->ok('admin/lowongan', 'Lowongan berhasil diperbarui.');
    }

    /** Lowongan unggahan admin (belum di tong sampah). Lowongan milik perusahaan tidak dapat diubah isinya oleh admin. */
    private function adminJob(int $id): ?object
    {
        return db_connect()->table('jobs')->where('id', $id)
            ->where('posted_by_admin IS NOT NULL', null, false)->where('deleted_at', null)->get()->getRow();
    }

    /** ID perusahaan terpilih bila valid (aktif, terverifikasi, belum dihapus); selain itu null. */
    private function companyChoice(): ?int
    {
        $cid = $this->id($this->request->getPost('company_id'));
        if ($cid < 1) {
            return null;
        }
        $ok = db_connect()->table('companies c')->join('users u', 'u.id = c.user_id')
            ->where('c.id', $cid)->where('c.deleted_at', null)->where('c.is_verified', 1)
            ->where('u.deleted_at', null)->where('u.is_active', 1)->countAllResults();

        return $ok ? $cid : null;
    }

    private function formData(?object $job, string $title, array $docs): array
    {
        $companies = db_connect()->table('companies c')->select('c.id, c.name')
            ->join('users u', 'u.id = c.user_id')
            ->where('c.deleted_at', null)->where('c.is_verified', 1)->where('u.deleted_at', null)->where('u.is_active', 1)
            ->orderBy('c.name', 'ASC')->get()->getResult();

        return [
            'title'      => $title . ' — ' . jp('siteName'),
            'job'        => $job,
            'docs'       => $docs,
            'categories' => (new CategoryModel())->options(),
            'companies'  => $companies,
            'formAction' => $job ? base_url('admin/lowongan/' . (int) $job->id) : base_url('admin/lowongan'),
            'cancelUrl'  => base_url('admin/lowongan'),
        ];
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

    /** Sematkan / lepas sematan: lowongan tersemat tampil paling atas di halaman publik. */
    public function pin($id = 0)
    {
        $job = (new JobModel())->find($this->id($id));
        if (! $job) {
            return $this->notFound();
        }

        $model = new JobModel();
        if ($job->pinned_at) {
            $model->update($job->id, ['pinned_at' => null]);
            audit('job.unpin', 'jobs', (int) $job->id, "Admin melepas sematan lowongan \"{$job->title}\".");

            return $this->ok('admin/lowongan', 'Sematan lowongan dilepas.');
        }

        $max = (int) config('Jobportal')->maxPinned;
        if ((int) $model->where('pinned_at IS NOT NULL', null, false)->countAllResults() >= $max) {
            return $this->fail('admin/lowongan', "Maksimal {$max} lowongan dapat disematkan. Lepas sematan lowongan lain terlebih dahulu.");
        }

        $model->update($job->id, ['pinned_at' => date('Y-m-d H:i:s')]);
        audit('job.pin', 'jobs', (int) $job->id, "Admin menyematkan lowongan \"{$job->title}\".");

        return $this->ok('admin/lowongan', 'Lowongan disematkan di bagian atas halaman publik.');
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
