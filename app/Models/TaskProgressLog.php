<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskProgressLog extends Model
{
    protected $fillable = [
        'task_id',
        'user_id',
        'log_date',
        'activity',
        'result',
        'progress',
        'obstacle',
        'next_plan',
    ];

    protected $casts = [
        'log_date' => 'date:Y-m-d',
        'progress' => 'integer',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
