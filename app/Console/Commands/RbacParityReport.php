<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Authorization\LegacyAccessMapper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class RbacParityReport extends Command
{
    protected $signature = 'authz:parity-report {--output= : Optional JSON report path} {--limit=0 : Limit users, 0 for all}';

    protected $description = 'Read-only parity report between legacy access fields and RBAC role assignments.';

    public function handle(): int
    {
        $report = [
            'generated_at' => now()->toIso8601String(),
            'rbac_tables_ready' => Schema::hasTable('roles') && Schema::hasTable('role_user'),
            'summary' => ['users' => 0, 'matched' => 0, 'missing_rbac' => 0, 'mismatch' => 0],
            'mismatches' => [],
        ];

        $limit = (int) $this->option('limit');
        $query = User::query()->orderBy('id');
        if ($limit > 0) {
            $query->limit($limit);
        }

        $query->chunkById(100, function ($users) use (&$report): void {
            foreach ($users as $user) {
                $report['summary']['users']++;
                $expected = LegacyAccessMapper::roleSlugsFor($user);
                sort($expected);

                $actual = [];
                if (Schema::hasTable('role_user') && Schema::hasTable('roles')) {
                    $actual = $user->rbacRoles()->pluck('slug')->all();
                }
                $actual = array_values(array_unique($actual));
                sort($actual);

                $entry = [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'legacy_role' => $user->role,
                    'access_modules' => $user->access_modules,
                    'can_verify_reports' => (bool) $user->can_verify_reports,
                    'expected_rbac' => $expected,
                    'actual_rbac' => $actual,
                ];

                if ($actual === []) {
                    $report['summary']['missing_rbac']++;
                    $report['mismatches'][] = $entry + ['type' => 'missing_rbac'];
                    continue;
                }

                if ($expected !== $actual) {
                    $report['summary']['mismatch']++;
                    $report['mismatches'][] = $entry + ['type' => 'mismatch'];
                    continue;
                }

                $report['summary']['matched']++;
            }
        });

        $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $output = $this->option('output');
        if (is_string($output) && $output !== '') {
            file_put_contents($output, $json);
            $this->info("Report written: {$output}");
        }

        $this->line(json_encode($report['summary'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info('Parity report complete (read-only).');

        return self::SUCCESS;
    }
}
