<?php

namespace App\Console\Commands\ApiToken;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\search;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

use Tao309\MessengerBot\Enums\MessengerPlatform;

class RenewApiTokenCommand extends Command
{
    protected $signature = 'app:token-renew
                            {username? : Имя пользователя}
                            {bot_key? : Идентификатор бота}
                            {--months= : Количество месяцев продления}';

    protected $description = 'Продлить срок действия API-токена пользователя';

    public function handle(): int
    {
        $user = $this->resolveUser();

        if (! $user) {
            return self::FAILURE;
        }

        $bot = $this->resolveBot();

        if (! $bot) {
            return self::FAILURE;
        }

        $months = $this->resolveMonths();

        if ($months === null) {
            return self::FAILURE;
        }

        $tokens = DB::transaction(function () use ($user, $bot, $months) {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $tokens = $lockedUser->apiTokens()
                ->where('platform', $bot['platform']->value)
                ->where('bot_key', $bot['bot_key'])
                ->whereNull('revoked_at')
                ->get();

            foreach ($tokens as $token) {
                $expiresAt = $token->expires_at;

                if (! $expiresAt || $expiresAt->isPast()) {
                    $expiresAt = now();
                }

                $token->expires_at = $expiresAt->copy()->addMonths($months);
                $token->save();
            }

            return $tokens;
        }, 3);

        if ($tokens->isEmpty()) {
            $this->warn(
                "Действующие токены для пользователя {$user->name} " .
                "и бота {$bot['bot_key']} не найдены.",
            );

            return self::SUCCESS;
        }

        $this->newLine();

        $this->info(
            "Продлено токенов: {$tokens->count()}. " .
            "Платформа: {$bot['platform']->value}. " .
            "Бот: {$bot['bot_key']}. " .
            "Месяцев: {$months}.",
        );

        $this->table(
            ['ID', 'Название', 'Платформа', 'Bot key', 'Дата окончания'],
            $tokens->map(fn ($token) => [
                $token->id,
                $token->name ?? '-',
                $token->platform->value,
                $token->bot_key,
                $token->expires_at?->format('d.m.Y H:i:s') ?? '-',
            ])->toArray(),
        );

        return self::SUCCESS;
    }

    private function resolveUser(): ?User
    {
        $username = $this->argument('username');

        if ($username !== null) {
            $user = User::query()
                ->where('name', $username)
                ->first();

            if (! $user) {
                $this->error("Пользователь '{$username}' не найден.");

                return null;
            }

            return $user;
        }

        $userId = search(
            label: 'Найти пользователя',
            placeholder: 'Введите имя пользователя',
            options: function (string $value): array {
                if (mb_strlen($value) < 2) {
                    return [];
                }

                return User::query()
                    ->where('name', 'like', "%{$value}%")
                    ->orderBy('name')
                    ->limit(20)
                    ->pluck('name', 'id')
                    ->all();
            },
        );

        if ($userId === null || $userId === '') {
            return null;
        }

        $user = User::query()->find($userId);

        if (! $user) {
            $this->error('Пользователь не найден.');

            return null;
        }

        return $user;
    }

    private function resolveBot(): ?array
    {
        $bots = collect(config('messenger-bot.bots', []))
            ->filter(fn (array $bot) => ($bot['enabled'] ?? false) === true)
            ->map(function (array $bot, string $botKey): ?array {
                $platform = MessengerPlatform::tryFrom(
                    $bot['platform'] ?? '',
                );

                if (! $platform) {
                    return null;
                }

                return [
                    'bot_key' => $botKey,
                    'platform' => $platform,
                ];
            })
            ->filter()
            ->all();

        if ($bots === []) {
            $this->error(
                'Нет доступных включённых ботов в messenger-bot.bots.',
            );

            return null;
        }

        $botKey = $this->argument('bot_key');

        if ($botKey !== null) {
            if (! isset($bots[$botKey])) {
                $this->error("Бот '{$botKey}' не найден или отключён.");

                return null;
            }

            return $bots[$botKey];
        }

        $selectedBotKey = select(
            label: 'Выберите бота',
            options: collect($bots)
                ->mapWithKeys(fn (array $bot, string $key) => [
                    $key => "{$key} ({$bot['platform']->value})",
                ])
                ->all(),
        );

        return $bots[$selectedBotKey] ?? null;
    }

    private function resolveMonths(): ?int
    {
        $months = $this->option('months');

        if ($months === null) {
            $months = select(
                label: 'На сколько месяцев продлить токен?',
                options: [
                    '1' => '1 месяц',
                    '3' => '3 месяца',
                    '6' => '6 месяцев',
                    '12' => '12 месяцев',
                    'custom' => 'Указать другое количество месяцев',
                ],
                default: '1',
            );

            if ($months === 'custom') {
                $months = text(
                    label: 'Количество месяцев',
                    placeholder: 'Например, 18',
                    required: true,
                );
            }
        }

        $months = filter_var(
            $months,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        if ($months === false) {
            $this->error(
                'Количество месяцев должно быть положительным целым числом.',
            );

            return null;
        }

        return $months;
    }
}
