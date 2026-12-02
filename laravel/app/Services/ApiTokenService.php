<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tao309\MessengerBot\Enums\MessengerPlatform;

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
        string $botKey,
        ?string $name = null,
        int $months = 1,
    ): array {
        if ($months < 1) {
            throw new InvalidArgumentException(
                'Token lifetime must be at least one month.',
            );
        }

        $token = $this->generate();

        $apiToken = DB::transaction(function () use (
            $user,
            $platform,
            $name,
            $token,
            $months,
            $botKey,
        ) {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $user->apiTokens()
                ->where('platform', $platform->value)
                ->where('bot_key', $botKey)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);

            $apiToken = new ApiToken([
                'platform' => $platform,
                'bot_key' => $botKey,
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

    public function findValid(
        string $token,
        string $botKey,
        MessengerPlatform $platform,
    ): ?ApiToken {
        return $this->validTokenQuery($token, $botKey, $platform)->first();
    }

    public function findValidForUpdate(
        string $token,
        string $botKey,
        MessengerPlatform $platform,
    ): ?ApiToken {
        return $this->validTokenQuery($token, $botKey, $platform)
            ->lockForUpdate()
            ->first();
    }

    public function markAsUsed(ApiToken $token): void
    {
        $token->update([
            'last_used_at' => now(),
        ]);
    }

    private function validTokenQuery(
        string $token,
        string $botKey,
        MessengerPlatform $platform,
    ): Builder {
        return ApiToken::query()
            ->where('token_hash', $this->hash($token))
            ->where('bot_key', $botKey)
            ->where('platform', $platform->value)
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }
}
