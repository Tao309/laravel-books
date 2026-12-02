<?php

namespace App\Services\Messengers;

use App\Exceptions\InvalidApiTokenException;
use App\Exceptions\MessengerAccountAlreadyLinkedException;
use App\Models\MessengerAccount;
use Illuminate\Support\Facades\Cache;
use Tao309\MessengerBot\Contracts\MessengerHandlerInterface;
use Tao309\MessengerBot\Enums\MessengerPlatform;
use Tao309\MessengerBot\RateLimiting\MessengerRateLimiter;
use Tao309\MessengerBot\RateLimiting\TokenAttemptLimiter;

class MessengerCommandHandler implements MessengerHandlerInterface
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
    private function start(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        ?string $payload = null,
    ): array {
        if (! $this->consumeMessageAttempt($platform, $botKey, $externalId)) {
            return $this->rateLimitResponse($platform, $botKey, $externalId);
        }

        return $this->startResponse(
            $platform,
            $botKey,
            $externalId,
            $payload,
        );
    }

    private function startResponse(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        ?string $payload = null,
    ): array {
        $account = $this->getAccount($platform, $botKey, $externalId);

        if (! $account) {
            $this->setState(
                $platform,
                $botKey,
                $externalId,
                self::STATE_AWAITING_TOKEN,
            );

            return [
                'text' => 'Для начала работы введите ваш API Token.',
                'keyboard' => null,
            ];
        }

        $this->forgetState($platform, $botKey, $externalId);

        return [
            'text' => 'Добро пожаловать! Выберите действие:',
            'keyboard' => 'main',
        ];
    }

    // Обработка обычного сообщения.
    public function message(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $text,
        array $profile = [],
    ): array {
        $text = trim($text);

        if (preg_match(
            '/^\/start(?:\s+([A-Za-z0-9_-]{1,64}))?$/i',
            $text,
            $matches,
        ) === 1) {
            $payload = $matches[1] ?? null;

            return $this->start(
                $platform,
                $botKey,
                $externalId,
                $payload,
            );
        }

        if (! $this->consumeMessageAttempt($platform, $botKey, $externalId)) {
            return $this->rateLimitResponse($platform, $botKey, $externalId);
        }

        if ($text === '/auth') {
            $this->setState(
                $platform,
                $botKey,
                $externalId,
                self::STATE_AWAITING_TOKEN,
            );

            return [
                'text' => 'Введите ваш API Token для повторной авторизации.',
                'keyboard' => 'auth',
            ];
        }

        if ($text === '/help') {
            $account = $this->getAccount($platform, $botKey, $externalId);

            return [
                'text' => 'Доступные команды: /start, /auth, /help',
                'keyboard' => $account ? 'main' : null,
            ];
        }

        if (str_starts_with($text, '/')) {
            $account = $this->getAccount(
                $platform,
                $botKey,
                $externalId,
            );

            return [
                'text' => 'Неизвестная команда. Используйте /help.',
                'keyboard' => $account ? 'main' : null,
            ];
        }

        $state = $this->getState($platform, $botKey, $externalId);

        if ($state === self::STATE_AWAITING_TOKEN) {
            return $this->authorize(
                $platform,
                $botKey,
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

        $account = $this->getAccount($platform, $botKey, $externalId);

        if (! $account) {
            $this->setState(
                $platform,
                $botKey,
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
    // Авторизация по API-токену.
    private function authorize(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $token,
        array $profile = [],
    ): array {
        return $this->tokenAttemptLimiter
            ->lock($platform, $botKey, $externalId)
            ->block(5, function () use (
                $platform,
                $botKey,
                $externalId,
                $token,
                $profile,
            ): array {
                if ($this->tokenAttemptLimiter->tooManyAttempts(
                    $platform,
                    $botKey,
                    $externalId,
                )) {
                    return $this->tokenRateLimitResponse(
                        $platform,
                        $botKey,
                        $externalId,
                    );
                }

                try {
                    $this->auth->authorize(
                        $platform,
                        $botKey,
                        $externalId,
                        $token,
                        $profile,
                    );

                    $this->tokenAttemptLimiter->clear(
                        $platform,
                        $botKey,
                        $externalId,
                    );

                    $this->forgetState(
                        $platform,
                        $botKey,
                        $externalId,
                    );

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
                    $this->tokenAttemptLimiter->hit(
                        $platform,
                        $botKey,
                        $externalId,
                    );

                    if ($this->tokenAttemptLimiter->tooManyAttempts(
                        $platform,
                        $botKey,
                        $externalId,
                    )) {
                        return $this->tokenRateLimitResponse(
                            $platform,
                            $botKey,
                            $externalId,
                        );
                    }

                    return [
                        'text' => 'Неверный API-токен. Проверьте его и попробуйте ещё раз.',
                        'keyboard' => 'auth',
                    ];
                }
            });
    }

    // Обработка нажатия кнопки.
    public function callback(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $action,
    ): array {
        if (! $this->consumeMessageAttempt($platform, $botKey, $externalId)) {
            return $this->rateLimitResponse($platform, $botKey, $externalId);
        }

        if ($action === 'cancel_auth') {
            return $this->getState($platform, $botKey, $externalId)
            === self::STATE_AWAITING_TOKEN
                ? $this->cancelAuthResponse($platform, $botKey, $externalId)
                : [
                    'text' => 'Запрос на смену API-токена уже завершён.',
                    'keyboard' => 'main',
                    'edit' => true,
                ];
        }

        if ($action === 'auth') {
            $this->setState(
                $platform,
                $botKey,
                $externalId,
                self::STATE_AWAITING_TOKEN,
            );

            return [
                'text' => 'Введите ваш API Token для авторизации.',
                'keyboard' => 'auth',
                'edit' => true,
            ];
        }

        $account = $this->getAccount($platform, $botKey, $externalId);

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
                'text' => 'Ваши товары будут тут.',
                'keyboard' => 'back',
                'edit' => true,
            ],

            'statistics' => [
                'text' => 'Ваша статистика будет тут.',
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
                $botKey,
                $externalId,
            ),

            'confirm_logout' => $this->getState($platform, $botKey, $externalId) === self::STATE_CONFIRM_LOGOUT
                ? $this->logoutResponse($platform, $botKey, $externalId)
                : $this->expiredLogoutResponse(),

            'cancel_logout' => $this->getState($platform, $botKey, $externalId) === self::STATE_CONFIRM_LOGOUT
                ? $this->cancelLogoutResponse($platform, $botKey, $externalId)
                : [
                    'text' => 'Нет активного запроса на отвязку аккаунта.',
                    'keyboard' => 'main',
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
        string $botKey,
        string $externalId,
    ): ?MessengerAccount {
        return MessengerAccount::query()
            ->where('platform', $platform)
            ->where('bot_key', $botKey)
            ->where('external_id', $externalId)
            ->first();
    }

    // Управление временным состоянием пользователя.
    private function setState(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
        string $state,
    ): void {
        Cache::put(
            $this->stateKey($platform, $botKey, $externalId),
            $state,
            now()->addMinutes(self::STATE_TTL_MINUTES),
        );
    }

    private function getState(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): ?string {
        return Cache::get(
            $this->stateKey($platform, $botKey, $externalId),
        );
    }

    private function forgetState(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): void {
        Cache::forget(
            $this->stateKey($platform, $botKey, $externalId),
        );
    }

    private function stateKey(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): string {
        return 'messenger:state:'
            . $platform->value . ':'
            . $botKey . ':'
            . hash('sha256', $externalId);
    }

    // Ограничение количества запросов.
    private function consumeMessageAttempt(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        return $this->messengerRateLimiter->consume(
            $platform,
            $botKey,
            $externalId,
        );
    }

    private function rateLimitResponse(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): array {
        if (! $this->messengerRateLimiter->shouldNotify(
            $platform,
            $botKey,
            $externalId,
        )) {
            return [
                'text' => null,
                'keyboard' => null,
                'keep_keyboard' => true,
                'edit' => false,
            ];
        }

        $seconds = $this->messengerRateLimiter->availableIn(
            $platform,
            $botKey,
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
            //            'Email: ' . ($user?->email ?? 'Не указан'),
            "Платформа: {$account->platform->value}",
            //            "Бот: {$account->bot_key}",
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
        string $botKey,
        string $externalId,
    ): bool {
        return $this->getState($platform, $botKey, $externalId) === self::STATE_AWAITING_TOKEN;
    }

    // Запрос подтверждения отвязки аккаунта.
    private function logoutConfirmationResponse(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): array {
        $this->setState(
            $platform,
            $botKey,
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
        string $botKey,
        string $externalId,
    ): array {
        if ($this->getState($platform, $botKey, $externalId) !== self::STATE_CONFIRM_LOGOUT) {
            return $this->expiredLogoutResponse();
        }

        $this->forgetState($platform, $botKey, $externalId);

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
        string $botKey,
        string $externalId,
    ): array {
        $this->auth->logout($platform, $botKey, $externalId);

        $this->forgetState($platform, $botKey, $externalId);

        return [
            'text' => 'Аккаунт успешно отвязан. Для повторной привязки отправьте /start.',
            'keyboard' => null,
            'edit' => true,
        ];
    }

    // Ограничение попыток авторизации.
    private function tokenRateLimitResponse(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): array {
        $seconds = $this->tokenAttemptLimiter->availableIn(
            $platform,
            $botKey,
            $externalId,
        );

        $minutes = max(1, (int) ceil($seconds / 60));

        return [
            'text' => "Слишком много неудачных попыток. Попробуйте снова через {$minutes} мин.",
            'keyboard' => 'auth',
        ];
    }

    // Отмена смены API-токена.
    private function cancelAuthResponse(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): array {
        $this->forgetState($platform, $botKey, $externalId);

        $account = $this->getAccount($platform, $botKey, $externalId);

        return [
            'text' => $account
                ? 'Смена API-токена отменена.'
                : 'Авторизация отменена. Для начала работы отправьте /start.',
            'keyboard' => $account ? 'main' : null,
            'edit' => true,
        ];
    }

    public function isValidToken(
        MessengerPlatform $platform,
        string $botKey,
        string $token,
    ): bool {
        return $this->auth->isValidToken(
            $platform,
            $botKey,
            $token,
        );
    }

    public function canAttemptToken(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        return ! $this->tokenAttemptLimiter->tooManyAttempts(
            $platform,
            $botKey,
            $externalId,
        );
    }

    public function isMessageRateLimited(
        MessengerPlatform $platform,
        string $botKey,
        string $externalId,
    ): bool {
        return $this->messengerRateLimiter->tooManyAttempts(
            $platform,
            $botKey,
            $externalId,
        );
    }
}
