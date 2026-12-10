<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Updates stay impossible. A delete is allowed only inside a transaction that sets app.audit_purge (see App\Support\AuditPurge). */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create or replace function audit_logs_append_only() returns trigger language plpgsql as $$
            begin
                if tg_op = 'DELETE' and current_setting('app.audit_purge', true) = 'on' then
                    return old;
                end if;
                raise exception 'audit_logs is append-only';
            end;
            $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            create or replace function audit_logs_append_only() returns trigger language plpgsql as $$
            begin
                raise exception 'audit_logs is append-only';
            end;
            $$;
        SQL);
    }
};
