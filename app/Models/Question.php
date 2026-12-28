<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    public const TYPE_PG = 'pg';
    public const TYPE_PGK = 'pgk';

    protected $fillable = [
        'subject_id',
        'type',
        'difficulty',
        'question_text',
        'question_image',
        'score_weight',
        'explanation',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'score_weight' => 'decimal:2',
            'is_active' => 'boolean',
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

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function exams(): BelongsToMany
    {
        return $this->belongsToMany(Exam::class, 'exam_questions')->withPivot('order_no');
    }

    public function isPgk(): bool
    {
        return $this->type === self::TYPE_PGK;
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_PGK ? 'Pilihan Ganda Kompleks' : 'Pilihan Ganda';
    }

    public function difficultyLabel(): string
    {
        return match ($this->difficulty) {
            'easy' => 'Mudah',
            'hard' => 'Sulit',
            default => 'Sedang',
        };
    }
}
