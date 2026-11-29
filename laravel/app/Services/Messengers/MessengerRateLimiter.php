<?php

namespace App\Services\Messengers;

use App\Enums\MessengerPlatform;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class MessengerRateLimiter
{
    // Ограничение на 10 входящих событий за минуту.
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

    public function shouldNotify(
        MessengerPlatform $platform,
        string $externalId,
    ): bool {
        $decaySeconds = max(
            1,
            $this->availableIn($platform, $externalId),
        );

        return Cache::add(
            $this->notificationKey($platform, $externalId),
            true,
            $decaySeconds,
        );
    }

    public function clear(
        MessengerPlatform $platform,
        string $externalId,
    ): void {
        RateLimiter::clear(
            $this->key($platform, $externalId),
        );

        Cache::forget(
            $this->notificationKey($platform, $externalId),
        );
    }

    private function notificationKey(
        MessengerPlatform $platform,
        string $externalId,
    ): string {
        return 'messenger:rate-limit-notified:'
            . $platform->value . ':'
            . hash('sha256', $externalId);
    }

    private function key(
        MessengerPlatform $platform,
        string $externalId,
    ): string {
        return 'messenger:messages:'
            . $platform->value . ':'
            . hash('sha256', $externalId);
    }
}
