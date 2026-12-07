<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $operation
 * @property string $status
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereOperation($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProcessRun whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class ProcessRun extends Model
{
    public const string TABLE_NAME = 'process_runs';

    public const string PARAM_OPERATION = 'operation';

    public const string PARAM_STATUS = 'status';

    protected $fillable = [
        self::PARAM_OPERATION,
        self::PARAM_STATUS,
        Model::UPDATED_AT,
    ];
}
