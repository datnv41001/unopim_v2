<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\UnoPimToEsService;

class SyncUnoPimToElastic extends Command
{
    protected $signature = 'sync:unopim-es {--dry}';
    protected $description = 'Đồng bộ dữ liệu products (DB) sang Elasticsearch (bulk-add)';

    public function handle(UnoPimToEsService $svc): int
    {
        $this->info('Start sync UnoPim(DB) -> ES...');

        try {
            $dry = (bool) $this->option('dry');
            $stats = $svc->runFromDB($dry);

            $this->line(sprintf(
                "Total=%d | Chunks=%d | Posted=%d | LastStatus=%s",
                $stats['total'] ?? -1,
                $stats['chunks'] ?? -1,
                $stats['posted_items'] ?? -1,
                $stats['last_status'] ?? 'null'
            ));
            if (!empty($stats['last_body'])) {
                $this->line("LastBody: " . substr($stats['last_body'], 0, 400));
            }

            $this->info('Done!');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            report($e);
            return self::FAILURE;
        }
    }
}
