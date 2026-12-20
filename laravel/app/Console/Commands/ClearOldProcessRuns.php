<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProcessRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearOldProcessRuns extends Command
{
    protected $signature = 'process-runs:clear {--days=10 : Количество дней}';

    protected $description = 'Удаление старых записей из process_runs';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('Количество дней должно быть больше нуля.');

            return self::FAILURE;
        }

        $deleted = DB::table(ProcessRun::TABLE_NAME)
            ->where(ProcessRun::CREATED_AT, '<', now()->subDays($days))
            ->delete();

        $this->info("Удалено старых записей process-runs: {$deleted}.");

        return self::SUCCESS;
    }
}
