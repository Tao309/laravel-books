<?php

namespace App\Console\Commands\ApiToken;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\search;
use function Laravel\Prompts\select;

use Tao309\MessengerBot\Enums\MessengerPlatform;

class ListApiTokensCommand extends Command
{
    protected $signature = 'app:token-list
                            {username? : Имя пользователя}
                            {bot_key? : Идентификатор бота}';

    protected $description = 'Показать API-токены пользователя';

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

        $tokens = $user->apiTokens()
            ->where('platform', $bot['platform']->value)
            ->where('bot_key', $bot['bot_key'])
            ->orderByDesc('created_at')
            ->get();

        if ($tokens->isEmpty()) {
            $this->warn(
                "У пользователя {$user->name} нет API-токенов " .
                "для бота {$bot['bot_key']}.",
            );

            return self::SUCCESS;
        }

        $rows = $tokens->map(function ($token) {
            $status = match (true) {
                $token->revoked_at !== null => 'Отозван',
                $token->expires_at !== null && $token->expires_at->isPast() => 'Истёк',
                default => 'Активен',
            };

            return [
                $token->id,
                $token->name ?? '-',
                $token->platform->value,
                $token->bot_key,
                $token->created_at?->format('d.m.Y H:i:s') ?? '-',
                $token->expires_at?->format('d.m.Y H:i:s') ?? 'Без ограничения',
                $token->revoked_at?->format('d.m.Y H:i:s') ?? '-',
                $status,
            ];
        });

        $this->info(
            "API-токены пользователя: {$user->name} (ID: {$user->id})",
        );

        $this->newLine();

        $this->table(
            [
                'ID',
                'Название',
                'Платформа',
                'Bot key',
                'Создан',
                'Истекает',
                'Отозван',
                'Статус',
            ],
            $rows,
        );

        $this->newLine();
        $this->info("Всего токенов: {$tokens->count()}");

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
            }

            return $user;
        }

        $userId = search(
            label: 'Выберите пользователя',
            placeholder: 'Начните вводить имя пользователя...',
            options: function (string $value) {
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

        if (! $userId) {
            $this->warn('Пользователь не выбран.');

            return null;
        }

        return User::query()->find($userId);
    }

    private function resolveBot(): ?array
    {
        $bots = collect(config('messenger-bot.bots', []))
            ->filter(fn ($bot, $key) => ($bot['enabled'] ?? false) === true
                && MessengerPlatform::tryFrom($bot['platform'] ?? '') !== null
            )
            ->map(fn ($bot, $key) => [
                'bot_key' => $key,
                'platform' => MessengerPlatform::from($bot['platform']),
            ]);

        if ($bots->isEmpty()) {
            $this->error('Нет доступных включённых ботов с корректной платформой.');

            return null;
        }

        $botKey = $this->argument('bot_key');

        if ($botKey !== null) {
            $bot = $bots->get($botKey);

            if (! $bot) {
                $this->error(
                    "Бот '{$botKey}' не найден, отключён или имеет некорректную платформу.",
                );

                return null;
            }

            return $bot;
        }

        if ($bots->count() === 1) {
            return $bots->first();
        }

        $options = $bots->mapWithKeys(fn ($bot) => [
            $bot['bot_key'] => "{$bot['bot_key']} ({$bot['platform']->value})",
        ])->all();

        $selectedBotKey = select(
            label: 'Выберите бота',
            options: $options,
        );

        return $bots->get($selectedBotKey);
    }
}
