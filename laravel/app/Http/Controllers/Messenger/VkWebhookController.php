<?php

namespace App\Http\Controllers\Messenger;

use App\Enums\MessengerPlatform;
use App\Services\Messengers\MessengerWebhookEventService;
use App\Services\Messengers\Vk\VkWebhookHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

readonly class VkWebhookController
{
    public function __construct(
        private VkWebhookHandler $handler,
        private MessengerWebhookEventService $eventService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $secret = (string) config('services.vk.secret_key');

        if ($secret !== '') {
            abort_unless(
                hash_equals($secret, (string) $request->input('secret', '')),
                403,
            );
        }

        if ($request->input('type') === 'confirmation') {
            $confirmationToken = (string) config('services.vk.confirmation_token');

            abort_if($confirmationToken === '', 500);

            return response($confirmationToken, 200)
                ->header('Content-Type', 'text/plain');
        }

        // Проверяем наличие ID события.
        $eventId = (string) $request->input('event_id', '');

        abort_if($eventId === '', 400);

        try {
            $processed = $this->eventService->process(
                MessengerPlatform::Vk->value,
                $eventId,
                fn () => $this->handler->handle($request->all()),
            );

            if (! $processed) {
                Log::info('Duplicate VK webhook event ignored', [
                    'event_id' => $eventId,
                ]);
            }
        } catch (Throwable $exception) {
            Log::error('VK webhook processing failed', [
                'event_id' => $eventId,
                'event_type' => $request->input('type'),
                'group_id' => $request->input('group_id'),
                'exception' => $exception,
            ]);

            return response('Internal Server Error', 500);
        }

        return response('ok', 200)
            ->header('Content-Type', 'text/plain');
    }
}
