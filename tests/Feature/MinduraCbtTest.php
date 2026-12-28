<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\SimpleExcelService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MinduraCbtTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_by_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/logout');

        $this->post('/login', [
            'username' => '2026001',
            'password' => '123456',
        ])->assertRedirect(route('student.dashboard'));
    }

    public function test_student_cannot_access_admin_panel(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = User::where('username', '2026001')->firstOrFail();

        $this->actingAs($student)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_full_cbt_flow_with_pg_and_pgk_scoring(): void
    {
        $this->seed(DatabaseSeeder::class);

        $student = User::where('username', '2026001')->firstOrFail();
        $exam = Exam::with('questions.options')->firstOrFail();

        // Student sees exam on dashboard
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee($exam->title);

        // Student starts exam
        $startRes = $this->actingAs($student)->post(route('student.exams.start', $exam));
        $attempt = ExamAttempt::where('user_id', $student->id)->where('exam_id', $exam->id)->firstOrFail();
        $startRes->assertRedirect(route('student.exams.take', $attempt));

        // Open take page
        $this->actingAs($student)
            ->get(route('student.exams.take', $attempt))
            ->assertOk();

        // Answer all questions correctly (both PG and PGK)
        foreach ($exam->questions as $question) {
            $correctIds = $question->options->where('is_correct', true)->pluck('id')->values()->all();

            $this->actingAs($student)
                ->postJson(route('student.exams.save', $attempt), [
                    'question_id' => $question->id,
                    'selected_option_ids' => $correctIds,
                    'is_doubtful' => false,
                ])
                ->assertOk()
                ->assertJson(['ok' => true]);
        }

        // Submit exam
        $this->actingAs($student)
            ->post(route('student.exams.submit', $attempt))
            ->assertRedirect(route('student.exams.result', $attempt));

        $attempt->refresh();
        $this->assertEquals(ExamAttempt::STATUS_SUBMITTED, $attempt->status);
        $this->assertEquals(100.0, (float) $attempt->final_score);
        $this->assertTrue($attempt->is_passed);

        // Result page shows score
        $this->actingAs($student)
            ->get(route('student.exams.result', $attempt))
            ->assertOk()
            ->assertSee('100.0');

        // Admin sees report and can export CSV
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee($student->name);

        $this->actingAs($admin)
            ->get(route('admin.reports.export-csv'))
            ->assertOk();
    }

    public function test_classroom_target_restriction_blocks_other_classrooms(): void
    {
        $this->seed(DatabaseSeeder::class);

        $class4a = Classroom::where('name', 'Kelas 4A')->firstOrFail();
        $student4a = User::create([
            'name' => 'Siswa 4A',
            'username' => '2026099',
            'password' => '123456',
            'role' => User::ROLE_USER,
            'classroom_id' => $class4a->id,
            'is_active' => true,
        ]);

        // Seeded exam is targeted only to 6A and 6B
        $exam = Exam::firstOrFail();

        $this->actingAs($student4a)
            ->get(route('student.exams.confirm', $exam))
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_admin_can_create_pgk_question(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $subject = Subject::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.questions.store'), [
                'subject_id' => $subject->id,
                'type' => Question::TYPE_PGK,
                'difficulty' => 'medium',
                'question_text' => 'Pilih dua bilangan genap:',
                'score_weight' => 2,
                'options' => ['2', '3', '4', '5'],
                'correct_pgk' => [0, 2],
                'is_active' => 1,
            ])
            ->assertRedirect();

        $q = Question::where('question_text', 'Pilih dua bilangan genap:')->with('options')->firstOrFail();
        $this->assertEquals(Question::TYPE_PGK, $q->type);
        $this->assertEquals(2, $q->options->where('is_correct', true)->count());
    }

    public function test_admin_can_download_template_and_bulk_import_users_via_xlsx(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::where('username', 'superadmin')->firstOrFail();

        // 1. Download .xlsx template
        $this->actingAs($superAdmin)
            ->get(route('admin.users.template', ['format' => 'xlsx']))
            ->assertOk();

        // 2. Build a real .xlsx file and upload it
        $excel = new SimpleExcelService;
        $xlsxBinary = $excel->buildXlsx([
            ['nama', 'username', 'password', 'kelas', 'role', 'email'],
            ['Nadia Rahma', '2026501', '123456', 'Kelas 5B', 'siswa', ''],
            ['Farhan Hakim', '2026502', '', 'Kelas 6A', 'siswa', 'farhan@min2jepara.sch.id'],
        ]);

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_users_import.xlsx';
        file_put_contents($tmpPath, $xlsxBinary);

        $uploaded = new UploadedFile(
            $tmpPath,
            'siswa_baru.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($superAdmin)
            ->post(route('admin.users.import'), ['file' => $uploaded])
            ->assertRedirect();

        @unlink($tmpPath);

        $nadia = User::where('username', '2026501')->with('classroom')->firstOrFail();
        $this->assertEquals('Nadia Rahma', $nadia->name);
        $this->assertEquals('Kelas 5B', $nadia->classroom->name);

        $farhan = User::where('username', '2026502')->with('classroom')->firstOrFail();
        $this->assertEquals('Farhan Hakim', $farhan->name);
        $this->assertEquals('Kelas 6A', $farhan->classroom->name);
    }

    public function test_smart_bulk_question_import_via_xlsx_and_text_paste(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $subject = Subject::where('code', 'MTK')->firstOrFail();

        // 1. Download question template .xlsx
        $this->actingAs($admin)
            ->get(route('admin.questions.template', ['format' => 'xlsx']))
            ->assertOk();

        // 2. Import via .xlsx (1 PG + 1 auto-detected PGK)
        $excel = new SimpleExcelService;
        $xlsxBinary = $excel->buildXlsx([
            ['mapel', 'tipe', 'kesulitan', 'bobot', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'kunci', 'pembahasan'],
            ['MTK', '', 'easy', '1', 'Berapakah 8 + 7?', '13', '14', '15', '16', 'C', '8 + 7 = 15'],
            ['MTK', '', 'medium', '2', 'Pilih dua bilangan ganjil!', '3', '4', '5', '8', 'A, C', '3 dan 5 ganjil'],
        ]);

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_questions_import.xlsx';
        file_put_contents($tmpPath, $xlsxBinary);

        $uploaded = new UploadedFile(
            $tmpPath,
            'soal_mtk.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin)
            ->post(route('admin.questions.import'), [
                'import_mode' => 'file',
                'file' => $uploaded,
            ])
            ->assertRedirect();

        @unlink($tmpPath);

        $qPg = Question::where('question_text', 'Berapakah 8 + 7?')->with('options')->firstOrFail();
        $this->assertEquals(Question::TYPE_PG, $qPg->type);
        $this->assertEquals('C', $qPg->options->firstWhere('is_correct', true)->label);

        $qPgk = Question::where('question_text', 'Pilih dua bilangan ganjil!')->with('options')->firstOrFail();
        $this->assertEquals(Question::TYPE_PGK, $qPgk->type);
        $this->assertEquals(2, $qPgk->options->where('is_correct', true)->count());

        // 3. Smart Paste Text Import (with * marker for PGK)
        $rawText = <<<'TXT'
1. Ibu kota Jawa Tengah adalah ...
A. Bandung
B. Semarang
C. Surabaya
D. Yogyakarta
Kunci: B

2. Pilih dua buah warna primer!
*A. Merah
B. Abu-abu
*C. Biru
D. Cokelat
TXT;

        $this->actingAs($admin)
            ->post(route('admin.questions.import'), [
                'import_mode' => 'text',
                'subject_id' => $subject->id,
                'raw_text' => $rawText,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('questions', ['question_text' => 'Ibu kota Jawa Tengah adalah ...', 'type' => 'pg']);
        $this->assertDatabaseHas('questions', ['question_text' => 'Pilih dua buah warna primer!', 'type' => 'pgk']);
    }
}
