<?php

namespace App\Services\Messengers;

use App\Enums\MessengerPlatform;
use Illuminate\Support\Facades\RateLimiter;

class TokenAttemptLimiter
{
    // Ограничение на 3 неудачные попытки авторизации за час.
    private const int MAX_ATTEMPTS = 3;

    private const int DECAY_SECONDS = 3600;

    public function tooManyAttempts(
        MessengerPlatform $platform,
        string $externalId,
    ): bool {
        return RateLimiter::tooManyAttempts(
            $this->key($platform, $externalId),
            self::MAX_ATTEMPTS,
        );
    }

    public function hit(
        MessengerPlatform $platform,
        string $externalId,
    ): void {
        RateLimiter::hit(
            $this->key($platform, $externalId),
            self::DECAY_SECONDS,
        );
    }

    public function clear(
        MessengerPlatform $platform,
        string $externalId,
    ): void {
        RateLimiter::clear(
            $this->key($platform, $externalId),
        );
    }

    public function availableIn(
        MessengerPlatform $platform,
        string $externalId,
    ): int {
        return RateLimiter::availableIn(
            $this->key($platform, $externalId),
        );
    }

    private function key(
        MessengerPlatform $platform,
        string $externalId,
    ): string {
        return 'messenger:token-auth:'
            . $platform->value . ':'
            . hash('sha256', $externalId);
    }
}
