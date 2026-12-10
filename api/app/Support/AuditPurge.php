<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Removes audit entries older than the `audit_retention_days` setting (0 keeps everything). The purge itself is logged. */
class AuditPurge
{
    /** Deletes entries older than the retention period and returns how many went. */
    public static function run(): int
    {
        $days = (int) Settings::get('audit_retention_days');
        if ($days <= 0) {
            return 0;
        }

        $days = max($days, 30);
        $cutoff = now()->subDays($days);
        $removed = DB::transaction(function () use ($cutoff): int {
            DB::statement("select set_config('app.audit_purge', 'on', true)");

            $count = DB::table('audit_logs')->where('created_at', '<', $cutoff)->delete();
            DB::statement("select set_config('app.audit_purge', 'off', true)"); // also when nested in a wider transaction

            return $count;
        });

        if ($removed > 0) {
            Audit::record('purged', null, [], ['removed' => $removed, 'older_than' => $cutoff->toIso8601String(), 'retention_days' => $days]);
        }

        return $removed;
    }
}
