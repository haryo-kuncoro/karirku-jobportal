<?php

namespace App\Controllers\Seeker;

use App\Controllers\BaseController;
use App\Libraries\Audit;

class Profile extends BaseController
{
    protected array $allowedRoles = ['job_seeker'];

    public function index()
    {
        $db      = db_connect();
        $profile = $db->table('seeker_profiles')->where('user_id', $this->user->id)->get()->getRow();

        return view('seeker/profile', [
            'title'   => 'Profil Saya — ' . jp('siteName'),
            'profile' => $profile,
        ]);
    }

    public function update()
    {
        if (! $this->validateInput([
            'phone'    => ['Nomor telepon', 'permit_empty|max_length[30]'],
            'headline' => ['Headline', 'permit_empty|max_length[160]'],
            'location' => ['Domisili', 'permit_empty|max_length[120]'],
            'summary'  => ['Ringkasan', 'permit_empty|max_length[2000]'],
        ])) {
            return $this->backWithErrors();
        }

        $db   = db_connect();
        $uid  = (int) $this->user->id;
        $data = [
            'phone'    => $this->clean($this->request->getPost('phone')) ?: null,
            'headline' => $this->clean($this->request->getPost('headline')) ?: null,
            'location' => $this->clean($this->request->getPost('location')) ?: null,
            'summary'  => $this->clean($this->request->getPost('summary')) ?: null,
        ];

        $existing = $db->table('seeker_profiles')->where('user_id', $uid)->get()->getRow();
        $data['updated_at'] = date('Y-m-d H:i:s');

        if ($existing) {
            [$old, $new] = Audit::diff($existing, $data, ['phone', 'headline', 'location', 'summary']);
            $db->table('seeker_profiles')->where('user_id', $uid)->update($data);
        } else {
            $old = [];
            $new = $data;
            $db->table('seeker_profiles')->insert($data + ['user_id' => $uid]);
        }

        if ($old || $new) {
            audit('profile.update', 'seeker_profiles', $uid, 'Memperbarui profil pencari kerja.', $old, $new);
        }

        return $this->ok('pelamar/profil', 'Profil berhasil disimpan.');
    }
}
