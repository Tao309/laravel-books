<?php

namespace App\Services\Messengers;

use App\Exceptions\InvalidApiTokenException;
use App\Exceptions\MessengerAccountAlreadyLinkedException;
use App\Models\MessengerAccount;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tao309\MessengerBot\Enums\MessengerPlatform;

readonly class MessengerAuthService
{
    public function __construct(
        private ApiTokenService $apiTokenService,
    ) {}

    public function authorize(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $inputToken,
        array $profile = [],
    ): MessengerAccount {
        // Предварительно определяем владельца токена.
        // Этой проверки недостаточно для авторизации:
        // токен будет повторно проверен внутри транзакции.
        $apiToken = $this->apiTokenService->findValid(
            $inputToken,
            $botKey,
            $platform
        );

        if (! $apiToken || $apiToken->platform !== $platform) {
            throw new InvalidApiTokenException;
        }

        try {
            return DB::transaction(function () use (
                $apiToken,
                $platform,
                $externalId,
                $inputToken,
                $profile,
                $botKey
            ) {
                // Сначала блокируем пользователя.
                // Это также согласует порядок блокировок
                // с операциями создания и отзыва токенов.
                $user = User::query()
                    ->lockForUpdate()
                    ->findOrFail($apiToken->user_id);

                // Повторно проверяем токен уже внутри транзакции.
                $apiToken = $this->apiTokenService->findValidForUpdate(
                    $inputToken,
                    $botKey,
                    $platform
                );

                if (
                    ! $apiToken
                    || $apiToken->platform !== $platform
                    || (int) $apiToken->user_id !== (int) $user->id
                ) {
                    throw new InvalidApiTokenException;
                }

                // Проверяем, не занят ли аккаунт другим пользователем.
                $existingAccount = MessengerAccount::query()
                    ->where('platform', $platform)
                    ->where('bot_key', $botKey)
                    ->where('external_id', $externalId)
                    ->first();

                if ($existingAccount) {
                    if (
                        (int) $existingAccount->user_id !== (int) $user->id
                    ) {
                        throw new MessengerAccountAlreadyLinkedException;
                    }

                    $existingAccount->update([
                        'api_token_id' => $apiToken->id,
                        'username' => $profile['username']
                            ?? $existingAccount->username,
                        'first_name' => $profile['first_name']
                            ?? $existingAccount->first_name,
                    ]);

                    $this->apiTokenService->markAsUsed($apiToken);

                    return $existingAccount;
                }

                // Проверяем, не подключён ли другой аккаунт этой платформы.
                $userAccount = MessengerAccount::query()
                    ->where('user_id', $user->id)
                    ->where('bot_key', $botKey)
                    ->where('platform', $platform)
                    ->first();

                if ($userAccount) {
                    throw new MessengerAccountAlreadyLinkedException;
                }

                $account = MessengerAccount::create([
                    'user_id' => $user->id,
                    'api_token_id' => $apiToken->id,
                    'platform' => $platform,
                    'bot_key' => $botKey,
                    'external_id' => $externalId,
                    'username' => $profile['username'] ?? null,
                    'first_name' => $profile['first_name'] ?? null,
                    'linked_at' => now(),
                ]);

                $this->apiTokenService->markAsUsed($apiToken);

                return $account;
            }, 3);
        } catch (QueryException $exception) {
            if ($this->isMessengerAccountUniqueViolation($exception)) {
                throw new MessengerAccountAlreadyLinkedException(
                    previous: $exception,
                );
            }

            throw $exception;
        }
    }

    public function logout(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        return (bool) MessengerAccount::query()
            ->where('platform', $platform)
            ->where('bot_key', $botKey)
            ->where('external_id', $externalId)
            ->delete();
    }

    private function isMessengerAccountUniqueViolation(
        QueryException $exception,
    ): bool {
        $message = $exception->getMessage();

        $constraints = [
            'messenger_accounts_bot_platform_external_unique',
            'messenger_accounts_user_bot_platform_unique',
        ];

        $isUniqueViolation = match ((string) $exception->getCode()) {
            // MySQL
            '23000' => (int) ($exception->errorInfo[1] ?? 0) === 1062,

            // PostgreSQL
            '23505' => true,

            default => false,
        };

        if (! $isUniqueViolation) {
            return false;
        }

        foreach ($constraints as $constraint) {
            if (str_contains($message, $constraint)) {
                return true;
            }
        }

        return false;
    }

    public function isValidToken(
        MessengerPlatform $platform,
        string $botKey,
        string $inputToken,
    ): bool {
        $apiToken = $this->apiTokenService->findValid(
            $inputToken,
            $botKey,
            $platform
        );

        return $apiToken !== null
            && $apiToken->platform === $platform;
    }
}
