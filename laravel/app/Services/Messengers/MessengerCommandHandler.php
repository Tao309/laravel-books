<?php

namespace App\Services\Messengers;

use App\Enums\MessengerPlatform;
use App\Exceptions\InvalidApiTokenException;
use App\Exceptions\MessengerAccountAlreadyLinkedException;
use App\Models\MessengerAccount;
use App\Services\MessengerAuthService;
use Illuminate\Support\Facades\Cache;

class MessengerCommandHandler
{
    private const STATE_AWAITING_TOKEN = 'awaiting_token';

    private const STATE_CONFIRM_LOGOUT = 'confirm_logout';

    private const STATE_TTL_MINUTES = 10;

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

        return $this->startResponse($platform, $externalId);
    }

    private function startResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        $account = $this->getAccount($platform, $externalId);

        if (! $account) {
            $this->setState($platform, $externalId, 'awaiting_token');

            return [
                'text' => 'Для начала работы введите ваш API Token.',
                'keyboard' => null,
            ];
        }

        $this->forgetState($platform, $externalId);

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
        array $profile = [],
    ): array {
        $text = trim($text);

        if ($text === '/start') {
            return $this->startResponse($platform, $externalId);
        }

        if ($this->isRateLimited($platform, $externalId)) {
            return $this->rateLimitResponse($platform, $externalId);
        }

        if ($text === '/auth') {
            $this->setState(
                $platform,
                $externalId,
                self::STATE_AWAITING_TOKEN,
            );

            return [
                'text' => 'Введите ваш API Token для повторной авторизации.',
                'keyboard' => 'auth',
            ];
        }

        if ($text === '/help') {
            $account = $this->getAccount($platform, $externalId);

            return [
                'text' => 'Доступные команды: /start, /auth, /help',
                'keyboard' => $account ? 'main' : null,
            ];
        }

        if (str_starts_with($text, '/')) {
            return [
                'text' => 'Неизвестная команда. Используйте /help.',
                'keyboard' => 'main',
            ];
        }

        $state = $this->getState($platform, $externalId);

        if ($state === self::STATE_AWAITING_TOKEN) {
            return $this->authorize(
                $platform,
                $externalId,
                $text,
                $profile,
            );
        }

        if ($state === self::STATE_CONFIRM_LOGOUT) {
            return [
                'text' => 'Используйте кнопки подтверждения или отмены отвязки аккаунта.',
                'keyboard' => 'confirm_logout',
            ];
        }

        $account = $this->getAccount($platform, $externalId);

        if (! $account) {
            $this->setState(
                $platform,
                $externalId,
                self::STATE_AWAITING_TOKEN,
            );

            return [
                'text' => 'Для начала работы введите ваш API Token.',
                'keyboard' => null,
            ];
        }

        return [
            'text' => 'Неизвестная команда. Используйте /help.',
            'keyboard' => 'main',
        ];
    }

    // Авторизация по API-токену.
    private function authorize(
        MessengerPlatform $platform,
        string $externalId,
        string $token,
        array $profile = [],
    ): array {
        if ($this->tokenAttemptLimiter->tooManyAttempts(
            $platform,
            $externalId,
        )) {
            return $this->tokenRateLimitResponse($platform, $externalId);
        }

        try {
            $this->auth->authorize(
                $platform,
                $externalId,
                $token,
                $profile,
            );

            $this->tokenAttemptLimiter->clear($platform, $externalId);
            $this->forgetState($platform, $externalId);

            return [
                'text' => 'Аккаунт успешно привязан!',
                'keyboard' => 'main',
            ];
        } catch (MessengerAccountAlreadyLinkedException) {
            return [
                'text' => 'Этот аккаунт мессенджера уже привязан к другому пользователю или у вас уже есть привязанный аккаунт на этой платформе.',
                'keyboard' => 'auth',
            ];
        } catch (InvalidApiTokenException) {
            $this->tokenAttemptLimiter->hit($platform, $externalId);

            if ($this->tokenAttemptLimiter->tooManyAttempts(
                $platform,
                $externalId,
            )) {
                return $this->tokenRateLimitResponse($platform, $externalId);
            }

            return [
                'text' => 'Неверный API-токен. Проверьте его и попробуйте ещё раз.',
                'keyboard' => 'auth',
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
                ...$this->profileResponse($account),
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

            'logout' => $this->logoutConfirmationResponse(
                $platform,
                $externalId,
            ),

            'confirm_logout' => $this->getState($platform, $externalId) === self::STATE_CONFIRM_LOGOUT
                ? $this->logoutResponse($platform, $externalId)
                : $this->expiredLogoutResponse(),

            'cancel_logout' => $this->getState($platform, $externalId) === 'confirm_logout'
                ? $this->cancelLogoutResponse($platform, $externalId)
                : [
                    'text' => 'Нет активного запроса на отвязку аккаунта.',
                    'keyboard' => 'main',
                    'edit' => true,
                ],

            'cancel_auth' => $this->getState($platform, $externalId) === self::STATE_AWAITING_TOKEN
                ? $this->cancelAuthResponse($platform, $externalId)
                : [
                    'text' => 'Запрос на смену API-токена уже завершён.',
                    'keyboard' => 'main',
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
            now()->addMinutes(self::STATE_TTL_MINUTES),
        );
    }

    private function getState(
        MessengerPlatform $platform,
        string $externalId,
    ): ?string {
        return Cache::get(
            $this->stateKey($platform, $externalId),
        );
    }

    private function forgetState(
        MessengerPlatform $platform,
        string $externalId,
    ): void {
        Cache::forget(
            $this->stateKey($platform, $externalId),
        );
    }

    private function stateKey(
        MessengerPlatform $platform,
        string $externalId,
    ): string {
        return 'messenger:state:'
            . $platform->value . ':'
            . hash('sha256', $externalId);
    }

    // Ограничение количества запросов.
    private function isRateLimited(
        MessengerPlatform $platform,
        string $externalId,
    ): bool {
        if ($this->messengerRateLimiter->tooManyAttempts(
            $platform,
            $externalId,
        )) {
            return true;
        }

        $this->messengerRateLimiter->hit(
            $platform,
            $externalId,
        );

        return false;
    }

    private function rateLimitResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        if (! $this->messengerRateLimiter->shouldNotify(
            $platform,
            $externalId,
        )) {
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
            'keep_keyboard' => true,
            'edit' => false,
        ];
    }

    // Формирование профиля пользователя.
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

        $tokenExpiresAt = $token?->expires_at?->format('d.m.Y H:i:s')
            ?? 'Не указана';

        $tokenLastUsedAt = $token?->last_used_at?->format('d.m.Y H:i:s')
            ?? 'Не использовался';

        $text = implode("\n", [
            '👤 Мой профиль',
            '',
            'Личные данные:',
            'Имя: ' . ($user?->name ?? 'Не указано'),
            'Email: ' . ($user?->email ?? 'Не указан'),
            "Платформа: {$account->platform->value}",
            'Username: ' . (
                $account->username
                    ? '@' . $account->username
                    : 'Не указан'
            ),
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

    // Проверка ожидания API-токена.
    public function isAwaitingToken(
        MessengerPlatform $platform,
        string $externalId,
    ): bool {
        return $this->getState($platform, $externalId)
            === self::STATE_AWAITING_TOKEN;
    }

    // Запрос подтверждения отвязки аккаунта.
    private function logoutConfirmationResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        $this->setState(
            $platform,
            $externalId,
            self::STATE_CONFIRM_LOGOUT,
        );

        return [
            'text' => 'Вы действительно хотите отвязать аккаунт?',
            'keyboard' => 'confirm_logout',
            'edit' => true,
        ];
    }

    // Отмена отвязки аккаунта.
    private function cancelLogoutResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        if ($this->getState($platform, $externalId) !== self::STATE_CONFIRM_LOGOUT) {
            return $this->expiredLogoutResponse();
        }

        $this->forgetState($platform, $externalId);

        return [
            'text' => 'Отвязка аккаунта отменена.',
            'keyboard' => 'settings',
            'edit' => true,
        ];
    }

    // Истёк срок подтверждения отвязки.
    private function expiredLogoutResponse(): array
    {
        return [
            'text' => 'Срок подтверждения истёк. Если вы хотите отвязать аккаунт, повторите действие в настройках.',
            'keyboard' => 'settings',
            'edit' => true,
        ];
    }

    // Отвязка аккаунта.
    private function logoutResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        $this->auth->logout($platform, $externalId);

        $this->forgetState($platform, $externalId);

        return [
            'text' => 'Аккаунт успешно отвязан. Для повторной привязки отправьте /start.',
            'keyboard' => null,
            'edit' => true,
        ];
    }

    // Ограничение попыток авторизации.
    private function tokenRateLimitResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        $seconds = $this->tokenAttemptLimiter->availableIn(
            $platform,
            $externalId,
        );

        $minutes = max(1, (int) ceil($seconds / 60));

        return [
            'text' => "Слишком много неудачных попыток. Попробуйте снова через {$minutes} мин.",
            'keyboard' => null,
        ];
    }

    // Отмена смены API-токена.
    private function cancelAuthResponse(
        MessengerPlatform $platform,
        string $externalId,
    ): array {
        $this->forgetState($platform, $externalId);

        return [
            'text' => 'Смена API-токена отменена.',
            'keyboard' => 'main',
        ];
    }
}
