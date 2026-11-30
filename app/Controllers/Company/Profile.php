<?php

namespace App\Controllers\Company;

use App\Libraries\Audit;
use App\Libraries\FileStore;
use App\Models\CompanyModel;

class Profile extends CompanyBase
{
    public function index()
    {
        return view('company/profile', [
            'title'   => 'Profil Perusahaan — ' . jp('siteName'),
            'company' => $this->company,
        ]);
    }

    public function update()
    {
        if (! $this->validateInput([
            'name'        => ['Nama perusahaan', 'required|min_length[2]|max_length[160]'],
            'industry'    => ['Bidang usaha', 'permit_empty|max_length[100]'],
            'location'    => ['Lokasi', 'permit_empty|max_length[120]'],
            'website'     => ['Website', 'permit_empty|valid_url_strict|max_length[200]'],
            'phone'       => ['Telepon', 'permit_empty|max_length[30]'],
            'description' => ['Deskripsi', 'permit_empty|max_length[3000]'],
        ])) {
            return $this->backWithErrors();
        }

        $data = [
            'name'        => $this->clean($this->request->getPost('name')),
            'industry'    => $this->clean($this->request->getPost('industry')) ?: null,
            'location'    => $this->clean($this->request->getPost('location')) ?: null,
            'website'     => $this->clean($this->request->getPost('website')) ?: null,
            'phone'       => $this->clean($this->request->getPost('phone')) ?: null,
            'description' => $this->clean($this->request->getPost('description')) ?: null,
        ];

        // Website hanya boleh http/https (cegah skema berbahaya seperti javascript:).
        if ($data['website'] !== null && ! preg_match('#^https?://#i', $data['website'])) {
            return $this->backWithErrors(['website' => 'Website harus diawali http:// atau https://']);
        }

        $oldLogo = $this->company->logo;
        $newLogo = null;
        $cfg     = config('Jobportal');

        $file = $this->request->getFile('logo');
        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $res = FileStore::store($file, 'logos', $cfg->allowedLogoMimes, $cfg->maxLogoKb, 'Logo');
            if (is_string($res)) {
                return $this->backWithErrors(['logo' => $res]);
            }
            $newLogo      = $res['stored'];
            $data['logo'] = $newLogo;
        } elseif ($this->request->getPost('remove_logo') === '1') {
            $data['logo'] = null;
        }

        [$old, $new] = Audit::diff($this->company, $data, ['name', 'industry', 'location', 'website', 'phone', 'description']);
        if (array_key_exists('logo', $data) && $data['logo'] !== $oldLogo) {
            $old['logo'] = $oldLogo ? 'ada' : '-';
            $new['logo'] = $data['logo'] ? 'diperbarui' : 'dihapus';
        }

        (new CompanyModel())->update($this->company->id, $data);

        if (array_key_exists('logo', $data) && $oldLogo) {
            FileStore::delete('logos', $oldLogo);
        }
        if ($old) {
            audit('company.update', 'companies', (int) $this->company->id, 'Memperbarui profil perusahaan.', $old, $new);
        }

        return $this->ok('perusahaan/profil', 'Profil perusahaan disimpan.');
    }
}
