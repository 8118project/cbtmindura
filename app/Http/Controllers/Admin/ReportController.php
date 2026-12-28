<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request);

        $allForStats = (clone $query)->get();
        $summary = [
            'total' => $allForStats->count(),
            'passed' => $allForStats->where('is_passed', true)->count(),
            'failed' => $allForStats->where('is_passed', false)->count(),
            'avg' => $allForStats->count() ? round((float) $allForStats->avg('final_score'), 2) : 0,
            'max' => $allForStats->count() ? round((float) $allForStats->max('final_score'), 2) : 0,
            'min' => $allForStats->count() ? round((float) $allForStats->min('final_score'), 2) : 0,
        ];

        $attempts = $query->paginate(25)->withQueryString();
        $exams = Exam::with('subject')->orderBy('title')->get();
        $subjects = Subject::orderBy('name')->get();
        $classrooms = Classroom::orderBy('grade_level')->orderBy('name')->get();

        return view('admin.reports.index', compact('attempts', 'summary', 'exams', 'subjects', 'classrooms'));
    }

    public function show(ExamAttempt $attempt): View
    {
        $attempt->load(['user.classroom', 'exam.subject', 'answers.question.options']);

        return view('admin.reports.show', compact('attempt'));
    }

    public function print(Request $request): View
    {
        $attempts = $this->filteredQuery($request)->get();
        $selectedExam = $request->filled('exam_id') ? Exam::with('subject')->find($request->integer('exam_id')) : null;
        $selectedClassroom = $request->filled('classroom_id') ? Classroom::find($request->integer('classroom_id')) : null;

        return view('admin.reports.print', compact('attempts', 'selectedExam', 'selectedClassroom'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $attempts = $this->filteredQuery($request)->get();
        $filename = 'laporan-nilai-min2jepara-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($attempts) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar rapi di Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No',
                'NISN/Username',
                'Nama Siswa',
                'Kelas',
                'Mata Pelajaran',
                'Judul Ujian',
                'Percobaan Ke',
                'Benar',
                'Salah',
                'Total Soal',
                'Nilai Akhir',
                'KKM',
                'Status',
                'Waktu Selesai',
            ]);

            foreach ($attempts as $index => $item) {
                fputcsv($handle, [
                    $index + 1,
                    $item->user->username ?? '-',
                    $item->user->name ?? '-',
                    $item->user->classroom->name ?? '-',
                    $item->exam->subject->name ?? '-',
                    $item->exam->title ?? '-',
                    $item->attempt_number,
                    $item->total_correct,
                    $item->total_wrong,
                    $item->total_questions,
                    $item->final_score,
                    $item->exam->passing_score ?? 0,
                    $item->is_passed ? 'TUNTAS' : 'BELUM TUNTAS',
                    optional($item->finished_at)->format('d/m/Y H:i'),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroyAttempt(ExamAttempt $attempt): RedirectResponse
    {
        $attempt->delete();

        return back()->with('success', 'Data pengerjaan siswa berhasil dihapus (siswa dapat mengerjakan ulang sesuai kuota).');
    }

    protected function filteredQuery(Request $request)
    {
        $query = ExamAttempt::with(['user.classroom', 'exam.subject'])
            ->whereIn('status', [ExamAttempt::STATUS_SUBMITTED, ExamAttempt::STATUS_TIMEOUT])
            ->latest('finished_at');

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }
        if ($request->filled('subject_id')) {
            $subjectId = $request->integer('subject_id');
            $query->whereHas('exam', fn ($q) => $q->where('subject_id', $subjectId));
        }
        if ($request->filled('classroom_id')) {
            $classroomId = $request->integer('classroom_id');
            $query->whereHas('user', fn ($q) => $q->where('classroom_id', $classroomId));
        }
        if ($request->filled('passed')) {
            $query->where('is_passed', $request->string('passed') === '1');
        }
        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
