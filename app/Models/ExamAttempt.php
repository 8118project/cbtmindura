<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_TIMEOUT = 'timeout';

    protected $fillable = [
        'exam_id',
        'user_id',
        'attempt_number',
        'started_at',
        'expires_at',
        'finished_at',
        'status',
        'question_order',
        'option_orders',
        'total_questions',
        'total_answered',
        'total_correct',
        'total_wrong',
        'raw_score',
        'max_score',
        'final_score',
        'is_passed',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'finished_at' => 'datetime',
            'question_order' => 'array',
            'option_orders' => 'array',
            'total_questions' => 'integer',
            'total_answered' => 'integer',
            'total_correct' => 'integer',
            'total_wrong' => 'integer',
            'raw_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'attempt_id');
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function remainingSeconds(): int
    {
        if (! $this->isInProgress()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }
}
