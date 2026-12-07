<?php

namespace App\Models;

use App\Http\Resources\Users\UserResource;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $token_hash
 * @property-read Collection<int, \App\Models\ApiToken> $apiTokens
 * @property-read int|null $api_tokens_count
 * @property-read Collection<int, \App\Models\MessengerAccount> $messengerAccounts
 * @property-read int|null $messenger_accounts_count
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, \App\Models\Role> $roles
 * @property-read int|null $roles_count
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereTokenHash($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @mixin \Eloquent
 */
#[UseResource(UserResource::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const string TABLE_NAME = 'users';

    public const string PARAM_ID = 'id';

    public const string PARAM_NAME = 'name';

    public const string PARAM_USERNAME = 'username';

    public const string PARAM_EMAIL = 'email';

    public const string PARAM_EMAIL_VERIFIED_AT = 'email_verified_at';

    public const string PARAM_PASSWORD = 'password';

    public const string PARAM_REMEMBER_TOKEN = 'remember_token';

    public const string PARAM_TOKEN_HASH = 'token_hash';

    public const string PARAM_IS_ACTIVE = 'is_active';

    protected $table = self::TABLE_NAME;

    protected $fillable = [
        self::PARAM_NAME,
        self::PARAM_EMAIL,
        self::PARAM_PASSWORD,
    ];

    protected $hidden = [
        self::PARAM_PASSWORD,
        self::PARAM_REMEMBER_TOKEN,
        self::PARAM_EMAIL_VERIFIED_AT,
        self::PARAM_TOKEN_HASH,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::PARAM_EMAIL_VERIFIED_AT => 'datetime',
            self::PARAM_PASSWORD => 'hashed',
            self::PARAM_TOKEN_HASH => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }

    public function hasRole(string $role): bool
    {
        return $this->roles->contains('code', $role);
    }

    public function hasAnyRole(string ...$roles): bool
    {
        return $this->roles->contains(
            fn (Role $userRole) => in_array($userRole->code, $roles, true)
        );
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function messengerAccounts(): HasMany
    {
        return $this->hasMany(MessengerAccount::class);
    }
}
