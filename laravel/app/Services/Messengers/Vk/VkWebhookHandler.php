<?php

namespace App\Services\Messengers\Vk;

use App\Enums\MessengerPlatform;
use App\Services\Messengers\MessengerCommandHandler;
use Illuminate\Support\Facades\Log;
use Throwable;

readonly class VkWebhookHandler
{
    private const MessengerPlatform PLATFORM = MessengerPlatform::Vk;

    public function __construct(
        private MessengerCommandHandler $commandHandler,
        private VkApiClient $api,
        private VkKeyboard $keyboard,
    ) {}

    public function handle(array $payload): void
    {
        if (($payload['type'] ?? null) !== 'message_new') {
            return;
        }

        $message = $payload['object']['message'] ?? null;

        if (! is_array($message)) {
            return;
        }

        $externalId = (string) ($message['from_id'] ?? '');
        $peerId = (string) ($message['peer_id'] ?? '');
        $text = trim((string) ($message['text'] ?? ''));

        if ($externalId === '' || $peerId === '') {
            return;
        }

        $normalizedText = mb_strtolower($text);

        if ($normalizedText === 'начать') {
            $normalizedText = '/start';
        }

        $response = match ($normalizedText) {
            '/start' => $this->commandHandler->start(
                self::PLATFORM,
                $externalId,
            ),

            'профиль' => $this->commandHandler->callback(
                self::PLATFORM,
                $externalId,
                'profile',
            ),

            'товары' => $this->commandHandler->callback(
                self::PLATFORM,
                $externalId,
                'products',
            ),

            'статистика' => $this->commandHandler->callback(
                self::PLATFORM,
                $externalId,
                'statistics',
            ),

            'настройки' => $this->commandHandler->callback(
                self::PLATFORM,
                $externalId,
                'settings',
            ),

            'назад' => $this->commandHandler->isAwaitingToken(
                self::PLATFORM,
                $externalId,
            )
                ? $this->commandHandler->callback(
                    self::PLATFORM,
                    $externalId,
                    'cancel_auth',
                )
                : $this->commandHandler->callback(
                    self::PLATFORM,
                    $externalId,
                    'main',
                ),

            'сменить api-токен' => $this->commandHandler->message(
                self::PLATFORM,
                $externalId,
                '/auth',
            ),

            'отвязать аккаунт' => $this->commandHandler->callback(
                self::PLATFORM,
                $externalId,
                'logout',
            ),

            'да, отвязать' => $this->commandHandler->callback(
                self::PLATFORM,
                $externalId,
                'confirm_logout',
            ),

            'отмена' => $this->commandHandler->callback(
                self::PLATFORM,
                $externalId,
                'cancel_logout',
            ),

            default => $this->commandHandler->message(
                self::PLATFORM,
                $externalId,
                $text,
                $this->commandHandler->isAwaitingToken(
                    self::PLATFORM,
                    $externalId,
                )
                    ? $this->getProfile($externalId)
                    : [],
            ),
        };

        $this->sendResponse($peerId, $response);
    }

    private function sendResponse(string $peerId, array $response): void
    {
        $text = $response['text'] ?? null;

        if (! is_string($text) || $text === '') {
            return;
        }

        $keyboard = null;

        if (! ($response['keep_keyboard'] ?? false)) {
            $keyboard = match ($response['keyboard'] ?? null) {
                'main' => $this->keyboard->main(),
                'back' => $this->keyboard->back(),
                'settings' => $this->keyboard->settings(),
                'confirm_logout' => $this->keyboard->confirmLogout(),
                'auth' => $this->keyboard->auth(),
                default => [
                    'buttons' => [],
                ],
            };
        }

        $this->api->sendMessage(
            peerId: $peerId,
            message: $text,
            keyboard: $keyboard,
        );
    }

    private function getProfile(string $externalId): array
    {
        try {
            $profile = $this->api->getUser($externalId);

            return [
                'username' => $profile['screen_name'] ?? null,
                'first_name' => $profile['first_name'] ?? null,
            ];
        } catch (Throwable $exception) {
            Log::warning('Unable to retrieve VK user profile', [
                'exception' => $exception->getMessage(),
            ]);

            return [];
        }
    }
}
