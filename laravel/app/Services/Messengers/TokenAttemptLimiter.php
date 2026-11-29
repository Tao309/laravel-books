<?php

namespace App\Services\Messengers;

use Illuminate\Support\Facades\RateLimiter;

class TokenAttemptLimiter
{
    // Ограничение на 3 неудачных попытки авторизации за час
    private const int MAX_ATTEMPTS = 3;

    private const int DECAY_SECONDS = 3600;

    public function tooManyAttempts(string $platform, string $externalId): bool
    {
        return RateLimiter::tooManyAttempts(
            $this->key($platform, $externalId),
            self::MAX_ATTEMPTS,
        );
    }

    public function hit(string $platform, string $externalId): void
    {
        RateLimiter::hit(
            $this->key($platform, $externalId),
            self::DECAY_SECONDS,
        );
    }

    public function clear(string $platform, string $externalId): void
    {
        RateLimiter::clear($this->key($platform, $externalId));
    }

    public function availableIn(string $platform, string $externalId): int
    {
        return RateLimiter::availableIn(
            $this->key($platform, $externalId),
        );
    }

    private function key(string $platform, string $externalId): string
    {
        return 'messenger:token-auth:' . $platform . ':' . hash('sha256', $externalId);
    }
}
