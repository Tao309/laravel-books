<?php

namespace App\Console\Commands\ApiToken;

use App\Enums\MessengerPlatform;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RenewApiTokenCommand extends Command
{
    protected $signature = 'app:token-renew
                            {username : Имя пользователя}
                            {platform : telegram, max или vk}
                            {months : Количество месяцев}';

    protected $description = 'Продлить срок действия API-токена пользователя';

    public function handle(): int
    {
        $username = $this->argument('username');
        $platformValue = $this->argument('platform');
        $months = filter_var(
            $this->argument('months'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($months === false) {
            $this->error('Количество месяцев должно быть положительным целым числом.');

            return self::FAILURE;
        }

        $platform = MessengerPlatform::tryFrom($platformValue);

        if (! $platform) {
            $this->error('Неизвестная платформа. Доступны: telegram, max или vk.');

            return self::FAILURE;
        }

        // В текущей схеме пользователь идентифицируется по полю name.
        $user = User::query()
            ->where('name', $username)
            ->first();

        if (! $user) {
            $this->error("Пользователь {$username} не найден.");

            return self::FAILURE;
        }

        $tokens = $user->apiTokens()
            ->where('platform', $platform->value)
            ->whereNull('revoked_at')
            ->get();

        if ($tokens->isEmpty()) {
            $this->warn("Действующие токены платформы {$platform->value} для {$username} не найдены.");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($tokens, $months) {
            foreach ($tokens as $token) {
                $expiresAt = $token->expires_at;

                // Если срок уже истёк или не установлен, начинаем продление с текущей даты.
                if (! $expiresAt || $expiresAt->isPast()) {
                    $expiresAt = now();
                }

                $token->expires_at = $expiresAt->addMonths($months);
                $token->save();
            }
        });

        $this->info(
            "Продлено токенов: {$tokens->count()}. Платформа: {$platform->value}. Месяцев: {$months}."
        );

        $this->table(
            ['ID', 'Название', 'Платформа', 'Дата окончания'],
            $tokens->map(fn ($token) => [
                $token->id,
                $token->name ?? '-',
                $token->platform->value,
                $token->expires_at?->format('d.m.Y H:i:s') ?? '-',
            ])->toArray()
        );

        return self::SUCCESS;
    }
}
