<?php

namespace App\Services\Messengers\Vk;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class VkApiClient
{
    private const string API_URL = 'https://api.vk.com/method/';

    private const string API_VERSION = '5.199';

    private const int TIMEOUT = 10;

    private const int CONNECT_TIMEOUT = 3;

    public function sendMessage(
        string $peerId,
        string $message,
        ?array $keyboard = null,
    ): void {
        $params = [
            'peer_id' => $peerId,
            'random_id' => random_int(1, 2147483647),
            'message' => $message,
        ];

        if ($keyboard !== null) {
            $params['keyboard'] = json_encode(
                $keyboard,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        }

        $response = $this->request('messages.send', $params);

        if (! isset($response['response'])) {
            throw new RuntimeException(
                'VK API returned an invalid messages.send response.'
            );
        }
    }

    public function getUser(string $userId): array
    {
        $response = $this->request('users.get', [
            'user_ids' => $userId,
            'fields' => 'screen_name',
        ]);

        $user = $response['response'][0] ?? null;

        if (! is_array($user)) {
            throw new RuntimeException(
                'VK API returned an invalid users.get response.'
            );
        }

        return $user;
    }

    private function request(string $method, array $params = []): array
    {
        $token = (string) config('services.vk.token');

        if ($token === '') {
            throw new RuntimeException('VK API access token is not configured.');
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(self::TIMEOUT)
                ->connectTimeout(self::CONNECT_TIMEOUT)
                ->post(self::API_URL . $method, [
                    ...$params,
                    'access_token' => $token,
                    'v' => self::API_VERSION,
                ])
                ->throw();

            $data = $response->json();

            if (! is_array($data)) {
                throw new RuntimeException(
                    'VK API returned an invalid JSON response.'
                );
            }

            if (isset($data['error'])) {
                $error = $data['error'];

                Log::warning('VK API error', [
                    'method' => $method,
                    'error_code' => $error['error_code'] ?? null,
                    'error_msg' => $error['error_msg'] ?? null,
                ]);

                throw new RuntimeException(
                    sprintf(
                        'VK API error %s: %s',
                        $error['error_code'] ?? 'unknown',
                        $error['error_msg'] ?? 'Unknown error',
                    )
                );
            }

            return $data;
        } catch (ConnectionException|RequestException $exception) {
            Log::error('VK API HTTP request failed', [
                'method' => $method,
                'exception' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
