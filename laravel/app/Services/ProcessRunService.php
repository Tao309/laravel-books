<?php

namespace App\Services;

use App\Enums\ProcessRunOperation;
use App\Enums\ProcessRunStatus;
use App\Models\ProcessRun;
use Illuminate\Support\Facades\DB;

class ProcessRunService
{
    public function start(ProcessRunOperation $operation): bool
    {
        return DB::transaction(fn () => DB::table(ProcessRun::TABLE_NAME)->insertOrIgnore([
            ProcessRun::PARAM_OPERATION => $operation->value,
        ]) > 0
        );
    }

    public function isRunning(ProcessRunOperation $operation): bool
    {
        return DB::table(ProcessRun::TABLE_NAME)
            ->where(ProcessRun::PARAM_OPERATION, $operation->value)
            ->where(ProcessRun::PARAM_STATUS, ProcessRunStatus::Processing->value)
            ->exists();
    }

    public function fail(ProcessRunOperation $operation): void
    {
        DB::table(ProcessRun::TABLE_NAME)
            ->where(ProcessRun::PARAM_OPERATION, $operation->value)
            ->delete();
    }

    public function complete(ProcessRunOperation $operation): void
    {
        DB::table(ProcessRun::TABLE_NAME)
            ->where(ProcessRun::PARAM_OPERATION, $operation->value)
            ->delete();
    }
}
