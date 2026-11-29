<?php

namespace App\Services\Messengers\Telegram;

use App\Enums\MessengerPlatform;
use App\Services\Messengers\MessengerCommandHandler;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramWebhookHandler
{
    private const MessengerPlatform PLATFORM = MessengerPlatform::Telegram;

    public function __construct(
        private readonly TelegramService $telegram,
        private readonly MessengerCommandHandler $commandHandler,
    ) {}

    /**
     * Основной обработчик Telegram Update.
     */
    public function handle(array $update): void
    {
        if (isset($update['message'])) {
            if (is_array($update['message'])) {
                $this->handleMessage($update['message']);
            }

            return;
        }

        if (isset($update['callback_query'])) {
            if (is_array($update['callback_query'])) {
                $this->handleCallback($update['callback_query']);
            }
        }
    }

    /**
     * Обработка обычных сообщений.
     */
    private function handleMessage(array $message): void
    {
        $chat = $message['chat'] ?? null;
        $from = $message['from'] ?? null;

        if (! is_array($chat) || ! is_array($from)) {
            return;
        }

        if (($chat['type'] ?? null) !== 'private') {
            return;
        }

        // Не реагируем на сообщения от ботов.
        if ($from['is_bot'] ?? false) {
            return;
        }

        $telegramId = (string) ($from['id'] ?? '');
        $chatId = (string) ($chat['id'] ?? '');
        $text = trim((string) ($message['text'] ?? ''));

        if ($telegramId === '' || $chatId === '' || $text === '') {
            return;
        }

        $result = match (true) {
            preg_match('/^\/start(?:@\w+)?(?:\s|$)/iu', $text) === 1 => $this->commandHandler->start(
                platform: self::PLATFORM,
                externalId: $telegramId,
            ),

            preg_match('/^\/auth(?:@\w+)?(?:\s|$)/iu', $text) === 1 => $this->commandHandler->message(
                platform: self::PLATFORM,
                externalId: $telegramId,
                text: '/auth',
            ),

            default => $this->commandHandler->message(
                platform: self::PLATFORM,
                externalId: $telegramId,
                text: $text,
            ),
        };

        $this->sendResult($chatId, $result);
    }

    /**
     * Обработка нажатий Inline Keyboard.
     */
    private function handleCallback(array $callback): void
    {
        $interactionId = (string) ($callback['id'] ?? '');

        if ($interactionId === '') {
            return;
        }

        // Подтверждаем нажатие, чтобы Telegram убрал индикатор загрузки.
        try {
            $this->telegram->answerInteraction(
                interactionId: $interactionId,
            );
        } catch (Throwable $exception) {
            Log::warning('Unable to answer Telegram callback query', [
                'exception' => $exception->getMessage(),
            ]);
        }

        $message = $callback['message'] ?? null;
        $from = $callback['from'] ?? null;

        if (! is_array($message) || ! is_array($from)) {
            return;
        }

        $chat = $message['chat'] ?? null;

        if (! is_array($chat) || ($chat['type'] ?? null) !== 'private') {
            return;
        }

        $telegramId = (string) ($from['id'] ?? '');
        $chatId = (string) ($chat['id'] ?? '');
        $messageId = (string) ($message['message_id'] ?? '');
        $action = trim((string) ($callback['data'] ?? ''));

        if (
            $telegramId === ''
            || $chatId === ''
            || $messageId === ''
            || $action === ''
        ) {
            return;
        }

        $result = $this->commandHandler->callback(
            platform: self::PLATFORM,
            externalId: $telegramId,
            action: $action,
        );

        if ($result['edit'] ?? false) {
            $this->editResult(
                chatId: $chatId,
                messageId: $messageId,
                result: $result,
            );

            return;
        }

        $this->sendResult($chatId, $result);
    }

    /**
     * Отправить результат обработки.
     */
    private function sendResult(string $chatId, array $result): void
    {
        $text = $result['text'] ?? null;

        if (! is_string($text) || $text === '') {
            return;
        }

        $options = [];

        $keyboard = $this->getKeyboard($result['keyboard'] ?? null);

        if ($keyboard !== null) {
            $options['reply_markup'] = $keyboard;
        }

        $this->telegram->sendMessage(
            recipientId: $chatId,
            text: $text,
            options: $options,
        );
    }

    /**
     * Редактировать существующее сообщение.
     */
    private function editResult(
        string $chatId,
        string $messageId,
        array $result,
    ): void {
        $text = $result['text'] ?? null;

        if (! is_string($text) || $text === '') {
            return;
        }

        $keyboard = $this->getKeyboard($result['keyboard'] ?? null);

        $this->telegram->editMessage(
            recipientId: $chatId,
            messageId: $messageId,
            text: $text,
            options: [
                'reply_markup' => $keyboard ?? [
                    'inline_keyboard' => [],
                ],
            ],
        );
    }

    /**
     * Получить клавиатуру по её идентификатору.
     */
    private function getKeyboard(?string $name): ?array
    {
        return match ($name) {
            'main' => TelegramKeyboard::main(),
            'settings' => TelegramKeyboard::settings(),
            'back' => TelegramKeyboard::back(),
            'confirm_logout' => TelegramKeyboard::confirmLogout(),
            default => null,
        };
    }
}
