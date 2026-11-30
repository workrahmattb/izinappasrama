<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Audit
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(string $action, string $type, int $id, ?array $before, ?array $after): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $type,
            'auditable_id' => $id,
            'old_values' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'new_values' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
