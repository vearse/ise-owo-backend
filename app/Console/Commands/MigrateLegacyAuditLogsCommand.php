<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MigrateLegacyAuditLogsCommand extends Command
{
    protected $signature = 'audit:migrate-legacy {--dry-run : Report counts without writing}';

    protected $description = 'Backfill audit_logs from user_activity_logs and activity_log tables';

    public function handle(): int
    {
        if (! Schema::hasTable('audit_logs')) {
            $this->error('audit_logs table does not exist. Run migrations first.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $userCount = 0;
        $activityCount = 0;

        if (Schema::hasTable('user_activity_logs')) {
            $userCount = DB::table('user_activity_logs')->count();
            $this->info("Found {$userCount} rows in user_activity_logs");

            if (! $dryRun) {
                DB::table('user_activity_logs')->orderBy('id')->chunk(500, function ($rows) use (&$userCount): void {
                    foreach ($rows as $row) {
                        AuditLog::query()->create([
                            'actor_type' => User::class,
                            'actor_id' => $row->user_id,
                            'action' => $row->action,
                            'auditable_type' => $row->subject_type,
                            'auditable_id' => $row->subject_id,
                            'metadata' => $row->metadata !== null ? json_decode((string) $row->metadata, true) : null,
                            'created_at' => $row->created_at,
                        ]);
                    }
                });
            }
        }

        if (Schema::hasTable('activity_log')) {
            $activityCount = DB::table('activity_log')->count();
            $this->info("Found {$activityCount} rows in activity_log");

            if (! $dryRun) {
                DB::table('activity_log')->orderBy('id')->chunk(500, function ($rows): void {
                    foreach ($rows as $row) {
                        $metadata = $row->properties !== null ? json_decode((string) $row->properties, true) : null;
                        $attributeChanges = $row->attribute_changes !== null
                            ? json_decode((string) $row->attribute_changes, true)
                            : null;

                        AuditLog::query()->create([
                            'actor_type' => $row->causer_type,
                            'actor_id' => $row->causer_id,
                            'action' => $row->description ?? $row->event ?? 'unknown',
                            'auditable_type' => $row->subject_type,
                            'auditable_id' => $row->subject_id,
                            'old_values' => is_array($attributeChanges) ? ($attributeChanges['old'] ?? null) : null,
                            'new_values' => is_array($attributeChanges) ? ($attributeChanges['new'] ?? null) : null,
                            'metadata' => $metadata,
                            'created_at' => $row->created_at,
                        ]);
                    }
                });
            }
        }

        if ($dryRun) {
            $this->warn('Dry run — no rows written.');
        } else {
            $total = AuditLog::query()->count();
            $this->info("audit_logs now contains {$total} rows.");
        }

        return self::SUCCESS;
    }
}
