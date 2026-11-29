<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messenger_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 32);
            $table->string('event_id', 128);
            $table->timestamps();

            $table->unique(
                ['platform', 'event_id'],
                'messenger_webhook_events_platform_event_id_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_webhook_events');
    }
};
