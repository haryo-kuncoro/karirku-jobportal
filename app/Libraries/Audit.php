<?php

namespace App\Libraries;

/**
 * Pencatat audit log. Kegagalan pencatatan tidak boleh mengganggu proses utama.
 */
class Audit
{
    /** Kolom yang tidak pernah dicatat nilainya. */
    private const SENSITIVE = ['password', 'password_hash', 'password_confirm', 'current_password', 'new_password'];

    /**
     * @param string      $action      contoh: auth.login, job.create, application.decide
     * @param string|null $entity      nama entitas (users, jobs, applications, ...)
     * @param int|null    $entityId
     * @param string|null $description kalimat ringkas yang dibaca manusia
     * @param array|null  $old         nilai sebelum perubahan
     * @param array|null  $new         nilai sesudah perubahan
     * @param object|null $actor       jika kosong memakai pengguna yang sedang masuk
     */
    public static function log(
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $description = null,
        ?array $old = null,
        ?array $new = null,
        ?object $actor = null
    ): void {
        try {
            $actor ??= Auth::user();
            $request = service('request');

            db_connect()->table('audit_logs')->insert([
                'user_id'     => $actor->id ?? null,
                'user_name'   => $actor->name ?? null,
                'user_role'   => $actor->role ?? null,
                'action'      => mb_substr($action, 0, 60),
                'entity'      => $entity,
                'entity_id'   => $entityId,
                'description' => $description !== null ? mb_substr($description, 0, 500) : null,
                'old_values'  => $old ? json_encode(self::clean($old), JSON_UNESCAPED_UNICODE) : null,
                'new_values'  => $new ? json_encode(self::clean($new), JSON_UNESCAPED_UNICODE) : null,
                'ip_address'  => $request->getIPAddress(),
                'user_agent'  => mb_substr((string) $request->getUserAgent(), 0, 255),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Audit gagal dicatat: ' . $e->getMessage());
        }
    }

    /**
     * Membandingkan dua array dan mengembalikan [lama, baru] hanya untuk kolom yang berubah.
     *
     * @param object|array $before
     * @param array        $after
     */
    public static function diff($before, array $after, array $fields): array
    {
        $before = (array) $before;
        $old = $new = [];
        foreach ($fields as $f) {
            if (! array_key_exists($f, $after)) {
                continue;
            }
            $a = $before[$f] ?? null;
            $b = $after[$f];
            if ((string) $a !== (string) $b) {
                $old[$f] = $a;
                $new[$f] = $b;
            }
        }
        return [$old, $new];
    }

    private static function clean(array $data): array
    {
        foreach (self::SENSITIVE as $key) {
            unset($data[$key]);
        }
        return $data;
    }
}
