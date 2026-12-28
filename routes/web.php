<?php

use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Student\ExamPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->isStaff()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('student.dashboard');
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Halaman Admin & Super Admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super_admin,admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Master Kelas / Rombel
        Route::get('/classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
        Route::post('/classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('/classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
        Route::delete('/classrooms/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');

        // Master Mata Pelajaran
        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

        // Manajemen Pengguna (Super Admin: semua role, Admin: siswa)
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/template', [AdminUserController::class, 'downloadTemplate'])->name('users.template');
        Route::post('/users/import', [AdminUserController::class, 'import'])->name('users.import');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        // Bank Soal (PG & PGK) + Import Soal Cerdas
        Route::get('/questions/template', [AdminQuestionController::class, 'downloadTemplate'])->name('questions.template');
        Route::post('/questions/import', [AdminQuestionController::class, 'import'])->name('questions.import');
        Route::resource('questions', AdminQuestionController::class)->except(['show']);

        // Setting & Manajemen Ujian
        Route::resource('exams', AdminExamController::class)->except(['show']);
        Route::post('/exams/{exam}/toggle-publish', [AdminExamController::class, 'togglePublish'])->name('exams.toggle-publish');
        Route::get('/exams/{exam}/questions', [AdminExamController::class, 'questions'])->name('exams.questions');
        Route::post('/exams/{exam}/questions', [AdminExamController::class, 'syncQuestions'])->name('exams.questions.sync');

        // Hasil, Report & Nilai
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [AdminReportController::class, 'print'])->name('reports.print');
        Route::get('/reports/export-csv', [AdminReportController::class, 'exportCsv'])->name('reports.export-csv');
        Route::get('/reports/{attempt}', [AdminReportController::class, 'show'])->name('reports.show');
        Route::delete('/reports/{attempt}', [AdminReportController::class, 'destroyAttempt'])->name('reports.destroy');
    });

// Halaman Client / Siswa
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/dashboard', [ExamPortalController::class, 'dashboard'])->name('student.dashboard');
    Route::get('/exams/{exam}/confirm', [ExamPortalController::class, 'confirm'])->name('student.exams.confirm');
    Route::post('/exams/{exam}/start', [ExamPortalController::class, 'start'])->name('student.exams.start');
    Route::get('/attempts/{attempt}/take', [ExamPortalController::class, 'take'])->name('student.exams.take');
    Route::post('/attempts/{attempt}/save', [ExamPortalController::class, 'saveAnswer'])->name('student.exams.save');
    Route::post('/attempts/{attempt}/submit', [ExamPortalController::class, 'submit'])->name('student.exams.submit');
    Route::get('/attempts/{attempt}/result', [ExamPortalController::class, 'result'])->name('student.exams.result');
});
