<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Tao309\MessengerBot\Enums\MessengerPlatform;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $api_token_id
 * @property MessengerPlatform $platform telegram, max, vk
 * @property string $external_id Внешний ID пользователя в мессенджере
 * @property string $bot_key
 * @property string|null $username
 * @property string|null $first_name
 * @property Carbon|null $linked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Models\ApiToken|null $apiToken
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereApiTokenId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereBotKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereExternalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereFirstName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereLinkedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount wherePlatform($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MessengerAccount whereUsername($value)
 * @mixin \Eloquent
 */
class MessengerAccount extends Model
{
    protected $fillable = [
        'user_id',
        'platform',
        'bot_key',
        'api_token_id',
        'external_id',
        'username',
        'first_name',
        'linked_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => MessengerPlatform::class,
            'linked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function apiToken(): BelongsTo
    {
        return $this->belongsTo(ApiToken::class);
    }
}
