<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $query = Exam::with(['subject', 'classrooms'])
            ->withCount(['questions', 'attempts'])
            ->latest();

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        $exams = $query->paginate(15)->withQueryString();
        $subjects = Subject::orderBy('name')->get();

        return view('admin.exams.index', compact('exams', 'subjects'));
    }

    public function create(): View
    {
        $subjects = Subject::where('is_active', true)
            ->withCount(['questions' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();
        $classrooms = Classroom::where('is_active', true)->orderBy('grade_level')->orderBy('name')->get();

        return view('admin.exams.form', [
            'exam' => null,
            'subjects' => $subjects,
            'classrooms' => $classrooms,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateExam($request);

        $exam = Exam::create([
            'subject_id' => $data['subject_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'passing_score' => $data['passing_score'],
            'max_attempts' => $data['max_attempts'],
            'target_type' => $data['target_type'],
            'pgk_scoring_mode' => $data['pgk_scoring_mode'],
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'show_result' => $request->boolean('show_result'),
            'token' => ! empty($data['token']) ? strtoupper(trim($data['token'])) : null,
            'is_published' => $request->boolean('is_published'),
            'created_by' => $request->user()->id,
        ]);

        if ($data['target_type'] === 'classroom') {
            $exam->classrooms()->sync($data['classroom_ids'] ?? []);
        }

        // Auto-attach N random questions if auto_question_count is filled
        $autoCount = (int) ($data['auto_question_count'] ?? 0);
        if ($autoCount > 0) {
            $pickedCount = $this->attachRandomQuestions($exam, $autoCount, $data['question_grade_filter'] ?? null);

            return redirect()->route('admin.exams.index')
                ->with('success', "Ujian berhasil dibuat dan langsung terisi {$pickedCount} soal acak dari Bank Soal.");
        }

        return redirect()->route('admin.exams.questions', $exam)
            ->with('success', 'Pengaturan ujian berhasil dibuat. Silakan pilih soal untuk ujian ini.');
    }

    public function edit(Exam $exam): View
    {
        $exam->load('classrooms')->loadCount('questions');
        $subjects = Subject::withCount(['questions' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();
        $classrooms = Classroom::where('is_active', true)->orderBy('grade_level')->orderBy('name')->get();

        return view('admin.exams.form', compact('exam', 'subjects', 'classrooms'));
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $data = $this->validateExam($request);

        $exam->update([
            'subject_id' => $data['subject_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'passing_score' => $data['passing_score'],
            'max_attempts' => $data['max_attempts'],
            'target_type' => $data['target_type'],
            'pgk_scoring_mode' => $data['pgk_scoring_mode'],
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'show_result' => $request->boolean('show_result'),
            'token' => ! empty($data['token']) ? strtoupper(trim($data['token'])) : null,
            'is_published' => $request->boolean('is_published'),
        ]);

        if ($data['target_type'] === 'classroom') {
            $exam->classrooms()->sync($data['classroom_ids'] ?? []);
        } else {
            $exam->classrooms()->detach();
        }

        $autoCount = (int) ($data['auto_question_count'] ?? 0);
        if ($autoCount > 0) {
            $pickedCount = $this->attachRandomQuestions($exam, $autoCount, $data['question_grade_filter'] ?? null);

            return redirect()->route('admin.exams.index')
                ->with('success', "Pengaturan ujian diperbarui dan soal diisi ulang acak sebanyak {$pickedCount} soal.");
        }

        return redirect()->route('admin.exams.index')
            ->with('success', 'Pengaturan ujian berhasil diperbarui.');
    }

    public function destroy(Exam $exam): RedirectResponse
    {
        $exam->delete();

        return redirect()->route('admin.exams.index')
            ->with('success', 'Ujian berhasil dihapus.');
    }

    public function togglePublish(Exam $exam): RedirectResponse
    {
        if (! $exam->is_published && $exam->questions()->count() === 0) {
            return back()->with('error', 'Tidak dapat mempublikasikan ujian yang belum memiliki soal.');
        }

        $exam->update(['is_published' => ! $exam->is_published]);

        return back()->with('success', $exam->is_published ? 'Ujian berhasil dipublikasikan.' : 'Ujian diubah ke draft.');
    }

    public function questions(Exam $exam): View
    {
        $exam->load(['subject', 'questions']);
        $selectedIds = $exam->questions->pluck('id')->all();

        $availableQuestions = Question::with('options')
            ->where('subject_id', $exam->subject_id)
            ->where('is_active', true)
            ->latest()
            ->get();

        return view('admin.exams.questions', compact('exam', 'availableQuestions', 'selectedIds'));
    }

    public function syncQuestions(Request $request, Exam $exam): RedirectResponse
    {
        if ($request->filled('random_count')) {
            $count = max(1, $request->integer('random_count'));
            $ids = Question::where('subject_id', $exam->subject_id)
                ->where('is_active', true)
                ->inRandomOrder()
                ->limit($count)
                ->pluck('id')
                ->all();
        } else {
            $ids = collect($request->input('question_ids', []))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        $syncData = [];
        foreach ($ids as $index => $qid) {
            $syncData[$qid] = ['order_no' => $index + 1];
        }

        $exam->questions()->sync($syncData);
        $exam->update(['total_questions' => count($ids)]);

        return redirect()->route('admin.exams.questions', $exam)
            ->with('success', 'Daftar soal ujian berhasil disimpan ('.count($ids).' soal).');
    }

    protected function attachRandomQuestions(Exam $exam, int $count, ?int $gradeFilter = null): int
    {
        $query = Question::where('subject_id', $exam->subject_id)
            ->where('is_active', true);

        if ($gradeFilter) {
            $query->where('explanation', 'like', "%[Kelas {$gradeFilter}]%");
        }

        $ids = $query->inRandomOrder()->limit($count)->pluck('id')->all();

        $syncData = [];
        foreach ($ids as $index => $qid) {
            $syncData[$qid] = ['order_no' => $index + 1];
        }

        $exam->questions()->sync($syncData);
        $exam->update(['total_questions' => count($ids)]);

        return count($ids);
    }

    protected function validateExam(Request $request): array
    {
        return $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'start_time' => ['nullable', 'date'],
            'end_time' => ['nullable', 'date', 'after_or_equal:start_time'],
            'passing_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'target_type' => ['required', 'in:all,classroom'],
            'classroom_ids' => ['required_if:target_type,classroom', 'array'],
            'classroom_ids.*' => ['exists:classrooms,id'],
            'pgk_scoring_mode' => ['required', 'in:exact,partial'],
            'token' => ['nullable', 'string', 'max:16'],
            'auto_question_count' => ['nullable', 'integer', 'min:1', 'max:200'],
            'question_grade_filter' => ['nullable', 'integer', 'min:1', 'max:6'],
        ], [
            'classroom_ids.required_if' => 'Pilih minimal 1 kelas jika target peserta adalah Kelas Tertentu.',
        ]);
    }
}
