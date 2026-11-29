<?php

namespace App\Services\Messengers\Telegram;

use App\Contracts\MessengerInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TelegramService implements MessengerInterface
{
    private readonly string $apiUrl;

    private const int TIMEOUT = 10;

    private const int CONNECT_TIMEOUT = 3;

    public function __construct()
    {
        $token = (string) config('services.telegram.token');

        if ($token === '') {
            throw new RuntimeException(
                'Telegram API token is not configured.'
            );
        }

        $this->apiUrl = "https://api.telegram.org/bot{$token}";
    }

    public function sendMessage(
        string $recipientId,
        string $text,
        array $options = [],
    ): array {
        return $this->request('sendMessage', [
            'chat_id' => $recipientId,
            'text' => $text,
            ...$options,
        ]);
    }

    public function editMessage(
        string $recipientId,
        string $messageId,
        string $text,
        array $options = [],
    ): array {
        return $this->request('editMessageText', [
            'chat_id' => $recipientId,
            'message_id' => $messageId,
            'text' => $text,
            ...$options,
        ]);
    }

    public function answerInteraction(
        string $interactionId,
        ?string $text = null,
        bool $alert = false,
    ): void {
        $params = [
            'callback_query_id' => $interactionId,
            'show_alert' => $alert,
        ];

        if ($text !== null) {
            $params['text'] = $text;
        }

        $this->request('answerCallbackQuery', $params);
    }

    private function request(
        string $method,
        array $params = [],
    ): array {
        try {
            $response = Http::acceptJson()
                ->timeout(self::TIMEOUT)
                ->connectTimeout(self::CONNECT_TIMEOUT)
                ->post("{$this->apiUrl}/{$method}", $params)
                ->throw();

            $result = $response->json();

            if (! is_array($result)) {
                throw new RuntimeException(
                    'Telegram API returned an invalid JSON response.'
                );
            }

            if (! ($result['ok'] ?? false)) {
                throw new RuntimeException(
                    $result['description'] ?? 'Telegram API error.'
                );
            }

            return $result;
        } catch (ConnectionException|RequestException $exception) {
            Log::error('Telegram API request failed', [
                'method' => $method,
                'exception' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
