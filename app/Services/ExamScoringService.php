<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

class ExamScoringService
{
    /**
     * Evaluate and finalize an exam attempt (supports PG and PGK exact/partial).
     */
    public function finalizeAttempt(ExamAttempt $attempt, string $status = ExamAttempt::STATUS_SUBMITTED): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $status) {
            $attempt->load(['exam', 'answers']);
            $exam = $attempt->exam;

            $questionIds = $attempt->question_order ?? [];
            $questions = Question::with('options')
                ->whereIn('id', $questionIds)
                ->get()
                ->keyBy('id');

            $answersByQuestion = $attempt->answers->keyBy('question_id');

            $totalQuestions = count($questionIds);
            $totalAnswered = 0;
            $totalCorrect = 0;
            $totalWrong = 0;
            $rawScore = 0.0;
            $maxScore = 0.0;

            foreach ($questionIds as $questionId) {
                $question = $questions->get($questionId);
                if (! $question) {
                    continue;
                }

                $weight = (float) $question->score_weight;
                $maxScore += $weight;

                $answer = $answersByQuestion->get($questionId);
                $selectedIds = collect($answer?->selected_option_ids ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $correctIds = $question->options
                    ->where('is_correct', true)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                if (count($selectedIds) > 0) {
                    $totalAnswered++;
                }

                [$isCorrect, $earned] = $this->evaluateQuestion(
                    $question->type,
                    $selectedIds,
                    $correctIds,
                    $weight,
                    $exam->pgk_scoring_mode ?? 'exact'
                );

                if ($isCorrect) {
                    $totalCorrect++;
                } else {
                    $totalWrong++;
                }

                $rawScore += $earned;

                if ($answer) {
                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_earned' => round($earned, 2),
                    ]);
                } else {
                    ExamAnswer::create([
                        'attempt_id' => $attempt->id,
                        'question_id' => $questionId,
                        'selected_option_ids' => [],
                        'is_doubtful' => false,
                        'is_correct' => false,
                        'score_earned' => 0,
                    ]);
                }
            }

            $finalScore = $maxScore > 0 ? round(($rawScore / $maxScore) * 100, 2) : 0.0;

            $attempt->update([
                'status' => $status,
                'finished_at' => now(),
                'total_questions' => $totalQuestions,
                'total_answered' => $totalAnswered,
                'total_correct' => $totalCorrect,
                'total_wrong' => $totalWrong,
                'raw_score' => round($rawScore, 2),
                'max_score' => round($maxScore, 2),
                'final_score' => $finalScore,
                'is_passed' => $finalScore >= (float) $exam->passing_score,
            ]);

            return $attempt->fresh(['exam.subject', 'user.classroom', 'answers']);
        });
    }

    /**
     * @param  array<int>  $selectedIds
     * @param  array<int>  $correctIds
     * @return array{0: bool, 1: float}
     */
    public function evaluateQuestion(
        string $type,
        array $selectedIds,
        array $correctIds,
        float $weight,
        string $pgkMode = 'exact'
    ): array {
        if (empty($selectedIds) || empty($correctIds)) {
            return [false, 0.0];
        }

        if ($type === Question::TYPE_PG) {
            $isExact = count($selectedIds) === 1 && in_array($selectedIds[0], $correctIds, true);

            return [$isExact, $isExact ? $weight : 0.0];
        }

        // Pilihan Ganda Kompleks (PGK)
        $isExact = $selectedIds === $correctIds;
        if ($pgkMode === 'exact' || $isExact) {
            return [$isExact, $isExact ? $weight : 0.0];
        }

        // Partial scoring: (benar dipilih - salah dipilih) / jumlah kunci benar * bobot (min 0)
        $matchedCorrect = count(array_intersect($selectedIds, $correctIds));
        $pickedWrong = count(array_diff($selectedIds, $correctIds));
        $ratio = max(0.0, ($matchedCorrect - $pickedWrong) / count($correctIds));
        $earned = round($weight * $ratio, 2);

        return [$isExact, $earned];
    }
}
