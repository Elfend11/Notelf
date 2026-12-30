<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Task extends Model
{
    public const STATUSES = ['belum', 'sedang', 'menunggu', 'selesai'];

    public const STATUS_LABELS = [
        'belum' => 'Belum Dimulai',
        'sedang' => 'Sedang Dikerjakan',
        'menunggu' => 'Menunggu',
        'selesai' => 'Selesai',
    ];

    protected $fillable = [
        'user_id',
        'course_id',
        'title',
        'course_name',
        'description',
        'deadline',
        'status',
        'progress',
        'completed_at',
    ];

    protected $casts = [
        'deadline' => 'date:Y-m-d',
        'completed_at' => 'datetime',
        'progress' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TaskProgressLog::class)
            ->orderByDesc('log_date')
            ->orderByDesc('id');
    }

    public function latestLog(): HasOne
    {
        return $this->hasOne(TaskProgressLog::class)->ofMany([
            'log_date' => 'max',
            'id' => 'max',
        ]);
    }
}
