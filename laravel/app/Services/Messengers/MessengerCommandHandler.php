<?php

namespace App\Services\Messengers;

use App\Enums\MessengerPlatform;
use App\Models\MessengerAccount;
use App\Services\MessengerAuthService;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class MessengerCommandHandler
{
    public function __construct(
        private readonly TokenAttemptLimiter $tokenAttemptLimiter,
        private readonly MessengerRateLimiter $messengerRateLimiter,
        private readonly MessengerAuthService $auth,
    ) {}

    // Обработка команды /start.
    public function start(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        if ($this->isRateLimited($platform, $externalId)) {
            return $this->rateLimitResponse($platform, $externalId);
        }

        $account = $this->getAccount($platform, $externalId);

        if (! $account) {
            $this->setState(
                $platform,
                $externalId,
                'awaiting_token',
            );

            return [
                'text' => 'Для начала работы введите ваш API Token.',
                'keyboard' => null,
            ];
        }

        return [
            'text' => 'Добро пожаловать! Выберите действие:',
            'keyboard' => 'main',
        ];
    }

    // Обработка обычного сообщения.
    public function message(
        MessengerPlatform $platform,
        string $externalId,
        string $text,
    ): array {
        if ($this->isRateLimited($platform, $externalId)) {
            return $this->rateLimitResponse($platform, $externalId);
        }

        if (str_starts_with($text, '/')) {
            return [
                'text' => 'Доступные команды: /start, /help',
                'keyboard' => null,
            ];
        }

        $state = $this->getState($platform, $externalId);

        // Ожидаем пользовательский API-токен.
        if ($state === 'awaiting_token') {
            return $this->authorize(
                $platform,
                $externalId,
                $text,
            );
        }

        $account = $this->getAccount($platform, $externalId);

        if (! $account) {
            $this->setState($platform, $externalId, 'awaiting_token');

            return [
                'text' => 'Для начала работы введите ваш API Token.',
                'keyboard' => null,
            ];
        }

        return match ($text) {
            '/help' => [
                'text' => 'Доступные команды: /start, /help, /logout',
                'keyboard' => 'main',
            ],
            default => [
                'text' => 'Неизвестная команда. Используйте /help.',
                'keyboard' => 'main',
            ],
        };
    }

    private function authorize(
        MessengerPlatform $platform,
        string $externalId,
        string $token,
    ): array {
        if ($this->tokenAttemptLimiter->tooManyAttempts(
            $platform->value,
            $externalId,
        )) {
            $seconds = $this->tokenAttemptLimiter->availableIn(
                $platform->value,
                $externalId,
            );

            $minutes = (int) ceil($seconds / 60);

            return [
                'text' => "Слишком много неудачных попыток. Попробуйте снова через {$minutes} мин.",
                'keyboard' => null,
            ];
        }

        try {
            $this->auth->authorize(
                platform: $platform,
                externalId: $externalId,
                inputToken: trim($token),
            );

            $this->tokenAttemptLimiter->clear(
                $platform->value,
                $externalId,
            );

            $this->forgetState($platform, $externalId);

            return [
                'text' => 'Авторизация прошла успешно!',
                'keyboard' => 'main',
            ];
        } catch (RuntimeException $exception) {
            $this->tokenAttemptLimiter->hit(
                $platform->value,
                $externalId,
            );

            if ($this->tokenAttemptLimiter->tooManyAttempts(
                $platform->value,
                $externalId,
            )) {
                return [
                    'text' => 'Слишком много неудачных попыток. Повторите попытку через 1 час.',
                    'keyboard' => null,
                ];
            }

            return [
                'text' => 'Не удалось авторизоваться. Проверьте токен или обратитесь к администратору.',
                'keyboard' => null,
            ];
        }
    }

    // Обработка нажатия кнопки.
    public function callback(
        MessengerPlatform $platform,
        string $externalId,
        string $action,
    ): array {
        if ($this->isRateLimited($platform, $externalId)) {
            return $this->rateLimitResponse($platform, $externalId);
        }

        $account = $this->getAccount($platform, $externalId);

        if (! $account) {
            return [
                'text' => 'Необходимо авторизоваться.',
                'keyboard' => null,
                'edit' => true,
            ];
        }

        return match ($action) {
            'main' => [
                'text' => 'Выберите действие:',
                'keyboard' => 'main',
                'edit' => true,
            ],

            'profile' => [
                'text' => $this->profileResponse($account),
                'keyboard' => 'back',
                'edit' => true,
            ],

            'products' => [
                'text' => 'Ваши товары.',
                'keyboard' => 'back',
                'edit' => true,
            ],

            'statistics' => [
                'text' => 'Ваша статистика.',
                'keyboard' => 'back',
                'edit' => true,
            ],

            'settings' => [
                'text' => 'Настройки аккаунта.',
                'keyboard' => 'settings',
                'edit' => true,
            ],

            default => [
                'text' => 'Неизвестное действие.',
                'keyboard' => null,
                'edit' => false,
            ],
        };
    }

    // Получить привязанный аккаунт.
    private function getAccount(
        MessengerPlatform $platform,
        string $externalId,
    ): ?MessengerAccount {
        return MessengerAccount::query()
            ->where('platform', $platform)
            ->where('external_id', $externalId)
            ->first();
    }

    // Управление временным состоянием пользователя.
    private function setState(
        MessengerPlatform $platform,
        string $externalId,
        string $state,
    ): void {
        Cache::put(
            $this->stateKey($platform, $externalId),
            $state,
            now()->addMinutes(10),
        );
    }

    private function getState(
        MessengerPlatform $platform,
        string $externalId,
    ): ?string {
        return Cache::get(
            $this->stateKey($platform, $externalId)
        );
    }

    private function forgetState(
        MessengerPlatform $platform,
        string $externalId,
    ): void {
        Cache::forget(
            $this->stateKey($platform, $externalId)
        );
    }

    private function stateKey(
        MessengerPlatform $platform,
        string $externalId,
    ): string {
        return "messenger:{$platform->value}:{$externalId}";
    }

    private function isRateLimited(
        MessengerPlatform $platform,
        string $externalId,
    ): bool {
        if ($this->messengerRateLimiter->tooManyAttempts($platform, $externalId)) {
            return true;
        }

        $this->messengerRateLimiter->hit($platform, $externalId);

        return false;
    }

    private function rateLimitResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        if (! $this->messengerRateLimiter->shouldNotify($platform, $externalId)) {
            return [
                'text' => null,
                'keyboard' => null,
                'edit' => false,
            ];
        }

        $seconds = $this->messengerRateLimiter->availableIn(
            $platform,
            $externalId,
        );

        $minutes = max(1, (int) ceil($seconds / 60));

        return [
            'text' => "Слишком много запросов. Попробуйте снова через {$minutes} мин.",
            'keyboard' => null,
            'edit' => false,
        ];
    }

    private function profileResponse(MessengerAccount $account): array
    {
        $account->loadMissing([
            'user',
            'apiToken',
        ]);

        $user = $account->user;
        $token = $account->apiToken;

        $tokenStatus = match (true) {
            ! $token => 'Не привязан',
            $token->revoked_at !== null => 'Отозван',
            $token->expires_at === null => 'Без срока действия',
            $token->expires_at->isPast() => 'Истёк',
            default => 'Активен',
        };

        $tokenExpiresAt = $token?->expires_at?->format('d.m.Y H:i:s') ?? 'Не указана';
        $tokenLastUsedAt = $token?->last_used_at?->format('d.m.Y H:i:s') ?? 'Не использовался';

        $text = implode("\n", [
            '👤 Мой профиль',
            '',
            'Личные данные:',
            "Имя: {$user->name}",
            'Email: ' . ($user->email ?? 'Не указан'),
            "Платформа: {$account->platform->value}",
            'Username: ' . ($account->username ? '@' . $account->username : 'Не указан'),
            "ID аккаунта: {$account->external_id}",
            '',
            '🔑 API-токен:',
            "Статус: {$tokenStatus}",
            "Дата окончания: {$tokenExpiresAt}",
            "Последнее использование: {$tokenLastUsedAt}",
        ]);

        return [
            'text' => $text,
            'keyboard' => 'main',
        ];
    }
}
