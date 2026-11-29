<?php

namespace App\Http\Controllers\Messenger;

use App\Enums\MessengerPlatform;
use App\Http\Controllers\Controller;
use App\Services\Messengers\MessengerWebhookEventService;
use App\Services\Messengers\Telegram\TelegramWebhookHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __construct(
        private readonly TelegramWebhookHandler $handler,
        private readonly MessengerWebhookEventService $eventService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config(
            'services.telegram.webhook_secret'
        );

        $receivedSecret = (string) $request->header(
            'X-Telegram-Bot-Api-Secret-Token'
        );

        abort_if(
            $secret === '' || ! hash_equals($secret, $receivedSecret),
            403
        );

        $updateId = $request->input('update_id');

        abort_if(
            ! is_int($updateId) || $updateId < 0,
            400
        );

        try {
            $processed = $this->eventService->process(
                MessengerPlatform::Telegram->value,
                (string) $updateId,
                fn () => $this->handler->handle($request->all()),
            );

            if (! $processed) {
                Log::info('Duplicate Telegram webhook update ignored', [
                    'update_id' => $updateId,
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('Telegram webhook processing failed', [
                'update_id' => $updateId,
                'exception' => $exception,
            ]);

            return response()->json([
                'ok' => false,
            ], 500);
        }

        return response()->json([
            'ok' => true,
        ]);
    }
}
