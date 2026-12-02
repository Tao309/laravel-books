<?php

namespace App\Console\Commands\ApiToken;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\search;
use function Laravel\Prompts\select;

use Tao309\MessengerBot\Enums\MessengerPlatform;

class RevokeApiTokenCommand extends Command
{
    protected $signature = 'app:token-revoke
                            {username? : Имя пользователя}
                            {bot_key? : Идентификатор бота}';

    protected $description = 'Отозвать API-токены пользователя';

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
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->get();

        if ($tokens->isEmpty()) {
            $this->warn(
                "Действующих токенов для пользователя {$user->name} " .
                "и бота {$bot['bot_key']} не найдено.",
            );

            return self::SUCCESS;
        }

        $this->newLine();

        $this->warn("Найдено действующих токенов: {$tokens->count()}");

        $this->table(
            ['ID', 'Название', 'Платформа', 'Bot key', 'Дата окончания'],
            $tokens->map(fn ($token) => [
                $token->id,
                $token->name ?? '-',
                $token->platform->value,
                $token->bot_key,
                $token->expires_at?->format('d.m.Y H:i:s') ?? 'Без ограничения',
            ])->toArray(),
        );

        if (! confirm('Отозвать найденные токены?', default: false)) {
            $this->info('Отзыв токенов отменён.');

            return self::SUCCESS;
        }

        $tokenIds = $tokens->modelKeys();

        $revokedCount = DB::transaction(function () use ($user, $bot, $tokenIds) {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            return $lockedUser->apiTokens()
                ->whereIn('id', $tokenIds)
                ->where('platform', $bot['platform']->value)
                ->where('bot_key', $bot['bot_key'])
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);
        }, 3);

        $this->info("Отозвано токенов: {$revokedCount}");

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
}
