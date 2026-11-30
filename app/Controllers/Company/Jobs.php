<?php

namespace App\Controllers\Company;

use App\Libraries\Audit;
use App\Libraries\Paginator;
use App\Libraries\TrashService;
use App\Models\CategoryModel;
use App\Models\JobDocumentModel;
use App\Models\JobModel;

class Jobs extends CompanyBase
{
    private const MAX_DOCS = 10;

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

    // ------------------------------------------------------------ internal
    /** Validasi + normalisasi input lowongan. Mengembalikan null bila ada galat ($this->errors terisi). */
    private function collect(): ?array
    {
        $ok = $this->validateInput([
            'title'        => ['Judul lowongan', 'required|min_length[3]|max_length[160]'],
            'category_id'  => ['Kategori', 'permit_empty|is_natural_no_zero'],
            'location'     => ['Lokasi', 'required|max_length[120]'],
            'job_type'     => ['Tipe pekerjaan', 'required|in_list[' . implode(',', array_keys(job_types())) . ']'],
            'salary_min'   => ['Gaji minimum', 'permit_empty|is_natural'],
            'salary_max'   => ['Gaji maksimum', 'permit_empty|is_natural'],
            'deadline'     => ['Batas lamaran', 'permit_empty|valid_date[Y-m-d]'],
            'description'  => ['Deskripsi pekerjaan', 'required|min_length[20]|max_length[10000]'],
            'requirements' => ['Persyaratan', 'permit_empty|max_length[10000]'],
            'status'       => ['Status', 'required|in_list[draft,open,closed]'],
        ]);

        $errors = $ok ? [] : $this->errors;
        $min    = $this->request->getPost('salary_min');
        $max    = $this->request->getPost('salary_max');
        if ($min !== '' && $max !== '' && $min !== null && $max !== null && (int) $min > (int) $max) {
            $errors['salary_max'] = 'Gaji maksimum tidak boleh lebih kecil dari gaji minimum.';
        }

        $categoryId = $this->id($this->request->getPost('category_id'));
        if ($categoryId > 0 && ! db_connect()->table('job_categories')->where('id', $categoryId)->where('deleted_at', null)->countAllResults()) {
            $errors['category_id'] = 'Kategori tidak ditemukan.';
        }

        if ($errors) {
            $this->errors = $errors;
            return null;
        }

        return [
            'title'        => $this->clean($this->request->getPost('title')),
            'category_id'  => $categoryId > 0 ? $categoryId : null,
            'location'     => $this->clean($this->request->getPost('location')),
            'job_type'     => (string) $this->request->getPost('job_type'),
            'salary_min'   => $min !== '' && $min !== null ? (int) $min : null,
            'salary_max'   => $max !== '' && $max !== null ? (int) $max : null,
            'deadline'     => $this->clean($this->request->getPost('deadline')) ?: null,
            'description'  => trim((string) $this->request->getPost('description')),
            'requirements' => trim((string) $this->request->getPost('requirements')) ?: null,
            'status'       => (string) $this->request->getPost('status'),
        ];
    }

    /**
     * Menyinkronkan daftar berkas yang diminta.
     * Berkas yang dihapus dari daftar tetapi sudah pernah diunggah pelamar hanya dinonaktifkan
     * (agar berkas pelamar lama tetap terhubung), sisanya dihapus.
     *
     * @param array<int|string,array<string,mixed>> $rows
     */
    private function syncDocs(int $jobId, array $rows): void
    {
        $db       = db_connect();
        $existing = [];
        foreach ($db->table('job_documents')->where('job_id', $jobId)->where('is_active', 1)->get()->getResult() as $d) {
            $existing[(int) $d->id] = $d;
        }

        $keep  = [];
        $order = 0;
        foreach (array_slice($rows, 0, self::MAX_DOCS) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = mb_substr($this->clean($row['label'] ?? ''), 0, 100);
            if ($label === '') {
                continue;
            }
            $required = ! empty($row['required']) ? 1 : 0;
            $docId    = (int) ($row['id'] ?? 0);
            $order++;

            if ($docId > 0 && isset($existing[$docId])) {
                $db->table('job_documents')->where('id', $docId)->update([
                    'label' => $label, 'is_required' => $required, 'sort_order' => $order,
                ]);
                $keep[] = $docId;
            } else {
                $db->table('job_documents')->insert([
                    'job_id' => $jobId, 'label' => $label, 'is_required' => $required, 'is_active' => 1, 'sort_order' => $order,
                ]);
            }
        }

        foreach ($existing as $docId => $d) {
            if (in_array($docId, $keep, true)) {
                continue;
            }
            $used = $db->table('application_files')->where('document_id', $docId)->countAllResults();
            $used > 0
                ? $db->table('job_documents')->where('id', $docId)->update(['is_active' => 0])
                : $db->table('job_documents')->where('id', $docId)->delete();
        }
    }
}
