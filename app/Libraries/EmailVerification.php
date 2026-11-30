<?php

namespace App\Libraries;

/**
 * Token verifikasi email. Token mentah hanya dikirim lewat email;
 * di database hanya tersimpan hash SHA-256 sehingga kebocoran DB tidak membocorkan tautan aktif.
 */
class EmailVerification
{
    /** Apakah fitur verifikasi email diwajibkan (pengaturan jobportal.requireEmailVerification). */
    public static function required(): bool
    {
        return (bool) config('Jobportal')->requireEmailVerification;
    }

    /** Apakah pengguna ini masih harus memverifikasi email sebelum boleh masuk. */
    public static function needs(object $user): bool
    {
        return self::required() && ($user->role ?? null) === 'job_seeker' && empty($user->email_verified_at);
    }

    /** Membuat token baru (token lama pengguna dihapus). Mengembalikan token mentah. */
    public static function issue(int $userId): string
    {
        $db    = db_connect();
        $token = bin2hex(random_bytes(32));
        $ttl   = max(1, (int) config('Jobportal')->verifyTtlHours);

        $db->table('email_verifications')->where('user_id', $userId)->delete();
        $db->table('email_verifications')->insert([
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + $ttl * 3600),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $token;
    }

    /**
     * Memeriksa token; bila sah, menandai email terverifikasi dan menghapus token.
     * Mengembalikan baris pengguna atau null jika token tidak valid/kedaluwarsa.
     */
    public static function confirm(string $token): ?object
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $db  = db_connect();
        $row = $db->table('email_verifications')->where('token_hash', hash('sha256', $token))->get()->getRow();
        if (! $row) {
            return null;
        }

        $user = $db->table('users')->where('id', $row->user_id)->where('deleted_at', null)->get()->getRow();
        if ($row->expires_at < date('Y-m-d H:i:s') || ! $user) {
            $db->table('email_verifications')->where('id', $row->id)->delete();
            return null;
        }

        $db->transStart();
        if (empty($user->email_verified_at)) {
            $db->table('users')->where('id', $user->id)->update(['email_verified_at' => date('Y-m-d H:i:s')]);
        }
        $db->table('email_verifications')->where('user_id', $user->id)->delete();
        $db->transComplete();

        return $db->transStatus() ? $user : null;
    }
}
