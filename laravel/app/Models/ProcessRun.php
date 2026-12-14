<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $operation
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 * @property string|null $comment
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereComment($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereOperation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class ProcessRun extends Model
{
    public const string TABLE_NAME = 'process_runs';

    public const string PARAM_OPERATION = 'operation';

    public const string PARAM_STATUS = 'status';

    public const string PARAM_COMMENT = 'comment';

    protected $fillable = [
        self::PARAM_OPERATION,
        self::PARAM_STATUS,
        Model::UPDATED_AT,
    ];
}
