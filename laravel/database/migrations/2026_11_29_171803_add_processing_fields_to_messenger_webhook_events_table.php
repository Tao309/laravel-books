<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messenger_webhook_events', function (Blueprint $table) {
            $table->string('status', 20)->default('processing');

            $table->timestamp('locked_at')->nullable();

            $table->timestamp('processed_at')->nullable();

            $table->unsignedInteger('attempts')->default(1);

            $table->uuid('lock_token')->nullable();

            $table->text('last_error')->nullable();

            $table->index(
                ['status', 'locked_at'],
                'messenger_webhook_events_status_locked_at_index',
            );
        });

        DB::table('messenger_webhook_events')
            ->where('status', 'processing')
            ->whereNull('locked_at')
            ->update([
                'status' => 'processed',
                'processed_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('messenger_webhook_events', function (Blueprint $table) {
            $table->dropIndex(
                'messenger_webhook_events_status_locked_at_index',
            );

            $table->dropColumn([
                'status',
                'locked_at',
                'processed_at',
                'attempts',
                'lock_token',
                'last_error',
            ]);
        });
    }
};
