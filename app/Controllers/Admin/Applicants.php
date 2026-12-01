<?php

namespace App\Controllers\Admin;

use App\Libraries\Paginator;
use App\Models\ApplicationFileModel;
use App\Models\ApplicationModel;

/**
 * Pengelolaan pelamar pada lowongan yang diunggah admin (tinjau berkas, tandai ditinjau, terima/tolak).
 * Lamaran pada lowongan milik perusahaan hanya dapat dipantau lewat menu Lamaran.
 */
class Applicants extends AdminBase
{
    public function index()
    {
        return $this->listing(null);
    }

    public function byJob($jobId = 0)
    {
        $job = db_connect()->table('jobs')->where('id', $this->id($jobId))
            ->where('posted_by_admin IS NOT NULL', null, false)->where('deleted_at', null)->get()->getRow();
        if (! $job) {
            return $this->notFound();
        }

        return $this->listing($job);
    }

    private function listing(?object $job)
    {
        $q      = $this->clean($this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');

        $b = db_connect()->table('applications a')
            ->select('a.id, a.status, a.created_at, a.decided_at, u.id AS applicant_id, u.avatar AS applicant_avatar, u.name AS applicant_name, u.email AS applicant_email,'
                . ' j.id AS job_id, j.title AS job_title,'
                . ' (SELECT COUNT(*) FROM application_files f WHERE f.application_id = a.id) AS total_files', false)
            ->join('jobs j', 'j.id = a.job_id')
            ->join('users u', 'u.id = a.user_id')
            ->where('j.posted_by_admin IS NOT NULL', null, false)
            ->where('j.deleted_at', null)
            ->where('a.deleted_at', null);

        if ($job) {
            $b->where('a.job_id', $job->id);
        }
        if ($q !== '') {
            $b->groupStart()->like('u.name', $q)->orLike('u.email', $q)->orLike('j.title', $q)->groupEnd();
        }
        if (in_array($status, ['pending', 'reviewed', 'accepted', 'rejected'], true)) {
            $b->where('a.status', $status);
        }

        return view('company/applicants', [
            'pfx'    => 'admin',
            'title'  => ($job ? 'Pelamar: ' . $job->title : 'Pelamar Lowongan Admin') . ' — ' . jp('siteName'),
            'job'    => $job,
            'page'   => Paginator::make($b, 'a.created_at DESC, a.id DESC'),
            'q'      => $q,
            'status' => $status,
        ]);
    }

    public function show($id = 0)
    {
        $app = $this->managedApplication($this->id($id));
        if (! $app) {
            return $this->notFound();
        }

        return view('company/applicant_show', [
            'pfx'   => 'admin',
            'title' => 'Detail Pelamar — ' . jp('siteName'),
            'app'   => $app,
            'files' => (new ApplicationFileModel())->where('application_id', $app->id)->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function decide($id = 0)
    {
        $app      = $this->managedApplication($this->id($id));
        $decision = (string) $this->request->getPost('decision');
        if (! $app || ! in_array($decision, ['reviewed', 'accepted', 'rejected'], true)) {
            return $this->notFound();
        }

        if (! $this->validateInput(['note' => ['Catatan', 'permit_empty|max_length[1000]']])) {
            return $this->backWithErrors();
        }

        $note = $this->clean($this->request->getPost('note')) ?: null;
        $data = [
            'status'       => $decision,
            'company_note' => $decision === 'reviewed' ? $app->company_note : $note,
            'decided_at'   => in_array($decision, ['accepted', 'rejected'], true) ? date('Y-m-d H:i:s') : null,
        ];

        (new ApplicationModel())->update($app->id, $data);

        $label = ['reviewed' => 'menandai sudah ditinjau', 'accepted' => 'MENERIMA', 'rejected' => 'MENOLAK'][$decision];
        audit(
            'application.decide',
            'applications',
            (int) $app->id,
            'Admin ' . $label . " lamaran {$app->applicant_name} untuk \"{$app->job_title}\".",
            ['status' => $app->status, 'company_note' => $app->company_note],
            ['status' => $decision, 'company_note' => $data['company_note']]
        );

        $msg = ['reviewed' => 'Lamaran ditandai sudah ditinjau.', 'accepted' => 'Pelamar dinyatakan diterima.', 'rejected' => 'Pelamar dinyatakan ditolak.'][$decision];

        return $this->ok('admin/pelamar/' . $app->id, $msg);
    }

    /** Lamaran pada lowongan unggahan admin. */
    private function managedApplication(int $id): ?object
    {
        return db_connect()->table('applications a')
            ->select('a.*, u.id AS applicant_id, u.avatar AS applicant_avatar, u.name AS applicant_name, u.email AS applicant_email,'
                . ' j.title AS job_title, j.id AS job_id,'
                . ' p.phone, p.headline, p.location AS applicant_location, p.summary')
            ->join('jobs j', 'j.id = a.job_id')
            ->join('users u', 'u.id = a.user_id')
            ->join('seeker_profiles p', 'p.user_id = a.user_id', 'left')
            ->where('a.id', $id)
            ->where('j.posted_by_admin IS NOT NULL', null, false)
            ->where('j.deleted_at', null)
            ->where('a.deleted_at', null)
            ->get()->getRow();
    }
}
