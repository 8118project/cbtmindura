<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kelas / Rombel MIN 2 Jepara
        $classrooms = [];
        foreach ([
            ['name' => 'Kelas 4A', 'grade_level' => 4],
            ['name' => 'Kelas 5A', 'grade_level' => 5],
            ['name' => 'Kelas 6A', 'grade_level' => 6],
            ['name' => 'Kelas 6B', 'grade_level' => 6],
        ] as $cls) {
            $classrooms[$cls['name']] = Classroom::firstOrCreate(
                ['name' => $cls['name']],
                ['grade_level' => $cls['grade_level'], 'academic_year' => '2026/2027', 'is_active' => true]
            );
        }

        // 2. Akun Default: Super Admin, Admin (Guru), Siswa
        $superAdmin = User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Super Admin MIN 2 Jepara',
                'email' => 'superadmin@min2jepara.sch.id',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ]
        );

        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Guru / Admin CBT',
                'email' => 'admin@min2jepara.sch.id',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['username' => '2026001'],
            [
                'name' => 'Ahmad Fauzan',
                'email' => null,
                'password' => Hash::make('123456'),
                'role' => User::ROLE_USER,
                'classroom_id' => $classrooms['Kelas 6A']->id,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['username' => '2026002'],
            [
                'name' => 'Siti Aisyah',
                'email' => null,
                'password' => Hash::make('123456'),
                'role' => User::ROLE_USER,
                'classroom_id' => $classrooms['Kelas 6A']->id,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['username' => '2026003'],
            [
                'name' => 'Muhammad Rizky',
                'email' => null,
                'password' => Hash::make('123456'),
                'role' => User::ROLE_USER,
                'classroom_id' => $classrooms['Kelas 6B']->id,
                'is_active' => true,
            ]
        );

        // 3. Mata Pelajaran MIN 2 Jepara
        $subjects = [];
        foreach ([
            ['code' => 'MTK', 'name' => 'Matematika', 'description' => 'Mata pelajaran Matematika Madrasah Ibtidaiyah'],
            ['code' => 'PAI-FQ', 'name' => 'Fikih', 'description' => 'Mata pelajaran Fikih Madrasah Ibtidaiyah'],
            ['code' => 'IPAS', 'name' => 'IPAS', 'description' => 'Ilmu Pengetahuan Alam dan Sosial'],
            ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'description' => 'Mata pelajaran Bahasa Indonesia'],
        ] as $sub) {
            $subjects[$sub['code']] = Subject::firstOrCreate(
                ['code' => $sub['code']],
                [
                    'name' => $sub['name'],
                    'description' => $sub['description'],
                    'is_active' => true,
                    'created_by' => $superAdmin->id,
                ]
            );
        }

        // 4. Contoh Bank Soal (PG & PGK) untuk Matematika
        if (Question::where('subject_id', $subjects['MTK']->id)->count() === 0) {
            $sampleQuestions = [
                [
                    'type' => Question::TYPE_PG,
                    'difficulty' => 'easy',
                    'question_text' => 'Hasil dari 245 + 378 - 123 adalah ...',
                    'score_weight' => 1,
                    'explanation' => '245 + 378 = 623, kemudian 623 - 123 = 500.',
                    'options' => [
                        ['A', '490', false],
                        ['B', '500', true],
                        ['C', '510', false],
                        ['D', '520', false],
                    ],
                ],
                [
                    'type' => Question::TYPE_PG,
                    'difficulty' => 'easy',
                    'question_text' => 'Sebuah persegi memiliki panjang sisi 12 cm. Luas persegi tersebut adalah ...',
                    'score_weight' => 1,
                    'explanation' => 'Luas persegi = sisi x sisi = 12 x 12 = 144 cm².',
                    'options' => [
                        ['A', '48 cm²', false],
                        ['B', '124 cm²', false],
                        ['C', '144 cm²', true],
                        ['D', '164 cm²', false],
                    ],
                ],
                [
                    'type' => Question::TYPE_PGK,
                    'difficulty' => 'medium',
                    'question_text' => 'Manakah di antara bilangan berikut yang merupakan bilangan prima? (Pilih lebih dari satu jawaban benar)',
                    'score_weight' => 2,
                    'explanation' => 'Bilangan prima adalah bilangan lebih dari 1 yang hanya habis dibagi 1 dan dirinya sendiri: 7, 11, dan 19.',
                    'options' => [
                        ['A', '7', true],
                        ['B', '9', false],
                        ['C', '11', true],
                        ['D', '15', false],
                        ['E', '19', true],
                    ],
                ],
                [
                    'type' => Question::TYPE_PGK,
                    'difficulty' => 'medium',
                    'question_text' => 'Pilihlah pernyataan yang BENAR mengenai bangun datar persegi panjang! (Pilih lebih dari satu jawaban benar)',
                    'score_weight' => 2,
                    'explanation' => 'Persegi panjang memiliki 4 sudut siku-siku (90°) dan 2 pasang sisi berhadapan yang sama panjang.',
                    'options' => [
                        ['A', 'Memiliki 4 sudut siku-siku (90°)', true],
                        ['B', 'Semua sisinya selalu sama panjang', false],
                        ['C', 'Sisi yang berhadapan sama panjang dan sejajar', true],
                        ['D', 'Memiliki 3 buah sisi', false],
                    ],
                ],
                [
                    'type' => Question::TYPE_PG,
                    'difficulty' => 'medium',
                    'question_text' => 'Ibu membeli 3 kg apel dengan harga Rp24.000 per kg. Jika Ibu membayar dengan uang Rp100.000, maka uang kembaliannya adalah ...',
                    'score_weight' => 1,
                    'explanation' => 'Total belanja = 3 x Rp24.000 = Rp72.000. Kembalian = Rp100.000 - Rp72.000 = Rp28.000.',
                    'options' => [
                        ['A', 'Rp22.000', false],
                        ['B', 'Rp26.000', false],
                        ['C', 'Rp28.000', true],
                        ['D', 'Rp32.000', false],
                    ],
                ],
            ];

            $createdIds = [];
            foreach ($sampleQuestions as $qData) {
                $q = Question::create([
                    'subject_id' => $subjects['MTK']->id,
                    'type' => $qData['type'],
                    'difficulty' => $qData['difficulty'],
                    'question_text' => $qData['question_text'],
                    'score_weight' => $qData['score_weight'],
                    'explanation' => $qData['explanation'],
                    'is_active' => true,
                    'created_by' => $admin->id,
                ]);

                foreach ($qData['options'] as $idx => [$label, $text, $correct]) {
                    $q->options()->create([
                        'label' => $label,
                        'option_text' => $text,
                        'is_correct' => $correct,
                        'sort_order' => $idx + 1,
                    ]);
                }

                $createdIds[] = $q->id;
            }

            // 5. Contoh Ujian Aktif untuk dicoba siswa
            $exam = Exam::create([
                'subject_id' => $subjects['MTK']->id,
                'title' => 'Latihan Asesmen Madrasah - Matematika Kelas 6',
                'description' => 'Uji coba soal Pilihan Ganda dan Pilihan Ganda Kompleks MIN 2 Jepara.',
                'duration_minutes' => 30,
                'start_time' => now()->subHour(),
                'end_time' => now()->addMonths(6),
                'total_questions' => count($createdIds),
                'passing_score' => 75,
                'max_attempts' => 2,
                'target_type' => 'classroom',
                'pgk_scoring_mode' => 'partial',
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'show_result' => true,
                'token' => null,
                'is_published' => true,
                'created_by' => $admin->id,
            ]);

            $exam->classrooms()->sync([$classrooms['Kelas 6A']->id, $classrooms['Kelas 6B']->id]);

            $attach = [];
            foreach ($createdIds as $index => $qid) {
                $attach[$qid] = ['order_no' => $index + 1];
            }
            $exam->questions()->sync($attach);
        }
    }
}
