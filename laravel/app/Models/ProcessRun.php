<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
