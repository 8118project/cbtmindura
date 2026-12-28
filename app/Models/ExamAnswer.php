<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAnswer extends Model
{
    protected $fillable = [
        'attempt_id',
        'question_id',
        'selected_option_ids',
        'is_doubtful',
        'is_correct',
        'score_earned',
    ];

    protected function casts(): array
    {
        return [
            'selected_option_ids' => 'array',
            'is_doubtful' => 'boolean',
            'is_correct' => 'boolean',
            'score_earned' => 'decimal:2',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
