<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\ExamScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user()->load('classroom');

        $exams = Exam::with(['subject', 'classrooms'])
            ->withCount('questions')
            ->where('is_published', true)
            ->where(function ($q) use ($user) {
                $q->where('target_type', 'all');
                if ($user->classroom_id) {
                    $q->orWhereHas('classrooms', fn ($cq) => $cq->where('classrooms.id', $user->classroom_id));
                }
            })
            ->latest()
            ->get();

        $myAttempts = ExamAttempt::with('exam.subject')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $attemptsByExam = $myAttempts->groupBy('exam_id');

        return view('student.dashboard', compact('user', 'exams', 'myAttempts', 'attemptsByExam'));
    }

    public function confirm(Request $request, Exam $exam): View|RedirectResponse
    {
        $user = $request->user();
        if (! $exam->isAccessibleBy($user)) {
            return redirect()->route('student.dashboard')->with('error', 'Ujian ini tidak tersedia untuk kelas Anda.');
        }

        $exam->load('subject')->loadCount('questions');

        $activeAttempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->where('status', ExamAttempt::STATUS_IN_PROGRESS)
            ->first();

        if ($activeAttempt) {
            return redirect()->route('student.exams.take', $activeAttempt);
        }

        $usedAttempts = ExamAttempt::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->count();

        return view('student.confirm', compact('exam', 'usedAttempts'));
    }

    public function start(Request $request, Exam $exam): RedirectResponse
    {
        $user = $request->user();
        if (! $exam->isAccessibleBy($user)) {
            return redirect()->route('student.dashboard')->with('error', 'Ujian ini tidak tersedia untuk akun Anda.');
        }

        // Resume if already in progress
        $existing = ExamAttempt::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->where('status', ExamAttempt::STATUS_IN_PROGRESS)
            ->first();

        if ($existing) {
            return redirect()->route('student.exams.take', $existing);
        }

        $status = $exam->availabilityStatus();
        if ($status === 'upcoming') {
            return back()->with('error', 'Ujian belum dimulai.');
        }
        if ($status === 'ended') {
            return back()->with('error', 'Waktu pelaksanaan ujian sudah berakhir.');
        }

        $usedAttempts = ExamAttempt::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->count();

        if ($usedAttempts >= $exam->max_attempts) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Anda sudah mencapai batas maksimal percobaan untuk ujian ini.');
        }

        if ($exam->token) {
            $inputToken = strtoupper(trim((string) $request->input('token')));
            if ($inputToken !== strtoupper($exam->token)) {
                return back()->withInput()->with('error', 'Token ujian tidak sesuai.');
            }
        }

        $questions = $exam->questions()->with('options')->get();
        if ($questions->isEmpty()) {
            return back()->with('error', 'Soal ujian belum tersedia. Hubungi Guru/Admin.');
        }

        $orderedQuestions = $exam->shuffle_questions ? $questions->shuffle() : $questions;
        $questionOrder = $orderedQuestions->pluck('id')->values()->all();

        $optionOrders = [];
        foreach ($orderedQuestions as $question) {
            $opts = $exam->shuffle_options ? $question->options->shuffle() : $question->options;
            $optionOrders[$question->id] = $opts->pluck('id')->values()->all();
        }

        $startedAt = now();
        $expiresAt = $startedAt->copy()->addMinutes($exam->duration_minutes);
        if ($exam->end_time && $exam->end_time->lt($expiresAt)) {
            $expiresAt = $exam->end_time->copy();
        }

        $attempt = ExamAttempt::create([
            'exam_id' => $exam->id,
            'user_id' => $user->id,
            'attempt_number' => $usedAttempts + 1,
            'started_at' => $startedAt,
            'expires_at' => $expiresAt,
            'status' => ExamAttempt::STATUS_IN_PROGRESS,
            'question_order' => $questionOrder,
            'option_orders' => $optionOrders,
            'total_questions' => count($questionOrder),
        ]);

        return redirect()->route('student.exams.take', $attempt);
    }

    public function take(Request $request, ExamAttempt $attempt, ExamScoringService $scorer): View|RedirectResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! $attempt->isInProgress()) {
            return redirect()->route('student.exams.result', $attempt);
        }

        if ($attempt->remainingSeconds() <= 0) {
            $scorer->finalizeAttempt($attempt, ExamAttempt::STATUS_TIMEOUT);

            return redirect()->route('student.exams.result', $attempt)
                ->with('info', 'Waktu ujian telah habis. Jawaban Anda otomatis dikumpulkan.');
        }

        $attempt->load(['exam.subject', 'answers']);
        $questionIds = $attempt->question_order ?? [];

        $questionsMap = Question::with('options')
            ->whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        $answersMap = $attempt->answers->keyBy('question_id');
        $optionOrders = $attempt->option_orders ?? [];

        $items = [];
        foreach ($questionIds as $idx => $qid) {
            $question = $questionsMap->get($qid);
            if (! $question) {
                continue;
            }

            $optOrder = $optionOrders[$qid] ?? $question->options->pluck('id')->all();
            $optsById = $question->options->keyBy('id');
            $orderedOptions = [];
            foreach ($optOrder as $oid) {
                if ($optsById->has($oid)) {
                    $orderedOptions[] = $optsById->get($oid);
                }
            }

            $ans = $answersMap->get($qid);
            $items[] = [
                'number' => $idx + 1,
                'question' => $question,
                'options' => $orderedOptions,
                'selected' => collect($ans?->selected_option_ids ?? [])->map(fn ($id) => (int) $id)->all(),
                'is_doubtful' => (bool) ($ans?->is_doubtful ?? false),
            ];
        }

        return view('student.take', [
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'items' => $items,
            'remainingSeconds' => $attempt->remainingSeconds(),
        ]);
    }

    public function saveAnswer(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if (! $attempt->isInProgress() || $attempt->remainingSeconds() <= 0) {
            return response()->json(['ok' => false, 'expired' => true, 'message' => 'Waktu ujian telah berakhir.'], 422);
        }

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'selected_option_ids' => ['nullable', 'array'],
            'selected_option_ids.*' => ['integer'],
            'is_doubtful' => ['nullable', 'boolean'],
        ]);

        $questionId = (int) $data['question_id'];
        if (! in_array($questionId, $attempt->question_order ?? [], true)) {
            return response()->json(['ok' => false, 'message' => 'Soal tidak valid untuk sesi ini.'], 422);
        }

        $question = Question::with('options')->findOrFail($questionId);
        $validOptionIds = $question->options->pluck('id')->all();

        $selected = collect($data['selected_option_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => in_array($id, $validOptionIds, true))
            ->unique()
            ->values()
            ->all();

        if ($question->type === Question::TYPE_PG && count($selected) > 1) {
            $selected = [$selected[0]];
        }

        ExamAnswer::updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $questionId],
            [
                'selected_option_ids' => $selected,
                'is_doubtful' => (bool) ($data['is_doubtful'] ?? false),
            ]
        );

        return response()->json([
            'ok' => true,
            'remaining_seconds' => $attempt->remainingSeconds(),
        ]);
    }

    public function submit(Request $request, ExamAttempt $attempt, ExamScoringService $scorer): RedirectResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($attempt->isInProgress()) {
            $status = $attempt->remainingSeconds() <= 0
                ? ExamAttempt::STATUS_TIMEOUT
                : ExamAttempt::STATUS_SUBMITTED;

            $scorer->finalizeAttempt($attempt, $status);
        }

        return redirect()->route('student.exams.result', $attempt)
            ->with('success', 'Ujian selesai! Jawaban Anda telah disimpan.');
    }

    public function result(Request $request, ExamAttempt $attempt): View|RedirectResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($attempt->isInProgress()) {
            return redirect()->route('student.exams.take', $attempt);
        }

        $attempt->load(['exam.subject', 'user.classroom', 'answers.question.options']);

        return view('student.result', compact('attempt'));
    }
}
