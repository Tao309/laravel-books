<?php

namespace App\Console\Commands\ApiToken;

use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\search;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

use Tao309\MessengerBot\Enums\MessengerPlatform;

class CreateApiTokenCommand extends Command
{
    protected $signature = 'app:token-create
                            {username? : Имя пользователя}
                            {bot_key? : Идентификатор бота}
                            {--name= : Название токена}
                            {--months= : Срок действия токена в месяцах}';

    protected $description = 'Создать API-токен пользователя';

    public function handle(ApiTokenService $service): int
    {
        $user = $this->resolveUser();

        if (! $user) {
            return self::FAILURE;
        }

        $bot = $this->resolveBot();

        if (! $bot) {
            return self::FAILURE;
        }

        $name = $this->option('name');

        if ($name === null) {
            $name = text(
                label: 'Название токена',
                placeholder: 'Например, Telegram bot',
                default: 'API token',
                required: true,
            );
        }

        $months = $this->resolveMonths();

        if ($months === null) {
            return self::FAILURE;
        }

        $result = $service->create(
            $user,
            $bot['platform'],
            $bot['bot_key'],
            $name,
            $months,
        );

        $this->newLine();
        $this->info('API-токен успешно создан.');
        $this->line('ApiToken ID: ' . $result['model']->id);
        $this->line('ApiToken Name: ' . ($result['model']->name ?? '-'));
        $this->line('User ID: ' . $user->id);
        $this->line('User Name: ' . $user->name);
        $this->line('Platform: ' . $bot['platform']->value);
        $this->line('Bot key: ' . $bot['bot_key']);
        $this->line('Expires at: ' . $result['model']->expires_at);

        $this->newLine();
        $this->warn('Сохраните токен. Повторно он не отображается.');
        $this->line($result['token']);
        $this->newLine();

        return self::SUCCESS;
    }

    private function resolveUser(): ?User
    {
        $username = $this->argument('username');

        if ($username !== null) {
            $user = User::query()
                ->where('name', $username)
                ->first();

            if ($user) {
                return $user;
            }

            $this->warn("Пользователь '{$username}' не найден.");

            if (! confirm('Создать нового пользователя?')) {
                $this->info('Создание API-токена отменено.');

                return null;
            }

            return $this->createUser($username);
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

        if ($userId !== '') {
            return User::query()->find($userId);
        }

        if (! confirm('Создать нового пользователя?')) {
            return null;
        }

        $username = text(
            label: 'Имя пользователя',
            required: true,
            validate: fn (string $value) => User::query()
                ->where('name', $value)
                ->exists()
                ? 'Пользователь с таким именем уже существует.'
                : null,
        );

        return $this->createUser($username);
    }

    private function createUser(string $username): ?User
    {
        $email = text(
            label: 'Email пользователя',
            placeholder: 'user@example.com',
            required: true,
            validate: function (string $value): ?string {
                $validator = Validator::make(
                    ['email' => $value],
                    ['email' => ['required', 'email', 'unique:users,email']],
                );

                return $validator->errors()->first('email') ?: null;
            },
        );

        $password = Str::password(16);

        $user = User::query()->create([
            'name' => $username,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $this->info("Пользователь '{$username}' создан.");
        $this->line("ID пользователя: {$user->id}");
        $this->line("Пароль пользователя: {$password}");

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
            $this->error('Нет доступных включённых ботов в messenger-bot.bots.');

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
                label: 'Срок действия токена',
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

        $months = filter_var($months, FILTER_VALIDATE_INT);

        if ($months === false || $months < 1) {
            $this->error(
                'Количество месяцев должно быть целым числом больше нуля.',
            );

            return null;
        }

        return $months;
    }
}
