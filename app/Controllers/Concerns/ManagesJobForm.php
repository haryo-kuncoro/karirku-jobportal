<?php

namespace App\Controllers\Concerns;

/** Validasi input lowongan + sinkronisasi berkas persyaratan; dipakai panel perusahaan dan panel admin. */
trait ManagesJobForm
{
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
        foreach (array_slice($rows, 0, 10) as $row) {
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
