<?php

namespace App\Controllers;

use App\Libraries\Captcha;

/** Endpoint penerbit token untuk kotak "Saya bukan robot" (dipanggil JavaScript, dilindungi CSRF). */
class Challenge extends BaseController
{
    public function issue()
    {
        if (! Captcha::enabled()) {
            return $this->response->setJSON(['token' => '', 'wait' => 0]);
        }

        // Batasi penerbitan per IP agar endpoint ini tidak dipakai membanjiri sesi/cache.
        $key   = 'cap_' . md5($this->request->getIPAddress());
        $count = (int) cache($key);
        if ($count >= (int) config('Jobportal')->captchaIssuePerTenMin) {
            return $this->response->setStatusCode(429)->setJSON(['error' => 'Terlalu banyak permintaan. Coba lagi beberapa menit lagi.']);
        }
        cache()->save($key, $count + 1, 600);

        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON(Captcha::issue());
    }
}
