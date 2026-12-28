<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Subject;
use App\Services\SimpleExcelService;
use App\Services\SmartQuestionImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $subjects = Subject::withCount([
            'questions',
            'questions as pg_count' => fn ($q) => $q->where('type', Question::TYPE_PG),
            'questions as pgk_count' => fn ($q) => $q->where('type', Question::TYPE_PGK),
        ])->orderByDesc('questions_count')->orderBy('name')->get();

        $isListMode = $request->filled('subject_id')
            || $request->filled('search')
            || $request->filled('type')
            || $request->filled('difficulty')
            || $request->filled('grade')
            || $request->string('show')->toString() === 'all';

        if (! $isListMode) {
            return view('admin.questions.index', [
                'isListMode' => false,
                'subjects' => $subjects,
                'selectedSubject' => null,
                'questions' => null,
                'totalAllQuestions' => $subjects->sum('questions_count'),
            ]);
        }

        $query = Question::with(['subject', 'options'])->latest();

        $selectedSubject = null;
        if ($request->filled('subject_id')) {
            $subjectId = $request->integer('subject_id');
            $query->where('subject_id', $subjectId);
            $selectedSubject = $subjects->firstWhere('id', $subjectId);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->string('difficulty'));
        }
        if ($request->filled('grade')) {
            $grade = $request->integer('grade');
            $query->where('explanation', 'like', "%[Kelas {$grade}]%");
        }
        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where('question_text', 'like', "%{$search}%");
        }

        $questions = $query->paginate(15)->withQueryString();

        return view('admin.questions.index', [
            'isListMode' => true,
            'subjects' => $subjects,
            'selectedSubject' => $selectedSubject,
            'questions' => $questions,
            'totalAllQuestions' => $subjects->sum('questions_count'),
        ]);
    }

    public function create(Request $request): View
    {
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $selectedSubjectId = $request->integer('subject_id');

        return view('admin.questions.form', [
            'question' => null,
            'subjects' => $subjects,
            'selectedSubjectId' => $selectedSubjectId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($request, $validated) {
            $imagePath = null;
            if ($request->hasFile('question_image')) {
                $imagePath = $request->file('question_image')->store('questions', 'public');
            }

            $question = Question::create([
                'subject_id' => $validated['subject_id'],
                'type' => $validated['type'],
                'difficulty' => $validated['difficulty'],
                'question_text' => $validated['question_text'],
                'question_image' => $imagePath,
                'score_weight' => $validated['score_weight'],
                'explanation' => $validated['explanation'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'created_by' => $request->user()->id,
            ]);

            $this->saveOptions($question, $validated['options'], $validated['correct_indices']);
        });

        return redirect()->route('admin.questions.index', ['subject_id' => $validated['subject_id']])
            ->with('success', 'Soal berhasil ditambahkan ke Bank Soal.');
    }

    public function edit(Question $question): View
    {
        $question->load('options');
        $subjects = Subject::orderBy('name')->get();

        return view('admin.questions.form', [
            'question' => $question,
            'subjects' => $subjects,
            'selectedSubjectId' => $question->subject_id,
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($request, $question, $validated) {
            $imagePath = $question->question_image;

            if ($request->boolean('remove_image') && $imagePath) {
                Storage::disk('public')->delete($imagePath);
                $imagePath = null;
            }

            if ($request->hasFile('question_image')) {
                if ($imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('question_image')->store('questions', 'public');
            }

            $question->update([
                'subject_id' => $validated['subject_id'],
                'type' => $validated['type'],
                'difficulty' => $validated['difficulty'],
                'question_text' => $validated['question_text'],
                'question_image' => $imagePath,
                'score_weight' => $validated['score_weight'],
                'explanation' => $validated['explanation'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            $question->options()->delete();
            $this->saveOptions($question, $validated['options'], $validated['correct_indices']);
        });

        return redirect()->route('admin.questions.index', ['subject_id' => $validated['subject_id']])
            ->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        if ($question->question_image) {
            Storage::disk('public')->delete($question->question_image);
        }
        $question->delete();

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function downloadTemplate(Request $request, SimpleExcelService $excel, SmartQuestionImportService $importer): Response
    {
        $rows = $importer->buildTemplateRows();
        $format = strtolower((string) $request->query('format', 'xlsx'));

        if ($format === 'csv') {
            $csv = "\xEF\xBB\xBF";
            foreach ($rows as $row) {
                $csv .= implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $row))."\r\n";
            }

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-bank-soal-min2jepara.csv"',
            ]);
        }

        $binary = $excel->buildXlsx($rows);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-bank-soal-min2jepara.xlsx"',
        ]);
    }

    public function import(Request $request, SmartQuestionImportService $importer): RedirectResponse
    {
        $mode = $request->string('import_mode', 'file')->toString();
        $defaultSubjectId = $request->integer('subject_id') ?: null;
        $userId = $request->user()->id;

        try {
            if ($mode === 'text') {
                $request->validate([
                    'subject_id' => ['required', 'exists:subjects,id'],
                    'raw_text' => ['required', 'string', 'min:10'],
                ], [
                    'subject_id.required' => 'Pilih Mata Pelajaran tujuan terlebih dahulu.',
                    'raw_text.required' => 'Tempelkan teks soal yang ingin di-import.',
                ]);

                $result = $importer->importFromText($request->string('raw_text')->toString(), (int) $defaultSubjectId, $userId);
            } else {
                $request->validate([
                    'file' => ['required', 'file', 'max:15360'],
                    'subject_id' => ['nullable', 'exists:subjects,id'],
                ], [
                    'file.required' => 'Pilih file Excel (.xlsx), CSV, atau Word (.docx) terlebih dahulu.',
                ]);

                $file = $request->file('file');
                $ext = strtolower($file->getClientOriginalExtension());

                if (in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
                    $result = $importer->importFromSpreadsheet($file->getRealPath(), $ext, $defaultSubjectId, $userId);
                } elseif ($ext === 'docx') {
                    if (! $defaultSubjectId) {
                        return back()->with('error', 'Untuk file Word (.docx), silakan pilih Mata Pelajaran tujuan terlebih dahulu.');
                    }
                    $result = $importer->importFromDocx($file->getRealPath(), $defaultSubjectId, $userId);
                } else {
                    return back()->with('error', 'Format file tidak didukung. Gunakan .xlsx, .csv, atau .docx.');
                }
            }
        } catch (\Throwable $e) {
            return back()->with('error', 'Import gagal: '.$e->getMessage());
        }

        if ($result['inserted'] === 0 && $result['skipped'] === 0) {
            return back()->with('error', 'Tidak ada soal valid yang terbaca. Pastikan setiap soal memiliki minimal 2 opsi (A, B, ...) dan kunci jawaban.');
        }

        return back()->with(
            'success',
            "Import Soal Cerdas selesai! Masuk: {$result['inserted']} soal (PG: {$result['pg']}, PGK: {$result['pgk']}), Dilewati/Duplikat: {$result['skipped']}."
        );
    }

    protected function validateQuestion(Request $request): array
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'type' => ['required', 'in:pg,pgk'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'question_text' => ['required', 'string'],
            'question_image' => ['nullable', 'image', 'max:2048'],
            'score_weight' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'explanation' => ['nullable', 'string'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['nullable', 'string'],
            'correct_pg' => ['nullable', 'integer'],
            'correct_pgk' => ['nullable', 'array'],
            'correct_pgk.*' => ['integer'],
        ]);

        // Filter non-empty options while keeping original indices
        $filteredOptions = [];
        foreach ($data['options'] as $idx => $text) {
            $trimmed = trim((string) $text);
            if ($trimmed !== '') {
                $filteredOptions[$idx] = $trimmed;
            }
        }

        if (count($filteredOptions) < 2) {
            back()->withErrors(['options' => 'Minimal harus ada 2 pilihan jawaban yang diisi.'])->withInput()->throwResponse();
        }

        if ($data['type'] === Question::TYPE_PG) {
            $correctIdx = $data['correct_pg'] ?? null;
            if ($correctIdx === null || ! array_key_exists($correctIdx, $filteredOptions)) {
                back()->withErrors(['correct_pg' => 'Pilih 1 kunci jawaban yang valid untuk Pilihan Ganda.'])->withInput()->throwResponse();
            }
            $correctIndices = [(int) $correctIdx];
        } else {
            $correctIndices = collect($data['correct_pgk'] ?? [])
                ->map(fn ($v) => (int) $v)
                ->filter(fn ($v) => array_key_exists($v, $filteredOptions))
                ->unique()
                ->values()
                ->all();

            if (count($correctIndices) < 1) {
                back()->withErrors(['correct_pgk' => 'Pilih minimal 1 (disarankan 2+) kunci jawaban untuk Pilihan Ganda Kompleks.'])->withInput()->throwResponse();
            }
        }

        $data['options'] = $filteredOptions;
        $data['correct_indices'] = $correctIndices;

        return $data;
    }

    protected function saveOptions(Question $question, array $options, array $correctIndices): void
    {
        $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
        $order = 0;

        foreach ($options as $originalIdx => $text) {
            $question->options()->create([
                'label' => $labels[$order] ?? (string) ($order + 1),
                'option_text' => $text,
                'is_correct' => in_array((int) $originalIdx, $correctIndices, true),
                'sort_order' => $order + 1,
            ]);
            $order++;
        }
    }
}
