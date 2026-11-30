<?php

namespace App\Controllers;

use App\Libraries\Auth;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\Security\Exceptions\SecurityException;
use Psr\Log\LoggerInterface;

/**
 * Dasar semua controller.
 *  - $allowedRoles: kosong = publik; berisi = wajib login dengan salah satu peran tsb.
 *  - Verifikasi CSRF dilakukan di sini untuk semua request POST/PUT/PATCH/DELETE.
 *  - Header keamanan dikirim pada setiap respons.
 */
abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url', 'text', 'app'];

    /** @var list<string> */
    protected array $allowedRoles = [];

    protected ?object $user = null;

    /** @var array<string,string> galat validasi terakhir */
    protected array $errors = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->sendSecurityHeaders();

        // ---- CSRF
        if (in_array(strtoupper($request->getMethod()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            try {
                service('security')->verify($request);
            } catch (SecurityException $e) {
                session()->setFlashdata('error', 'Sesi formulir kedaluwarsa atau tidak valid. Silakan coba lagi.');
                throw new RedirectException($this->backPath());
            }
        }

        // ---- Otorisasi per peran
        $this->user = Auth::user();

        if ($this->allowedRoles !== []) {
            if ($this->user === null) {
                if (strtoupper($request->getMethod()) === 'GET') {
                    session()->set('intended', current_url());
                }
                session()->setFlashdata('warning', 'Silakan masuk terlebih dahulu.');
                throw new RedirectException('masuk');
            }
            if (! in_array($this->user->role, $this->allowedRoles, true)) {
                session()->setFlashdata('error', 'Anda tidak memiliki akses ke halaman tersebut.');
                throw new RedirectException(Auth::homeFor($this->user->role));
            }
        }
    }

    // ------------------------------------------------------------------ util

    private function sendSecurityHeaders(): void
    {
        $this->response
            ->setHeader('X-Frame-Options', 'SAMEORIGIN')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->setHeader(
                'Content-Security-Policy',
                "default-src 'self'; img-src 'self' data:; font-src 'self'; style-src 'self' 'unsafe-inline'; "
                . "script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'"
            );

        if ($this->request->isSecure()) {
            $this->response->setHeader('Strict-Transport-Security', 'max-age=31536000');
        }
    }

    /** Path relatif tujuan "kembali" (referer internal) atau beranda. */
    private function backPath(): string
    {
        $prev = (string) previous_url();
        $base = rtrim(base_url(), '/');
        if ($prev !== '' && str_starts_with($prev, $base)) {
            $path = ltrim(substr($prev, strlen($base)), '/');
            return $path === '' ? '/' : $path;
        }
        return '/';
    }

    /**
     * Validasi input dengan pesan berbahasa Indonesia.
     *
     * @param array<string,array{0:string,1:string}> $fields field => [label, aturan]
     */
    protected function validateInput(array $fields, ?array $data = null): bool
    {
        $templates = [
            'required'              => '{field} wajib diisi.',
            'valid_email'           => '{field} tidak valid.',
            'min_length'            => '{field} minimal {param} karakter.',
            'max_length'            => '{field} maksimal {param} karakter.',
            'is_unique'             => '{field} sudah digunakan.',
            'matches'               => 'Konfirmasi {field} tidak cocok.',
            'in_list'               => '{field} tidak valid.',
            'is_natural'            => '{field} harus berupa angka bulat positif.',
            'is_natural_no_zero'    => '{field} harus berupa angka lebih dari 0.',
            'numeric'               => '{field} harus berupa angka.',
            'valid_date'            => '{field} bukan tanggal yang valid.',
            'valid_url_strict'      => '{field} bukan alamat URL yang valid.',
            'regex_match'           => '{field} harus mengandung huruf dan angka.',
            'greater_than_equal_to' => '{field} minimal {param}.',
        ];

        $rules = [];
        foreach ($fields as $name => [$label, $rule]) {
            $errors = [];
            foreach (explode('|', $rule) as $token) {
                $key   = strstr($token, '[', true) ?: $token;
                $param = '';
                if (preg_match('/\[(.*)\]$/', $token, $m)) {
                    $param = $m[1];
                }
                if ($key === 'matches') {
                    $label2 = $label;
                    $errors[$key] = str_replace('{field}', $label2, $templates['matches']);
                } elseif (isset($templates[$key])) {
                    $errors[$key] = str_replace(['{field}', '{param}'], [$label, $param], $templates[$key]);
                }
            }
            $rules[$name] = ['label' => $label, 'rules' => $rule, 'errors' => $errors];
        }

        $validation = service('validation');
        $validation->reset();
        $validation->setRules($rules);
        $ok = $data === null
            ? $validation->withRequest($this->request)->run()
            : $validation->run($data);

        $this->errors = $ok ? [] : $validation->getErrors();
        return $ok;
    }

    /**
     * Kembali ke halaman sebelumnya membawa galat dan input lama.
     * Field sandi tidak pernah ikut tersimpan ke sesi.
     */
    protected function backWithErrors(array $errors = [], ?string $flashMessage = null, ?string $to = null)
    {
        $post = $this->request->getPost() ?? [];
        foreach (['password', 'password_confirm', 'current_password', 'new_password', 'new_password_confirm', csrf_token()] as $k) {
            unset($post[$k]);
        }
        session()->setFlashdata('_ci_old_input', ['post' => $post, 'get' => []]);
        session()->setFlashdata('errors', $errors ?: $this->errors);
        if ($flashMessage !== null) {
            session()->setFlashdata('error', $flashMessage);
        }
        return $to !== null ? redirect()->to($to) : redirect()->back();
    }

    protected function ok(string $to, string $message)
    {
        return redirect()->to($to)->with('success', $message);
    }

    protected function fail(string $to, string $message)
    {
        return redirect()->to($to)->with('error', $message);
    }

    /** Respons 404 standar. */
    protected function notFound(string $message = 'Halaman tidak ditemukan.')
    {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound($message);
    }

    /** Memastikan nilai ID dari rute adalah bilangan bulat positif. */
    protected function id($value): int
    {
        return max(0, (int) $value);
    }

    /** Teks tunggal-baris dari input (trim + hapus kontrol). */
    protected function clean(?string $value): string
    {
        return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $value) ?? '');
    }
}
