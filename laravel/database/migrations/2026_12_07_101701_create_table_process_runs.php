<?php

use App\Enums\ProcessRunStatus;
use App\Models\ProcessRun;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(ProcessRun::TABLE_NAME, function (Blueprint $table) {
            $table->string(ProcessRun::PARAM_OPERATION)->primary();
            $table->string(ProcessRun::PARAM_STATUS)->default(ProcessRunStatus::Pending->value);
            $table->dateTime(Model::CREATED_AT)->useCurrent();
            $table->dateTime(Model::UPDATED_AT)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(ProcessRun::TABLE_NAME);
    }
};
