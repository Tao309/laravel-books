<?php

namespace App\Services\Messengers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class MessengerWebhookEventService
{
    private const int LOCK_TIMEOUT_MINUTES = 10;

    public function process(
        string $platform,
        string $eventId,
        callable $callback,
    ): bool {
        $lockToken = (string) Str::uuid();
        $now = now();

        // Пытаемся зарегистрировать новое событие.
        $inserted = DB::table('messenger_webhook_events')
            ->insertOrIgnore([
                'platform' => $platform,
                'event_id' => $eventId,
                'status' => 'processing',
                'locked_at' => $now,
                'lock_token' => $lockToken,
                'attempts' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        if ($inserted === 0) {
            // Событие уже существует.
            // Пробуем повторно получить право на обработку.
            $claimed = DB::table('messenger_webhook_events')
                ->where('platform', $platform)
                ->where('event_id', $eventId)
                ->where(function ($query) {
                    $query->where('status', 'failed')
                        ->orWhere(function ($query) {
                            $query->where('status', 'processing')
                                ->where(
                                    'locked_at',
                                    '<=',
                                    now()->subMinutes(self::LOCK_TIMEOUT_MINUTES),
                                );
                        });
                })
                ->update([
                    'status' => 'processing',
                    'locked_at' => $now,
                    'lock_token' => $lockToken,
                    'attempts' => DB::raw('attempts + 1'),
                    'last_error' => null,
                    'updated_at' => $now,
                ]);

            if ($claimed === 0) {
                // Событие уже обработано или обрабатывается другим процессом.
                return false;
            }
        }

        try {
            $callback();

            DB::table('messenger_webhook_events')
                ->where('platform', $platform)
                ->where('event_id', $eventId)
                ->where('lock_token', $lockToken)
                ->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'locked_at' => null,
                    'lock_token' => null,
                    'last_error' => null,
                    'updated_at' => now(),
                ]);

            return true;
        } catch (Throwable $exception) {
            DB::table('messenger_webhook_events')
                ->where('platform', $platform)
                ->where('event_id', $eventId)
                ->where('lock_token', $lockToken)
                ->update([
                    'status' => 'failed',
                    'locked_at' => null,
                    'lock_token' => null,
                    'last_error' => mb_substr(
                        $exception::class,
                        0,
                        1000,
                    ),
                    'updated_at' => now(),
                ]);

            throw $exception;
        }
    }
}
