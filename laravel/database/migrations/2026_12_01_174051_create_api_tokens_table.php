<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('platform', 32);
            $table->string('bot_key', 100);

            $table->string('token_hash', 64)->unique();

            $table->text('token');

            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->index(
                ['user_id', 'bot_key', 'platform'],
                'api_tokens_user_bot_platform_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
    }
};
