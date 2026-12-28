<?php

namespace App\Console\Commands;

use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class ImportBankSoalDocx extends Command
{
    protected $signature = 'cbt:import-docx
                            {folder : Folder path containing BANK SOAL KELAS *.docx}
                            {--dry-run : Parse and preview counts without writing to database}
                            {--limit-per-file=0 : Optional max questions per file (0 = unlimited)}';

    protected $description = 'Import soal Pilihan Ganda, kunci jawaban, pembahasan, mapel, dan gambar dari BANK SOAL KELAS 1-6 AGUNG.docx';

    private array $subjectMap = [
        'pendidikan pancasila dan kewarganegaraan' => ['PPKN', 'PPKn'],
        'ppkn' => ['PPKN', 'PPKn'],
        'pkn' => ['PPKN', 'PPKn'],
        'bahasa indonesia' => ['BIND', 'Bahasa Indonesia'],
        'ilmu pengetahuan alam' => ['IPA', 'IPA'],
        'ipa' => ['IPA', 'IPA'],
        'ilmu pengetahuan sosial' => ['IPS', 'IPS'],
        'ips' => ['IPS', 'IPS'],
        'seni budaya dan prakarya' => ['SBDP', 'SBdP'],
        'sbdp' => ['SBDP', 'SBdP'],
        'matematika' => ['MTK', 'Matematika'],
        'pendidikan jasmani' => ['PJOK', 'PJOK'],
        'pjok' => ['PJOK', 'PJOK'],
    ];

    public function handle(): int
    {
        $folder = rtrim($this->argument('folder'), '\\/');
        $dryRun = (bool) $this->option('dry-run');
        $limitPerFile = (int) $this->option('limit-per-file');

        if (! is_dir($folder)) {
            $this->error("Folder tidak ditemukan: {$folder}");

            return self::FAILURE;
        }

        $files = glob($folder.DIRECTORY_SEPARATOR.'BANK SOAL KELAS *AGUNG.docx');
        if (empty($files)) {
            $this->error("Tidak ditemukan file 'BANK SOAL KELAS *AGUNG.docx' di: {$folder}");

            return self::FAILURE;
        }

        sort($files);
        $adminId = User::whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->value('id');

        $grandParsed = 0;
        $grandInserted = 0;
        $grandSkippedDup = 0;
        $grandWithImages = 0;
        $bySubject = [];

        foreach ($files as $filePath) {
            $basename = basename($filePath);
            preg_match('/KELAS\s+(\d)/i', $basename, $m);
            $grade = $m[1] ?? '?';

            $this->line("Memproses <info>{$basename}</info> (Kelas {$grade})...");
            $parsedItems = $this->parseAgungDocx($filePath, $grade, $dryRun);

            if ($limitPerFile > 0) {
                $parsedItems = array_slice($parsedItems, 0, $limitPerFile);
            }

            $fileInserted = 0;
            $fileDup = 0;

            foreach ($parsedItems as $item) {
                $grandParsed++;
                $subKey = $item['subject_name'];
                $bySubject[$subKey] = ($bySubject[$subKey] ?? 0) + 1;
                if (! empty($item['image_path'])) {
                    $grandWithImages++;
                }

                if ($dryRun) {
                    continue;
                }

                $subject = Subject::firstOrCreate(
                    ['code' => $item['subject_code']],
                    [
                        'name' => $item['subject_name'],
                        'description' => 'Mata pelajaran '.$item['subject_name'].' MIN 2 Jepara',
                        'is_active' => true,
                        'created_by' => $adminId,
                    ]
                );

                // Deduplicate by subject + exact question text
                $exists = Question::where('subject_id', $subject->id)
                    ->where('question_text', $item['question_text'])
                    ->exists();

                if ($exists) {
                    $fileDup++;
                    $grandSkippedDup++;

                    continue;
                }

                DB::transaction(function () use ($subject, $item, $adminId) {
                    $q = Question::create([
                        'subject_id' => $subject->id,
                        'type' => Question::TYPE_PG,
                        'difficulty' => 'medium',
                        'question_text' => $item['question_text'],
                        'question_image' => $item['image_path'],
                        'score_weight' => 1.00,
                        'explanation' => $item['explanation'],
                        'is_active' => true,
                        'created_by' => $adminId,
                    ]);

                    $order = 1;
                    foreach ($item['options'] as $label => $optText) {
                        $q->options()->create([
                            'label' => $label,
                            'option_text' => $optText,
                            'is_correct' => ($label === $item['answer_key']),
                            'sort_order' => $order++,
                        ]);
                    }
                });

                $fileInserted++;
                $grandInserted++;
            }

            $this->line('  -> Terbaca: '.count($parsedItems).' soal PG valid'.($dryRun ? '' : " | Masuk DB: {$fileInserted} | Duplikat dilewati: {$fileDup}"));
        }

        $this->newLine();
        $this->info('=== RINGKASAN '.($dryRun ? '(DRY RUN)' : '(IMPORT SELESAI)').' ===');
        $this->line("Total soal PG valid terbaca : {$grandParsed}");
        $this->line("Soal bergambar              : {$grandWithImages}");
        if (! $dryRun) {
            $this->line("Berhasil dimasukkan ke DB   : {$grandInserted}");
            $this->line("Duplikat dilewati           : {$grandSkippedDup}");
        }
        $this->line('Distribusi per Mata Pelajaran:');
        arsort($bySubject);
        foreach ($bySubject as $sub => $cnt) {
            $this->line("  - {$sub}: {$cnt} soal");
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseAgungDocx(string $filePath, string $grade, bool $dryRun): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $docXml = $zip->getFromName('word/document.xml');
        $relsXml = $zip->getFromName('word/_rels/document.xml.rels');

        // Build rId => media path map
        $relMap = [];
        if ($relsXml) {
            $rDom = new DOMDocument;
            @$rDom->loadXML($relsXml);
            foreach ($rDom->getElementsByTagName('Relationship') as $rel) {
                $id = $rel->getAttribute('Id');
                $target = $rel->getAttribute('Target');
                if (str_starts_with($target, 'media/')) {
                    $relMap[$id] = 'word/'.$target;
                }
            }
        }

        $dom = new DOMDocument;
        @$dom->loadXML($docXml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xpath->registerNamespace('v', 'urn:schemas-microsoft-com:vml');

        // Extract paragraph stream with text + first embedded image rId if any
        $lines = [];
        foreach ($xpath->query('//w:body//w:p') as $p) {
            $text = trim(preg_replace('/\s+/u', ' ', $p->textContent));
            $imgRid = null;
            $blip = $xpath->query('.//a:blip', $p)->item(0);
            if ($blip && $blip->hasAttribute('r:embed')) {
                $imgRid = $blip->getAttribute('r:embed');
            } else {
                $vImg = $xpath->query('.//v:imagedata', $p)->item(0);
                if ($vImg && $vImg->hasAttribute('r:id')) {
                    $imgRid = $vImg->getAttribute('r:id');
                }
            }

            if ($text !== '' || $imgRid !== null) {
                $lines[] = ['text' => $text, 'img' => $imgRid];
            }
        }

        // State machine across sections:
        // "Soal Pilihan Ganda" -> questions
        // "KISI-KISI" -> subject ranges for PILIHAN GANDA
        // "Jawaban Soal Pilihan Ganda" -> answer keys & explanations
        $blocks = [];
        $currentBlock = null;
        $mode = 'idle'; // idle | pg_questions | kisi_pg | kunci_pg

        $curQNum = null;
        $curOptLabel = null;
        $curKisiSubject = null;
        $curKeyNum = null;
        $inPembahasan = false;

        $totalLines = count($lines);
        for ($i = 0; $i < $totalLines; $i++) {
            $t = $lines[$i]['text'];
            $img = $lines[$i]['img'];
            $lower = mb_strtolower($t);

            // Detect start of a new PG Question block
            if ($lower === 'soal pilihan ganda') {
                if ($currentBlock !== null) {
                    $blocks[] = $currentBlock;
                }
                $currentBlock = [
                    'questions' => [],
                    'kisi' => [],
                    'keys' => [],
                ];
                $mode = 'pg_questions';
                $curQNum = null;
                $curOptLabel = null;

                continue;
            }

            if ($currentBlock === null) {
                continue;
            }

            // Detect end of PG questions (Isian / Uraian / Kisi-kisi)
            if ($mode === 'pg_questions' && (
                str_starts_with($lower, 'soal isian')
                || str_starts_with($lower, 'soal uraian')
                || $lower === 'kisi-kisi'
                || $lower === 'kunci jawaban'
            )) {
                $mode = ($lower === 'kisi-kisi') ? 'kisi_wait' : 'idle';
                $curQNum = null;
                $curOptLabel = null;
                if ($lower !== 'kisi-kisi') {
                    continue;
                }
            }

            // Detect Kisi-kisi section
            if ($lower === 'kisi-kisi') {
                $mode = 'kisi_wait';
                $curKisiSubject = null;

                continue;
            }
            if ($mode === 'kisi_wait' && $lower === 'pilihan ganda') {
                $mode = 'kisi_pg';
                $curKisiSubject = null;

                continue;
            }
            if ($mode === 'kisi_pg' && ($lower === 'isian' || $lower === 'uraian' || $lower === 'kunci jawaban')) {
                $mode = 'idle';
                $curKisiSubject = null;

                continue;
            }

            // Detect Kunci Jawaban Pilihan Ganda
            if ($lower === 'jawaban soal pilihan ganda') {
                $mode = 'kunci_pg';
                $curKeyNum = null;
                $inPembahasan = false;

                continue;
            }
            if ($mode === 'kunci_pg' && (
                str_starts_with($lower, 'jawaban soal isian')
                || str_starts_with($lower, 'jawaban soal uraian')
                || $lower === 'soal'
            )) {
                $mode = 'idle';
                $curKeyNum = null;
                $inPembahasan = false;

                continue;
            }

            // --- PARSE PG QUESTIONS ---
            if ($mode === 'pg_questions') {
                // Question number like "1." or "12."
                if (preg_match('/^(\d{1,2})\.\s*(.*)$/u', $t, $m)) {
                    $num = (int) $m[1];
                    $rest = trim($m[2]);
                    if ($num >= 1 && $num <= 50 && ($curQNum === null || $num === $curQNum + 1 || ! isset($currentBlock['questions'][$num]))) {
                        $curQNum = $num;
                        $curOptLabel = null;
                        $currentBlock['questions'][$curQNum] = [
                            'text_parts' => $rest !== '' ? [$rest] : [],
                            'options' => [],
                            'img_rid' => $img,
                        ];

                        continue;
                    }
                }

                if ($curQNum === null) {
                    continue;
                }

                // Option label like "a." or "a. teks opsi"
                if (preg_match('/^([a-dA-D])\.\s*(.*)$/u', $t, $m)) {
                    $label = strtoupper($m[1]);
                    $rest = trim($m[2]);
                    $curOptLabel = $label;
                    $currentBlock['questions'][$curQNum]['options'][$label] = $rest;

                    continue;
                }

                if ($img && empty($currentBlock['questions'][$curQNum]['img_rid'])) {
                    $currentBlock['questions'][$curQNum]['img_rid'] = $img;
                }

                if ($t !== '') {
                    if ($curOptLabel !== null) {
                        $prev = $currentBlock['questions'][$curQNum]['options'][$curOptLabel] ?? '';
                        $currentBlock['questions'][$curQNum]['options'][$curOptLabel] = trim($prev.' '.$t);
                    } else {
                        $currentBlock['questions'][$curQNum]['text_parts'][] = $t;
                    }
                }
            }

            // --- PARSE KISI-KISI PG ---
            if ($mode === 'kisi_pg') {
                foreach ($this->subjectMap as $needle => $subInfo) {
                    if (str_contains($lower, $needle)) {
                        $curKisiSubject = $subInfo;
                        break;
                    }
                }

                // Range like "1 s/d 3" or "4 s/d 6" or single number
                if ($curKisiSubject !== null && preg_match('/^(\d{1,2})\s*s\/d\s*(\d{1,2})$/i', $t, $m)) {
                    $from = (int) $m[1];
                    $to = (int) $m[2];
                    for ($n = $from; $n <= $to; $n++) {
                        $currentBlock['kisi'][$n] = $curKisiSubject;
                    }
                }
            }

            // --- PARSE KUNCI JAWABAN PG ---
            if ($mode === 'kunci_pg') {
                if (preg_match('/^(\d{1,2})\.$/', $t, $m)) {
                    $curKeyNum = (int) $m[1];
                    $inPembahasan = false;
                    $currentBlock['keys'][$curKeyNum] = ['key' => null, 'explanation' => ''];

                    continue;
                }

                if ($curKeyNum === null) {
                    continue;
                }

                if ($lower === 'jawaban' || $t === ':') {
                    continue;
                }

                if ($lower === 'pembahasan') {
                    $inPembahasan = true;

                    continue;
                }

                if (! $inPembahasan && preg_match('/^([a-dA-D])$/', $t, $m)) {
                    $currentBlock['keys'][$curKeyNum]['key'] = strtoupper($m[1]);

                    continue;
                }

                if (! $inPembahasan && preg_match('/^jawaban\s*:\s*([a-dA-D])\b/i', $t, $m)) {
                    $currentBlock['keys'][$curKeyNum]['key'] = strtoupper($m[1]);

                    continue;
                }

                if ($inPembahasan && $t !== '') {
                    $prev = $currentBlock['keys'][$curKeyNum]['explanation'];
                    $currentBlock['keys'][$curKeyNum]['explanation'] = trim($prev.' '.$t);
                }
            }
        }

        if ($currentBlock !== null) {
            $blocks[] = $currentBlock;
        }

        // Assemble clean valid items
        $results = [];
        foreach ($blocks as $bIdx => $block) {
            foreach ($block['questions'] as $num => $q) {
                $qText = trim(implode("\n", $q['text_parts']));
                $opts = array_filter($q['options'], fn ($v) => trim($v) !== '');
                $keyInfo = $block['keys'][$num] ?? null;
                $ansKey = $keyInfo['key'] ?? null;

                // Validate question quality
                if ($qText === '' || count($opts) < 3 || ! $ansKey || ! isset($opts[$ansKey])) {
                    continue;
                }

                // Determine subject from kisi-kisi (fallback Tematik)
                [$subCode, $subName] = $block['kisi'][$num] ?? ['TMK', 'Tematik'];

                // Extract embedded image if present
                $savedImage = null;
                if (! empty($q['img_rid']) && isset($relMap[$q['img_rid']])) {
                    $mediaPath = $relMap[$q['img_rid']];
                    $ext = strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION));
                    if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                        $savedName = "questions/k{$grade}_b{$bIdx}_q{$num}_".substr(md5($mediaPath.$filePath), 0, 8).".{$ext}";
                        if (! $dryRun) {
                            $bytes = $zip->getFromName($mediaPath);
                            if ($bytes !== false) {
                                Storage::disk('public')->put($savedName, $bytes);
                                $savedImage = $savedName;
                            }
                        } else {
                            $savedImage = $savedName;
                        }
                    }
                }

                // Skip questions that explicitly say "Perhatikan gambar" if no image could be extracted
                if ($savedImage === null && preg_match('/perhatikan\s+gambar|gambar\s+(di\s+atas|berikut|di\s+samping)/i', $qText)) {
                    continue;
                }

                $explanation = trim($keyInfo['explanation'] ?? '');
                $tag = "[Kelas {$grade}]";
                $explanation = $explanation !== '' ? "{$tag} {$explanation}" : $tag;

                $results[] = [
                    'subject_code' => $subCode,
                    'subject_name' => $subName,
                    'question_text' => $qText,
                    'options' => $opts,
                    'answer_key' => $ansKey,
                    'explanation' => $explanation,
                    'image_path' => $savedImage,
                ];
            }
        }

        $zip->close();

        return $results;
    }
}
