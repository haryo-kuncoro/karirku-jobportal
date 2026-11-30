<?php

namespace App\Libraries;

/**
 * Token lupa password. Token mentah hanya dikirim lewat email; database menyimpan hash SHA-256.
 * Sekali pakai, berlaku singkat (jobportal.resetTtlMinutes), dan token lama pengguna dibatalkan saat token baru dibuat.
 */
class PasswordReset
{
    public static function issue(int $userId, string $ip): string
    {
        $db    = db_connect();
        $token = bin2hex(random_bytes(32));
        $ttl   = max(5, (int) config('Jobportal')->resetTtlMinutes);

        $db->table('password_resets')->where('user_id', $userId)->where('used_at', null)->delete();
        $db->table('password_resets')->insert([
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $token),
            'ip_address' => mb_substr($ip, 0, 45),
            'expires_at' => date('Y-m-d H:i:s', time() + $ttl * 60),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $token;
    }

    /** Mengembalikan [baris token, baris pengguna] bila token sah dan akun masih aktif; null bila tidak. */
    public static function find(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $db  = db_connect();
        $row = $db->table('password_resets')->where('token_hash', hash('sha256', $token))->get()->getRow();
        if (! $row || $row->used_at !== null || $row->expires_at < date('Y-m-d H:i:s')) {
            return null;
        }

        $user = $db->table('users')->where('id', $row->user_id)->where('deleted_at', null)->where('is_active', 1)->get()->getRow();

        return $user ? [$row, $user] : null;
    }

    /** Menetapkan password baru dan menutup SEMUA token reset milik pengguna. */
    public static function consume(object $row, object $user, string $newPassword): bool
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->transStart();
        $update = [
            'password'            => password_hash($newPassword, PASSWORD_DEFAULT),
            'password_changed_at' => $now,
        ];
        // Mengikuti tautan dari kotak masuk membuktikan pemilik email: sekaligus memverifikasi email pencari kerja.
        if ($user->role === 'job_seeker' && empty($user->email_verified_at)) {
            $update['email_verified_at'] = $now;
        }
        $db->table('users')->where('id', $user->id)->update($update);
        $db->table('password_resets')->where('id', $row->id)->update(['used_at' => $now]);
        $db->table('password_resets')->where('user_id', $user->id)->where('used_at', null)->delete();
        $db->table('email_verifications')->where('user_id', $user->id)->delete();
        $db->transComplete();

        return $db->transStatus();
    }
}
