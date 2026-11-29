<?php

namespace App\Services;

use App\Enums\MessengerPlatform;
use App\Exceptions\InvalidApiTokenException;
use App\Exceptions\MessengerAccountAlreadyLinkedException;
use App\Models\MessengerAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

readonly class MessengerAuthService
{
    public function __construct(
        private ApiTokenService $apiTokenService,
    ) {}

    public function authorize(
        MessengerPlatform $platform,
        string $externalId,
        string $inputToken,
        array $profile = [],
    ): MessengerAccount {
        // Предварительно определяем владельца токена.
        // Этой проверки недостаточно для авторизации:
        // токен будет повторно проверен внутри транзакции.
        $apiToken = $this->apiTokenService->findValid($inputToken);

        if (! $apiToken || $apiToken->platform !== $platform) {
            throw new InvalidApiTokenException;
        }

        return DB::transaction(function () use (
            $apiToken,
            $platform,
            $externalId,
            $inputToken,
            $profile,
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
            );

            if (
                ! $apiToken
                || $apiToken->platform !== $platform
                || $apiToken->user_id !== $user->id
            ) {
                throw new InvalidApiTokenException;
            }

            // Проверяем, не занят ли аккаунт другим пользователем.
            $existingAccount = MessengerAccount::query()
                ->where('platform', $platform)
                ->where('external_id', $externalId)
                ->first();

            if ($existingAccount) {
                if ($existingAccount->user_id !== $user->id) {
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
                ->where('platform', $platform)
                ->first();

            if ($userAccount) {
                throw new MessengerAccountAlreadyLinkedException;
            }

            $account = MessengerAccount::create([
                'user_id' => $user->id,
                'api_token_id' => $apiToken->id,
                'platform' => $platform,
                'external_id' => $externalId,
                'username' => $profile['username'] ?? null,
                'first_name' => $profile['first_name'] ?? null,
                'linked_at' => now(),
            ]);

            $this->apiTokenService->markAsUsed($apiToken);

            return $account;
        }, 3);
    }

    public function logout(
        MessengerPlatform $platform,
        string $externalId,
    ): bool {
        return (bool) MessengerAccount::query()
            ->where('platform', $platform)
            ->where('external_id', $externalId)
            ->delete();
    }
}
