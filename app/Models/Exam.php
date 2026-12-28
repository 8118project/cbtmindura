<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'subject_id',
        'title',
        'description',
        'duration_minutes',
        'start_time',
        'end_time',
        'total_questions',
        'passing_score',
        'max_attempts',
        'target_type',
        'pgk_scoring_mode',
        'shuffle_questions',
        'shuffle_options',
        'show_result',
        'token',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'total_questions' => 'integer',
            'passing_score' => 'decimal:2',
            'max_attempts' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_result' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'exam_classrooms');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'exam_questions')
            ->withPivot('order_no')
            ->orderBy('exam_questions.order_no');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isAccessibleBy(User $user): bool
    {
        if (! $this->is_published) {
            return false;
        }

        if ($this->target_type === 'all') {
            return true;
        }

        if (! $user->classroom_id) {
            return false;
        }

        return $this->classrooms()->where('classrooms.id', $user->classroom_id)->exists();
    }

    public function availabilityStatus(): string
    {
        $now = now();
        if ($this->start_time && $now->lt($this->start_time)) {
            return 'upcoming';
        }
        if ($this->end_time && $now->gt($this->end_time)) {
            return 'ended';
        }

        return 'active';
    }
}
