<?php

use App\Models\ProcessRun;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(ProcessRun::TABLE_NAME, function (Blueprint $table) {
            $table->dropPrimary();
            $table->text(ProcessRun::PARAM_COMMENT)->nullable();

            $table->primary([ProcessRun::PARAM_OPERATION, ProcessRun::PARAM_STATUS, Model::CREATED_AT]);
        });
    }

    public function down(): void
    {
        Schema::table(ProcessRun::TABLE_NAME, function (Blueprint $table) {
            $table->dropColumn(ProcessRun::PARAM_COMMENT);
            $table->dropPrimary();
            $table->primary(ProcessRun::PARAM_OPERATION);
        });
    }
};
