<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $completedQuery = ExamAttempt::whereIn('status', [
            ExamAttempt::STATUS_SUBMITTED,
            ExamAttempt::STATUS_TIMEOUT,
        ]);

        $ongoingAttempts = ExamAttempt::with(['user.classroom', 'exam.subject'])
            ->where('status', ExamAttempt::STATUS_IN_PROGRESS)
            ->where('expires_at', '>', now())
            ->latest('started_at')
            ->limit(8)
            ->get();

        $stats = [
            'subjects' => Subject::count(),
            'questions' => Question::count(),
            'questions_pg' => Question::where('type', Question::TYPE_PG)->count(),
            'questions_pgk' => Question::where('type', Question::TYPE_PGK)->count(),
            'exams' => Exam::count(),
            'exams_published' => Exam::where('is_published', true)->count(),
            'students' => User::where('role', User::ROLE_USER)->count(),
            'classrooms' => Classroom::count(),
            'attempts_completed' => (clone $completedQuery)->count(),
            'attempts_passed' => (clone $completedQuery)->where('is_passed', true)->count(),
            'attempts_ongoing' => $ongoingAttempts->count(),
            'avg_score' => round((float) (clone $completedQuery)->avg('final_score'), 2),
        ];

        $recentAttempts = ExamAttempt::with(['user.classroom', 'exam.subject'])
            ->whereIn('status', [ExamAttempt::STATUS_SUBMITTED, ExamAttempt::STATUS_TIMEOUT])
            ->latest('finished_at')
            ->limit(15)
            ->get();

        $activeExams = Exam::with('subject')
            ->withCount('questions')
            ->where('is_published', true)
            ->latest()
            ->limit(5)
            ->get();

        $subjectBreakdown = Subject::withCount('questions')
            ->orderByDesc('questions_count')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentAttempts',
            'activeExams',
            'ongoingAttempts',
            'subjectBreakdown'
        ));
    }
}
