# Laravel Books

API-бэкенд для учёта книг и товаров: каталог книг, товары магазинов, цены,
остатки и пользовательские данные. Данные импортируются из CSV, документация
API генерируется через Swagger/OpenAPI.

- **API:** Laravel 12 (PHP 8.2+)
- **БД:** PostgreSQL 18
- **Кэш:** Redis
- **Инфраструктура:** Docker Compose (nginx + php-fpm + PostgreSQL + Redis)
- **Документация:** Swagger UI — `/api/documentation/`

## Требования

- Docker и Docker Compose (рекомендуемый способ)
- либо локально: PHP 8.2+, Composer 2, PostgreSQL 18, Redis, Node.js 20+ (для Vite)

## Быстрый старт (Docker)

```bash
git clone <repo-url> laravel-books
cd laravel-books

# 1. Переменные для docker-compose (корневой .env)
#    POSTGRES_DB=laravel_books
#    POSTGRES_USER=laravel
#    POSTGRES_PASSWORD=secret

# 2. Конфиг приложения
cp laravel/.env.example laravel/.env

# 3. Запуск контейнеров
docker compose up -d --build

# 4. Установка зависимостей и ключа
docker compose exec php composer install
docker compose exec php php artisan key:generate

# 5. Схема БД + базовые справочники
docker compose exec php php artisan migrate:fresh --seed

# 6. Импорт данных из CSV
docker compose exec php php artisan app:import:run-all --fake=0 --just-check-parsing=0
```

- Приложение: <http://localhost>
- Swagger UI: <http://localhost/api/documentation/>
- API Docs Json [api-docs.json](laravel/storage/api-docs/api-docs.json)

## Переменные окружения

Корневой `.env` (читается `docker-compose.yml`):

| Переменная | Назначение |
|---|---|
| `POSTGRES_DB` | имя базы |
| `POSTGRES_USER` | пользователь БД |
| `POSTGRES_PASSWORD` | пароль БД |

`laravel/.env` — стандартные переменные Laravel плюс собственные:

| Переменная | Назначение |
|---|---|
| `APP_VERSION` | версия приложения, отдаётся в `GET /api/config` |
| `X_REQUESTED_WITH` | обязательный заголовок запроса `x-requested-with` |
| `PRICE_CHECKER_ID` | обязательный заголовок запроса `t-price-checker-id` |
| `URL_WB`, `URL_OZON`, `URL_CHITAI_GOROD`, `URL_FFAN`, `URL_KNIGOFAN` | ссылки магазинов для `GET /api/config` |

> Кастомные переменные отсутствуют в `.env.example` — добавьте их вручную.

## Архитектура

```
Controller → Request (валидация) → DTO → Service → CommandBus → Handler → Repository → Model
                                                                    ↓
                                                          Resource / ResponseContext
```

- `app/CQRS` — команды, запросы, handler'ы и собственный `CommandBus`
  (`CreateBookCommand` → `App\CQRS\Handlers\Books\CreateBookHandler`).
- `app/Services` — диспатчат команды/запросы в шину.
- `app/Repositories` — Eloquent, транзакции, связи, user data.
- `app/DTOs` — `getEntityData()` / `getRelationsData()`.
- `app/Http/QueryFilters` — фильтры `search`, `limit`, `ids`.
- `app/Http/Resources` — API-ресурсы и коллекции.
- `app/Providers/*Provider.php` — связывание handler'ов, репозиториев, сервисов и ресурсов.
- `app/OpenApi` — конфигурации OpenApi.

## API

Все маршруты (кроме документации) защищены middleware `UserSecurity` и требуют
заголовки:

```http
Authorization: Bearer <token>
shop-type: ozon | wildberries | chitai-gorod | ffan | knigofan
x-requested-with: <X_REQUESTED_WITH>
t-price-checker-id: <PRICE_CHECKER_ID>
```

Основные маршруты:

| Метод | Маршрут | Описание |
|---|---|---|
| GET | `/api/config` | настройки, кэш справочников, ссылки магазинов |
| CRUD | `/api/books`, `/api/authors`, `/api/cities`, `/api/paper_types`, `/api/binding_types`, `/api/book_series`, `/api/publishing_brands`, `/api/publishing_houses` | справочники и книги |
| GET | `/api/shops` | список магазинов |
| CRUD | `/api/source_products`, `/api/source_product_types` | источники товаров |
| CRUD | `/api/products` | товары |
| POST | `/api/products/mass-save` | пакетное создание/обновление |
| POST | `/api/products/archive` | архивация товара |
| POST | `/api/products/link_book/{product_id}/{book_id}` | привязать книгу |
| POST | `/api/products/link_source_product/{product_id}/{source_product_id}` | привязать источник |
| POST | `/api/products/unlink/{product_id}` | отвязать источник |
| GET | `/api/{book,source_product,product}_user_data/{id}` | данные пользователя |

Списки поддерживают `ids`, `limit`, `search`. Полная спецификация —
`/api/documentation/` или `laravel/storage/api-docs/api-docs.json`.


## API Token Management

Для управления API-токенами предусмотрены Artisan-команды.

Токены создаются отдельно для каждой платформы: `telegram`, `vk`, `max`.
Срок действия нового токена — 1 месяц.

### Создание API-токена

Создаёт API-токен для выбранного пользователя и конкретного бота.

Команда поддерживает два режима работы:

- **Интерактивный:** пользователь, бот и срок действия выбираются в процессе выполнения команды.
- **С параметрами:** имя пользователя и `bot_key` можно передать аргументами, а название и срок действия — опциями.

Если пользователь не найден, команда предложит создать нового пользователя. Для нового пользователя необходимо указать email, пароль генерируется автоматически.

При создании нового токена ранее действующий токен этого пользователя для той же платформы и `bot_key` автоматически отзывается.

В списке выбора ботов отображаются только включённые боты (`enabled = true`) с корректно заданной платформой.

#### Синтаксис

```bash
# Интерактивный режим
php artisan app:token-create

# С указанием пользователя и бота
php artisan app:token-create {username} {bot_key}

# С дополнительными параметрами
php artisan app:token-create {username} {bot_key} [--name="Token name"] [--months=1]
```

#### Примеры

```bash
# Интерактивное создание токена
php artisan app:token-create

# Создание токена для существующего пользователя
php artisan app:token-create runman1990 telegram_main

# Telegram
php artisan app:token-create runman1990 telegram_main --name="Telegram"

# VK
php artisan app:token-create runman1990 vk_main --name="VK"

# MAX
php artisan app:token-create runman1990 max_main --name="MAX"

# Токен на 1 месяц
php artisan app:token-create runman1990 vk_main --months=1

# Токен на 3 месяца
php artisan app:token-create runman1990 vk_main --months=3

# Токен на 6 месяцев с названием
php artisan app:token-create runman1990 vk_main --name="VK Bot" --months=6

# Токен на 12 месяцев
php artisan app:token-create runman1990 telegram_main --months=12
```

`telegram_main`, `vk_main` и `max_main` — примеры значений `bot_key`. Используйте ключи, фактически заданные в `config/messenger-bot.php`.

#### Интерактивный режим

При запуске без аргументов команда последовательно предложит:

1. Найти пользователя по имени или создать нового.
2. Выбрать включённого бота из конфигурации.
3. Указать название токена.
4. Выбрать срок действия: 1, 3, 6 или 12 месяцев либо указать собственное значение.

#### Результат

После успешного создания команда выводит:

- ID токена;
- название токена;
- ID и имя пользователя;
- платформу;
- `bot_key`;
- дату истечения срока действия;
- сгенерированный API-токен.

**Важно:** сохраните API-токен сразу после создания. Повторно получить его исходное значение нельзя.

Пароль нового пользователя также выводится в консоль. Сохраните его отдельно.

### Список API-токенов

Выводит список API-токенов пользователя с информацией о платформе, `bot_key`, дате создания, сроке действия, дате отзыва и текущем статусе.

Команда поддерживает два режима работы:

- **Интерактивный:** пользователь и бот выбираются в процессе выполнения команды.
- **С параметрами:** имя пользователя и `bot_key` передаются аргументами.

В списке отображаются токены только выбранного пользователя для конкретной пары `platform + bot_key`.

#### Синтаксис

```bash
# Интерактивный режим
php artisan app:token-list

# Указать пользователя
php artisan app:token-list {username}

# Указать пользователя и бота
php artisan app:token-list {username} {bot_key}
```

#### Примеры

```bash
php artisan app:token-list
php artisan app:token-list runman1990
php artisan app:token-list runman1990 telegram_main
php artisan app:token-list runman1990 vk_main
php artisan app:token-list runman1990 max_main
```

`telegram_main`, `vk_main` и `max_main` — примеры значений `bot_key`. Используйте фактические ключи из `config/messenger-bot.php`.

#### Интерактивный режим

1. Найти пользователя по имени.
2. Выбрать включённого бота, если доступно несколько.

Если включён только один бот, он выбирается автоматически.

#### Результат

В таблице отображаются:

| Колонка | Описание |
|---|---|
| ID | Идентификатор токена |
| Название | Название токена |
| Платформа | Telegram, VK или MAX |
| Bot key | Идентификатор бота |
| Создан | Дата создания токена |
| Истекает | Дата окончания срока действия |
| Отозван | Дата отзыва токена |
| Статус | Активен, Истёк или Отозван |

Если срок действия не ограничен, выводится `Без ограничения`.

Если токенов для выбранного пользователя и бота нет, команда сообщает об этом.

### Продление срока действия API-токена

Продлевает срок действия действующих API-токенов пользователя для выбранного бота (`bot_key`).

Команда поддерживает два режима работы:

- **Интерактивный:** пользователь, бот и срок продления выбираются в процессе выполнения команды.
- **С параметрами:** имя пользователя и `bot_key` передаются аргументами, срок продления — опцией `--months`.

Если срок действия токена ещё не истёк, указанное количество месяцев добавляется к текущей дате окончания. Если срок истёк или не установлен, отсчёт начинается с текущей даты.

Отозванные токены не продлеваются.

Продлеваются все действующие токены выбранного пользователя для конкретной пары `platform + bot_key`.

#### Синтаксис

```bash
# Интерактивный режим
php artisan app:token-renew

# С указанием пользователя и бота
php artisan app:token-renew {username} {bot_key}

# С указанием срока продления
php artisan app:token-renew {username} {bot_key} --months=6
```

#### Примеры

```bash
# Интерактивное продление
php artisan app:token-renew

# Продлить Telegram-токен на 1 месяц
php artisan app:token-renew runman1990 telegram_main --months=1

# Продлить VK-токен на 3 месяца
php artisan app:token-renew runman1990 vk_main --months=3

# Продлить MAX-токен на 12 месяцев
php artisan app:token-renew runman1990 max_main --months=12

# Продлить токен на 6 месяцев
php artisan app:token-renew runman1990 telegram_main --months=6
```

`telegram_main`, `vk_main` и `max_main` — примеры значений `bot_key`. Используйте ключи, фактически заданные в `config/messenger-bot.php`.

#### Интерактивный режим

При запуске без аргументов команда предложит:

1. Найти пользователя по имени.
2. Выбрать включённого бота из конфигурации.
3. Выбрать срок продления: 1, 3, 6 или 12 месяцев либо указать собственное значение.

#### Результат

После продления команда выводит количество обновлённых токенов и таблицу с информацией:

- ID токена;
- название;
- платформа;
- `bot_key`;
- новая дата окончания срока действия.

Если действующих токенов для выбранного пользователя и бота нет, команда сообщит об этом.

**Важно:** команда не создаёт новые токены и не меняет значения существующих API-токенов. Она обновляет только поле `expires_at`.

### Отзыв API-токена

Отзывает действующие API-токены пользователя для выбранного бота (`bot_key`).

Команда поддерживает два режима работы:

- **Интерактивный:** пользователь и бот выбираются в процессе выполнения команды.
- **С параметрами:** имя пользователя и `bot_key` передаются аргументами.

Перед отзывом команда показывает найденные токены и запрашивает подтверждение операции.

Отзываются все токены, которые:
- принадлежат выбранному пользователю;
- соответствуют платформе и `bot_key` выбранного бота;
- не были отозваны ранее;
- не истекли либо имеют неограниченный срок действия.

```bash
# Интерактивный режим
php artisan app:token-revoke

# С указанием пользователя и бота
php artisan app:token-revoke {username} {bot_key}
```

Примеры:

```bash
# Интерактивный отзыв
php artisan app:token-revoke

# Отозвать Telegram-токены
php artisan app:token-revoke runman1990 telegram_main

# Отозвать VK-токены
php artisan app:token-revoke runman1990 vk_main

# Отозвать MAX-токены
php artisan app:token-revoke runman1990 max_main
```

`telegram_main`, `vk_main` и `max_main` — примеры значений `bot_key`. Используйте ключи, фактически заданные в `config/messenger-bot.php`.

При запуске без аргументов команда предложит:

1. Найти пользователя по имени.
2. Выбрать включённого бота из конфигурации.

После выбора команда выведет таблицу найденных токенов с их ID, названием, платформой, `bot_key` и датой окончания срока действия.

Перед отзывом потребуется подтвердить операцию. Если пользователь отменит подтверждение, токены останутся без изменений.

Если действующих токенов для выбранного пользователя и бота нет, команда сообщит об этом.

**Важно:** отзыв выполняется только для конкретной пары `platform + bot_key`. Токены других ботов пользователя не затрагиваются. После отзыва API-токен становится недействительным и не может быть повторно активирован.

### Поддерживаемые платформы

| Платформа | Значение |
|---|---|
| Telegram | `telegram` |
| VK | `vk` |
| MAX | `max` |


## Импорт данных

Каждая команда читает CSV из `laravel/app/Console/Commands/Import/csv/`.

| Команда | CSV |
|---|---|
| `app:import:paper_types` | `paper_types.csv` |
| `app:import:book_series` | `book_series.csv` |
| `app:import:publishing_brands` | `publishing_brands.csv` |
| `app:import:publishing_houses` | `publishing_houses.csv` |
| `app:import:authors` | `authors.csv` |
| `app:import:books` | `books.csv` |
| `app:import:book_user_data` | `book_user_data.csv` |
| `app:import:source_product_types` | `source_product_types.csv` |
| `app:import:source_products` | `source_products.csv` |
| `app:import:source_product_user_data` | `source_product_user_data.csv` |
| `app:import:products` | `products.csv` |
| `app:import:product_user_data` | `product_user_data.csv` |
| `app:import:product_prices` | `product_prices.csv` |
| `app:import:product_stocks` | `product_stocks.csv` |
| `app:import:run-all` | все команды по порядку |

Опции (`run-all` и отдельные команды):

| Опция | По умолчанию | Описание |
|---|---|---|
| `--fake` | `1` | не писать в БД |
| `--show-parsing-log` | `1` | подробный лог парсинга |
| `--just-check-parsing` | `1` | только парсинг, без записи |
| `--import-name` | `null` | только одна команда (для `run-all`) |

Пример «боевого» запуска:

```bash
php artisan app:import:run-all --fake=0 --just-check-parsing=0
php artisan app:import:books --fake=0 --just-check-parsing=0
```

## Генерация CQRS-слоя

```bash
php artisan app:make:cqrs {modelName}
```

Создаёт модель, DTO, репозиторий, сервис, команды/запросы, handler'ы,
контроллер, request'ы и ресурсы по стабам из `app/Console/Commands/stubs`.

## Seeder'ы

`php artisan migrate:fresh --seed` запускает `BindingTypeSeeder`, `CitySeeder`,
`ShopSeeder`, `UserSeeder`. Остальные — точечно:

```bash
php artisan db:seed --class=AuthorSeeder
php artisan db:seed --class=BookSeeder
php artisan db:seed --class=PaperTypeSeeder
php artisan db:seed --class=PublishingHouseSeeder
php artisan db:seed --class=PublishingBrandSeeder
php artisan db:seed --class=BookSeriesSeeder
php artisan db:seed --class=SourceProductTypeSeeder
php artisan db:seed --class=SourceProductSeeder
php artisan db:seed --class=ProductSeeder
```

## Фабрики

Фабрики лежат в `laravel/database/factories/` — по одной на каждую модель.

## Тесты

Тесты лежат в `laravel/tests/` — PHPUnit, конфигурация в `laravel/phpunit.xml`

| Каталог | Что покрывает |
|---|---|
| `tests/Unit/` | юнит-тесты без БД: DTO, модели, HTTP-ресурсы, CQRS-маппинг, middleware, правила валидации |
| `tests/Feature/` | интеграционные на реальном pgsql: API-эндпоинты, репозитории, CQRS-шина, структура и каскады БД |

Запуск (Docker, из корня репозитория):

```bash
make test       # весь прогон: Unit + Feature
make cs-fix     # Laravel Pint после правок
```

## Разработка

```bash
make up            # docker compose up -d
make build         # пересобрать контейнеры
make down          # остановить
make php           # shell в php-контейнере
make cs-fix        # Laravel Pint
make test          # PHPUnit
make swagger-generate
```

- Xdebug: `docker compose -f docker-compose.debug.yml up -d --build`
  (порт 9001, serverName `Laravel`, idekey `PHPSTORM`).
- Локально: `cd laravel && composer dev` (serve + queue + pail + vite).

## Структура репозитория

```
laravel-books/
├── laravel/            # приложение Laravel
│   ├── app/CQRS/       # команды, запросы, handler'ы
│   ├── app/Services/   # сервисы
│   ├── app/Repositories/
│   ├── app/Http/       # контроллеры, запросы, ресурсы, фильтры
│   ├── app/Console/Commands/Import/  # импорт CSV
│   ├── database/ # миграции, seeder'ы и фабрики 
│   └── tests/ # PHPUnit: Unit и Feature
├── docker/             # php-fpm и nginx
├── docker-compose.yml
└── docker-compose.debug.yml
```

## Лицензия

MIT — см. [LICENSE](LICENSE).