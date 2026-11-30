<?php

namespace App\Controllers\Seeker;

use App\Controllers\BaseController;
use App\Libraries\FileStore;
use App\Libraries\Paginator;
use App\Libraries\TrashService;
use App\Models\ApplicationFileModel;
use App\Models\ApplicationModel;
use App\Models\JobDocumentModel;
use App\Models\JobModel;

class Applications extends BaseController
{
    protected array $allowedRoles = ['job_seeker'];

    // ------------------------------------------------------------ formulir lamaran
    public function create($token = '')
    {
        $job = (new JobModel())->publicDetailByToken((string) $token);
        if (! $job) {
            return $this->notFound('Lowongan tidak ditemukan atau sudah ditutup.');
        }
        $jobId = (int) $job->id;
        if ((new ApplicationModel())->hasApplied((int) $this->user->id, $jobId)) {
            return redirect()->to('pelamar/lamaran')->with('warning', 'Anda sudah melamar lowongan ini.');
        }

        return view('seeker/apply', [
            'title' => 'Lamar: ' . $job->title,
            'job'   => $job,
            'docs'  => (new JobDocumentModel())->activeFor($jobId),
        ]);
    }

    public function store($token = '')
    {
        $job = (new JobModel())->publicDetailByToken((string) $token);
        if (! $job) {
            return $this->notFound('Lowongan tidak ditemukan atau sudah ditutup.');
        }
        $jobId = (int) $job->id;
        $apps = new ApplicationModel();
        $uid  = (int) $this->user->id;
        if ($apps->hasApplied($uid, $jobId)) {
            return $this->fail('pelamar/lamaran', 'Anda sudah melamar lowongan ini.');
        }

        if (! $this->validateInput(['cover_letter' => ['Surat lamaran', 'permit_empty|max_length[3000]']])) {
            return $this->backWithErrors();
        }

        $cfg    = config('Jobportal');
        $docs   = (new JobDocumentModel())->activeFor($jobId);
        $errors = [];
        $saved  = []; // berkas yang sudah dipindahkan ke disk

        foreach ($docs as $doc) {
            $key  = 'doc_' . $doc->id;
            $file = $this->request->getFile($key);
            $none = $file === null || $file->getError() === UPLOAD_ERR_NO_FILE;

            if ($none) {
                if ((int) $doc->is_required === 1) {
                    $errors[$key] = $doc->label . ' wajib diunggah.';
                }
                continue;
            }

            $res = FileStore::store($file, 'applications', $cfg->allowedDocMimes, $cfg->maxUploadKb, $doc->label);
            if (is_string($res)) {
                $errors[$key] = $res;
                continue;
            }
            $saved[] = ['doc' => $doc] + $res;
        }

        if ($errors) {
            foreach ($saved as $s) {
                FileStore::delete('applications', $s['stored']);
            }
            return $this->backWithErrors($errors);
        }

        $db = db_connect();
        $db->transStart();
        $appId = $apps->insert([
            'job_id'       => $jobId,
            'user_id'      => $uid,
            'cover_letter' => $this->clean($this->request->getPost('cover_letter')) ?: null,
            'status'       => 'pending',
        ], true);

        $files = new ApplicationFileModel();
        foreach ($saved as $s) {
            $files->insert([
                'application_id' => $appId,
                'document_id'    => (int) $s['doc']->id,
                'label'          => $s['doc']->label,
                'original_name'  => $s['original'],
                'stored_name'    => $s['stored'],
                'mime'           => $s['mime'],
                'size_bytes'     => $s['size'],
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            foreach ($saved as $s) {
                FileStore::delete('applications', $s['stored']);
            }
            return $this->backWithErrors([], 'Lamaran gagal disimpan. Silakan coba lagi.');
        }

        audit(
            'application.apply',
            'applications',
            (int) $appId,
            "Melamar \"{$job->title}\" di {$job->company_name} dengan " . count($saved) . ' berkas.',
            null,
            ['job_id' => $jobId, 'berkas' => array_map(static fn ($s) => $s['doc']->label, $saved)]
        );

        return $this->ok('pelamar/lamaran/' . $appId, 'Lamaran berhasil dikirim. Semoga sukses!');
    }

    // ------------------------------------------------------------ riwayat
    public function index()
    {
        $q      = $this->clean($this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');

        $b = db_connect()->table('applications a')
            ->select('a.id, a.status, a.created_at, a.decided_at, j.id AS job_id, j.public_token AS job_token, j.title, j.location, j.deleted_at AS job_deleted, c.name AS company_name')
            ->join('jobs j', 'j.id = a.job_id')
            ->join('companies c', 'c.id = j.company_id')
            ->where('a.user_id', $this->user->id)
            ->where('a.deleted_at', null);

        if ($q !== '') {
            $b->groupStart()->like('j.title', $q)->orLike('c.name', $q)->groupEnd();
        }
        if (in_array($status, ['pending', 'reviewed', 'accepted', 'rejected'], true)) {
            $b->where('a.status', $status);
        }

        return view('seeker/applications', [
            'title'  => 'Riwayat Lamaran — ' . jp('siteName'),
            'page'   => Paginator::make($b, 'a.created_at DESC, a.id DESC'),
            'q'      => $q,
            'status' => $status,
        ]);
    }

    public function show($id = 0)
    {
        $app = $this->mine($this->id($id));
        if (! $app) {
            return $this->notFound();
        }

        $files = (new ApplicationFileModel())->where('application_id', $app->id)->orderBy('id', 'ASC')->findAll();

        return view('seeker/application_show', [
            'title' => 'Detail Lamaran — ' . jp('siteName'),
            'app'   => $app,
            'files' => $files,
        ]);
    }

    public function cancel($id = 0)
    {
        $app = $this->mine($this->id($id));
        if (! $app) {
            return $this->notFound();
        }
        if (! in_array($app->status, ['pending', 'reviewed'], true)) {
            return $this->fail('pelamar/lamaran/' . $app->id, 'Lamaran yang sudah diputuskan tidak dapat dibatalkan.');
        }

        TrashService::softDelete('applications', (int) $app->id);
        audit('application.cancel', 'applications', (int) $app->id, "Membatalkan lamaran \"{$app->title}\" di {$app->company_name}.");

        return $this->ok('pelamar/lamaran', 'Lamaran dibatalkan.');
    }

    /** Lamaran milik pengguna yang sedang masuk. */
    private function mine(int $id): ?object
    {
        return db_connect()->table('applications a')
            ->select('a.*, j.public_token AS job_token, j.title, j.location, j.job_type, j.deleted_at AS job_deleted, c.name AS company_name, c.id AS company_id')
            ->join('jobs j', 'j.id = a.job_id')
            ->join('companies c', 'c.id = j.company_id')
            ->where('a.id', $id)
            ->where('a.user_id', $this->user->id)
            ->where('a.deleted_at', null)
            ->get()->getRow();
    }
}
