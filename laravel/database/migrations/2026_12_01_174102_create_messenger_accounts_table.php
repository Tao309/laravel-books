<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messenger_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->foreignId('api_token_id')
                ->nullable()
                ->constrained('api_tokens')
                ->nullOnDelete();

            $table->string('platform', 32)->comment('telegram, max, vk');

            $table->string('external_id', 100)
                ->comment('Внешний ID пользователя в мессенджере');

            $table->string('bot_key', 100);

            $table->string('username')->nullable();
            $table->string('first_name')->nullable();

            $table->timestamp('linked_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['bot_key', 'platform', 'external_id'],
                'messenger_accounts_bot_platform_external_unique',
            );

            $table->unique(
                ['user_id', 'bot_key', 'platform'],
                'messenger_accounts_user_bot_platform_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_accounts');
    }
};
