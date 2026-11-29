<?php

namespace App\Services\Messengers;

use App\Enums\MessengerPlatform;
use Illuminate\Support\Facades\RateLimiter;

class MessengerRateLimiter
{
    // Ограничение на 10 входящих событий за минуту
    private const int MAX_ATTEMPTS = 10;

    private const int DECAY_SECONDS = 60;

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
        return 'messenger:messages:' . $platform->value . ':' . hash('sha256', $externalId);
    }
}
