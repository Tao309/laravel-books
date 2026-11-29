<?php

namespace App\Services;

use App\Enums\MessengerPlatform;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ApiTokenService
{
    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function create(
        User $user,
        MessengerPlatform $platform,
        ?string $name = null,
        int $months = 1,
    ): array {
        $token = $this->generate();

        $apiToken = DB::transaction(function () use (
            $user,
            $platform,
            $name,
            $token,
            $months
        ) {
            // Блокируем пользователя, чтобы исключить
            // параллельное создание токенов одной платформы.
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            // Отзываем все предыдущие активные токены платформы.
            $user->apiTokens()
                ->where('platform', $platform->value)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);

            $apiToken = new ApiToken([
                'platform' => $platform,
                'name' => $name,
            ]);

            $apiToken->token_hash = $this->hash($token);
            $apiToken->token = $token;
            $apiToken->expires_at = now()->addMonths($months);

            $user->apiTokens()->save($apiToken);

            return $apiToken;
        }, 3);

        return [
            'model' => $apiToken,
            'token' => $token,
        ];
    }

    public function findValid(string $token): ?ApiToken
    {
        return $this->validTokenQuery($token)->first();
    }

    public function findValidForUpdate(string $token): ?ApiToken
    {
        return $this->validTokenQuery($token)
            ->lockForUpdate()
            ->first();
    }

    public function markAsUsed(ApiToken $token): void
    {
        $token->update([
            'last_used_at' => now(),
        ]);
    }

    private function validTokenQuery(string $token): Builder
    {
        return ApiToken::query()
            ->where('token_hash', $this->hash($token))
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }
}
