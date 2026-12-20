<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\Authorization\LegacyAccessMapper;
use App\Support\Authorization\RoleCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RbacBackfill extends Command
{
    protected $signature = 'authz:backfill-user-access {--apply : Persist changes. Default is dry-run} {--only-matched : Reserved for scope backfill compatibility}';

    protected $description = 'Dry-run/apply conservative legacy user->RBAC role mapping. No fake data, no POPT/Penyuluh guessing.';

    public function handle(): int
    {
        if (! Schema::hasTable('role_user') || ! Schema::hasTable('roles')) {
            $this->error('RBAC tables not ready. Run migrations first.');
            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $summary = ['users' => 0, 'assignments' => 0, 'skipped' => 0];

        User::query()->orderBy('id')->chunkById(100, function ($users) use ($apply, &$summary): void {
            foreach ($users as $user) {
                $summary['users']++;
                $slugs = LegacyAccessMapper::roleSlugsFor($user);
                $roles = Role::query()->whereIn('slug', $slugs)->get();
                if ($roles->isEmpty()) {
                    $summary['skipped']++;
                    continue;
                }

                foreach ($roles as $role) {
                    $exists = DB::table('role_user')->where('user_id', $user->id)->where('role_id', $role->id)->exists();
                    if ($exists) {
                        continue;
                    }
                    $summary['assignments']++;
                    $this->line(($apply ? 'APPLY' : 'DRY-RUN').": user#{$user->id} {$user->email} -> {$role->slug}");
                    if ($apply) {
                        DB::table('role_user')->insert([
                            'user_id' => $user->id,
                            'role_id' => $role->id,
                            'assigned_by' => null,
                            'assigned_at' => now(),
                            'is_primary' => $role->slug === RoleCatalog::SUPER_ADMIN || $role->slug === $user->role,
                            'notes' => 'Phase 3A conservative legacy backfill',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        });

        $this->info(json_encode($summary, JSON_PRETTY_PRINT));
        if (! $apply) {
            $this->warn('Dry-run only. Re-run with --apply after review.');
        }

        return self::SUCCESS;
    }
}
