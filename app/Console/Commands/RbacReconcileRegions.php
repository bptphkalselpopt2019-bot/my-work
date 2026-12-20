<?php

namespace App\Console\Commands;

use App\Models\Region;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RbacReconcileRegions extends Command
{
    protected $signature = 'authz:reconcile-user-regions {--output= : Optional JSON report path}';

    protected $description = 'Read-only reconciliation of users.kabupaten/kecamatan/desa text to regions. No DB writes, no region creation.';

    public function handle(): int
    {
        $report = ['matched' => [], 'ambiguous' => [], 'unmatched' => [], 'empty' => []];

        User::query()->orderBy('id')->chunkById(100, function ($users) use (&$report): void {
            foreach ($users as $user) {
                $text = [
                    'kabupaten' => $user->kabupaten,
                    'kecamatan' => $user->kecamatan,
                    'desa' => $user->desa,
                ];
                if (! array_filter($text)) {
                    $report['empty'][] = ['user_id' => $user->id, 'email' => $user->email];
                    continue;
                }

                $candidates = $this->matchRegions($text);
                $entry = ['user_id' => $user->id, 'email' => $user->email, 'text' => $text, 'candidates' => $candidates];
                if (count($candidates) === 1) {
                    $report['matched'][] = $entry;
                } elseif (count($candidates) > 1) {
                    $report['ambiguous'][] = $entry;
                } else {
                    $report['unmatched'][] = $entry;
                }
            }
        });

        $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $output = $this->option('output');
        if (is_string($output) && $output !== '') {
            file_put_contents($output, $json);
            $this->info("Report written: {$output}");
        } else {
            $this->line($json);
        }

        $this->info(sprintf('matched=%d ambiguous=%d unmatched=%d empty=%d', count($report['matched']), count($report['ambiguous']), count($report['unmatched']), count($report['empty'])));
        return self::SUCCESS;
    }

    /** @return array<int, array<string, mixed>> */
    private function matchRegions(array $text): array
    {
        $normalize = static fn (?string $v): string => Str::of((string) $v)->lower()->replace(['kabupaten', 'kab.', 'kota', 'kecamatan', 'kec.', 'desa', 'kelurahan', 'kel.'], '')->squish()->toString();
        $targets = array_filter([
            'kabupaten' => $normalize($text['kabupaten'] ?? null),
            'kecamatan' => $normalize($text['kecamatan'] ?? null),
            'desa' => $normalize($text['desa'] ?? null),
        ]);

        if ($targets === []) {
            return [];
        }

        $query = Region::query()->where('is_active', true);
        $query->where(function ($q) use ($targets): void {
            foreach ($targets as $level => $name) {
                $q->orWhere(function ($qq) use ($level, $name): void {
                    $qq->where('level', $level)->whereRaw('LOWER(name) = ?', [$name]);
                });
            }
        });

        return $query->limit(20)->get(['id', 'level', 'name', 'parent_id'])->map(fn (Region $r) => $r->only(['id', 'level', 'name', 'parent_id']))->all();
    }
}
