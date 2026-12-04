<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Libraries\Installer;
use App\Libraries\Paginator;
use App\Models\CategoryModel;
use App\Models\JobDocumentModel;
use App\Models\JobModel;
use CodeIgniter\HTTP\Exceptions\RedirectException;

class Home extends BaseController
{
    private function ensureInstalled(): void
    {
        if (! Installer::installed()) {
            throw new RedirectException('install');
        }
    }

    public function index()
    {
        $this->ensureInstalled();
        $jobs = new JobModel();

        $latest = $jobs->publicBuilder()->orderBy('(j.pinned_at IS NULL)', 'ASC', false)->orderBy('j.pinned_at', 'DESC')->orderBy('j.created_at', 'DESC')->limit(8)->get()->getResult();

        $categories = $jobs->publicBase()
            ->select('cat.id, cat.name, COUNT(j.id) AS total', false)
            ->where('cat.id IS NOT NULL', null, false)
            ->groupBy('cat.id, cat.name')
            ->orderBy('total', 'DESC')
            ->limit(8)
            ->get()->getResult();

        $stats = [
            'jobs'      => (int) $jobs->publicBase()->countAllResults(),
            'companies' => (int) $jobs->publicBase()->select('c.id')->distinct()->countAllResults(),
        ];

        return view('public/home', [
            'title'      => jp('siteName') . ' — Portal Lowongan Kerja',
            'latest'     => $latest,
            'categories' => $categories,
            'stats'      => $stats,
            'applied'    => $this->appliedIds($latest),
        ]);
    }

    public function jobs()
    {
        $this->ensureInstalled();
        $jobs = new JobModel();

        $q        = $this->clean($this->request->getGet('q'));
        $location = $this->clean($this->request->getGet('lokasi'));
        $category = $this->id($this->request->getGet('kategori'));
        $type     = (string) $this->request->getGet('tipe');

        $b = $jobs->publicBuilder();
        if ($q !== '') {
            $b->groupStart()->like('j.title', $q)->orLike('c.name', $q)->orLike('j.description', $q)->groupEnd();
        }
        if ($location !== '') {
            $b->like('j.location', $location);
        }
        if ($category > 0) {
            $b->where('j.category_id', $category);
        }
        if (isset(job_types()[$type])) {
            $b->where('j.job_type', $type);
        }

        $page = Paginator::make($b, '(j.pinned_at IS NULL) ASC, j.pinned_at DESC, j.created_at DESC, j.id DESC');

        return view('public/jobs', [
            'title'      => 'Cari Lowongan — ' . jp('siteName'),
            'page'       => $page,
            'categories' => (new CategoryModel())->options(),
            'filters'    => ['q' => $q, 'lokasi' => $location, 'kategori' => $category, 'tipe' => $type],
            'applied'    => $this->appliedIds($page->items),
        ]);
    }

    public function detail($token = '')
    {
        $this->ensureInstalled();
        $job = (new JobModel())->publicDetailByToken((string) $token);
        if (! $job) {
            return $this->notFound('Lowongan tidak ditemukan atau sudah ditutup.');
        }

        $id      = (int) $job->id;
        $applied = false;
        if ($this->user && $this->user->role === 'job_seeker') {
            $applied = (new \App\Models\ApplicationModel())->hasApplied((int) $this->user->id, $id);
        }

        return view('public/job_detail', [
            'title'   => $job->title . ' — ' . $job->company_name,
            'description' => $this->ogDescription($job),
            'canonical' => base_url('lowongan/' . $job->public_token),
            'ogImage' => $job->company_logo ? base_url('logo/' . (int) $job->company_id) : asset('img/og-default.png'),
            'job'     => $job,
            'docs'    => (new JobDocumentModel())->activeFor($id),
            'applied' => $applied,
        ]);
    }

    /** Deskripsi ringkas untuk pratinjau tautan (WhatsApp, dsb.): perusahaan, lokasi, tipe, gaji, lalu cuplikan deskripsi. */
    private function ogDescription(object $job): string
    {
        $parts = array_filter([
            $job->company_name,
            $job->location,
            job_type_label($job->job_type),
            salary_range($job->salary_min, $job->salary_max),
        ], static fn ($v) => $v !== null && $v !== '' && $v !== '-');
        $head = implode(' · ', $parts);

        return snippet($head . ' — ' . strip_tags((string) $job->description), 200);
    }

    /** ID lowongan yang sudah dilamar pengguna (untuk lencana "Sudah melamar"). */
    private function appliedIds(array $jobs): array
    {
        if (! $this->user || $this->user->role !== 'job_seeker' || ! $jobs) {
            return [];
        }
        $ids  = array_map(static fn ($j) => (int) $j->id, $jobs);
        $rows = db_connect()->table('applications')->select('job_id')
            ->where('user_id', $this->user->id)->where('deleted_at', null)->whereIn('job_id', $ids)
            ->get()->getResultArray();

        return array_column($rows, 'job_id');
    }
}
