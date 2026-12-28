<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Subject;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SmartQuestionImportService
{
    public function __construct(
        private readonly SimpleExcelService $excel
    ) {}

    /**
     * Build a ready-to-use .xlsx template containing PG and PGK examples.
     */
    public function buildTemplateRows(): array
    {
        return [
            ['mapel', 'tipe', 'kesulitan', 'bobot', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci', 'pembahasan'],
            ['Matematika', 'pg', 'easy', '1', 'Hasil dari 15 x 4 adalah ...', '45', '50', '60', '75', '', 'C', '15 dikali 4 sama dengan 60.'],
            ['Matematika', 'pgk', 'medium', '2', 'Pilihlah bilangan prima berikut ini! (Lebih dari 1 jawaban)', '2', '4', '7', '9', '11', 'A, C, E', 'Bilangan prima adalah 2, 7, dan 11.'],
            ['Bahasa Indonesia', 'pg', 'medium', '1', 'Sinonim kata "cerdas" adalah ...', 'Pandai', 'Malas', 'Lambat', 'Lelah', '', 'A', 'Sinonim cerdas adalah pandai/pintar.'],
        ];
    }

    /**
     * Smart import from .xlsx or .csv file.
     *
     * @return array{inserted: int, skipped: int, pg: int, pgk: int}
     */
    public function importFromSpreadsheet(string $filePath, string $extension, ?int $defaultSubjectId, ?int $userId): array
    {
        $rows = $this->excel->readRows($filePath, $extension);
        if (count($rows) < 2) {
            throw new RuntimeException('File kosong atau hanya berisi baris judul.');
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $col = [
            'mapel' => $this->findCol($header, ['mapel', 'mata pelajaran', 'subject', 'kode_mapel', 'kode']),
            'tipe' => $this->findCol($header, ['tipe', 'type', 'jenis', 'jenis_soal']),
            'kesulitan' => $this->findCol($header, ['kesulitan', 'difficulty', 'level', 'tingkat']),
            'bobot' => $this->findCol($header, ['bobot', 'score_weight', 'skor', 'poin', 'nilai']),
            'pertanyaan' => $this->findCol($header, ['pertanyaan', 'soal', 'question', 'question_text', 'teks_soal']),
            'a' => $this->findCol($header, ['opsi_a', 'a', 'pilihan_a', 'pilihan a', 'jawaban_a']),
            'b' => $this->findCol($header, ['opsi_b', 'b', 'pilihan_b', 'pilihan b', 'jawaban_b']),
            'c' => $this->findCol($header, ['opsi_c', 'c', 'pilihan_c', 'pilihan c', 'jawaban_c']),
            'd' => $this->findCol($header, ['opsi_d', 'd', 'pilihan_d', 'pilihan d', 'jawaban_d']),
            'e' => $this->findCol($header, ['opsi_e', 'e', 'pilihan_e', 'pilihan e', 'jawaban_e']),
            'kunci' => $this->findCol($header, ['kunci', 'kunci_jawaban', 'kunci jawaban', 'jawaban', 'answer', 'key']),
            'pembahasan' => $this->findCol($header, ['pembahasan', 'explanation', 'penjelasan', 'keterangan']),
        ];

        if ($col['pertanyaan'] === null || $col['kunci'] === null) {
            throw new RuntimeException('Kolom wajib "pertanyaan" (atau "soal") dan "kunci" (atau "jawaban") tidak ditemukan di baris pertama.');
        }

        $items = [];
        foreach (array_slice($rows, 1) as $row) {
            $qText = trim((string) ($row[$col['pertanyaan']] ?? ''));
            if ($qText === '') {
                continue;
            }

            $options = [];
            foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E'] as $k => $lbl) {
                if ($col[$k] !== null) {
                    $val = trim((string) ($row[$col[$k]] ?? ''));
                    if ($val !== '') {
                        $options[$lbl] = $val;
                    }
                }
            }

            $rawKey = strtoupper(trim((string) ($row[$col['kunci']] ?? '')));
            $keys = $this->parseAnswerKeys($rawKey, $options);

            if (count($options) < 2 || empty($keys)) {
                continue;
            }

            // Auto-detect PG vs PGK intelligently
            $rawType = $col['tipe'] !== null ? strtolower(trim((string) ($row[$col['tipe']] ?? ''))) : '';
            $type = (count($keys) > 1 || in_array($rawType, ['pgk', 'kompleks', 'pg kompleks', 'multiple'], true))
                ? Question::TYPE_PGK
                : Question::TYPE_PG;

            $rawDiff = $col['kesulitan'] !== null ? strtolower(trim((string) ($row[$col['kesulitan']] ?? ''))) : 'medium';
            $difficulty = match (true) {
                in_array($rawDiff, ['easy', 'mudah', 'rendah'], true) => 'easy',
                in_array($rawDiff, ['hard', 'sulit', 'sukar', 'tinggi'], true) => 'hard',
                default => 'medium',
            };

            $weight = $col['bobot'] !== null ? (float) str_replace(',', '.', (string) ($row[$col['bobot']] ?? '')) : 0;
            if ($weight <= 0) {
                $weight = $type === Question::TYPE_PGK ? 2.0 : 1.0;
            }

            $items[] = [
                'subject_hint' => $col['mapel'] !== null ? trim((string) ($row[$col['mapel']] ?? '')) : '',
                'type' => $type,
                'difficulty' => $difficulty,
                'score_weight' => $weight,
                'question_text' => $qText,
                'options' => $options,
                'keys' => $keys,
                'explanation' => $col['pembahasan'] !== null ? trim((string) ($row[$col['pembahasan']] ?? '')) : null,
                'image_path' => null,
            ];
        }

        return $this->persistItems($items, $defaultSubjectId, $userId);
    }

    /**
     * Smart import from .docx (pure-PHP zip reader, supports both standard teacher Word & Agung format).
     *
     * @return array{inserted: int, skipped: int, pg: int, pgk: int}
     */
    public function importFromDocx(string $filePath, ?int $defaultSubjectId, ?int $userId): array
    {
        $entries = $this->excel->extractZipEntries($filePath);
        if (! isset($entries['word/document.xml'])) {
            throw new RuntimeException('File Word (.docx) tidak valid atau rusak.');
        }

        // Build rId => media path map
        $relMap = [];
        if (isset($entries['word/_rels/document.xml.rels'])) {
            $rDom = new DOMDocument;
            @$rDom->loadXML($entries['word/_rels/document.xml.rels']);
            foreach ($rDom->getElementsByTagName('Relationship') as $rel) {
                $id = $rel->getAttribute('Id');
                $target = $rel->getAttribute('Target');
                if (str_starts_with($target, 'media/')) {
                    $relMap[$id] = 'word/'.$target;
                }
            }
        }

        $dom = new DOMDocument;
        @$dom->loadXML($entries['word/document.xml']);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xpath->registerNamespace('v', 'urn:schemas-microsoft-com:vml');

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

        // Parse numbered questions + options + inline keys OR bottom "KUNCI JAWABAN"
        $questions = [];
        $bottomKeys = [];
        $inBottomKeys = false;
        $curNum = null;
        $curOpt = null;
        $curKeyNum = null;

        foreach ($lines as $line) {
            $t = $line['text'];
            $img = $line['img'];
            $lower = mb_strtolower($t);

            if (preg_match('/^kunci\s+jawaban/i', $t) || $lower === 'jawaban soal pilihan ganda') {
                $inBottomKeys = true;
                $curKeyNum = null;

                continue;
            }

            if ($inBottomKeys) {
                // Format: "1. B" or "1) A, C" or "1 B"
                if (preg_match('/^(\d{1,3})[\.\)\s]+([a-eA-E](?:\s*[,;&+]\s*[a-eA-E])*)$/', $t, $m)) {
                    $bottomKeys[(int) $m[1]] = strtoupper($m[2]);

                    continue;
                }
                // Multi-line format: "1." then "Jawaban" then ":" then "C"
                if (preg_match('/^(\d{1,3})\.?$/', $t, $m)) {
                    $curKeyNum = (int) $m[1];

                    continue;
                }
                if ($curKeyNum !== null && preg_match('/^([a-eA-E](?:\s*[,;&+]\s*[a-eA-E])*)$/', $t, $m)) {
                    $bottomKeys[$curKeyNum] = strtoupper($m[1]);
                    $curKeyNum = null;

                    continue;
                }

                continue;
            }

            // Detect inline key: "Kunci: B" or "Jawaban: A, C"
            if ($curNum !== null && preg_match('/^(?:kunci|kunci\s+jawaban|jawaban)\s*[:=]\s*([a-eA-E](?:\s*[,;&+]\s*[a-eA-E])*)/i', $t, $m)) {
                $questions[$curNum]['inline_key'] = strtoupper($m[1]);
                $curOpt = null;

                continue;
            }

            // Detect inline explanation: "Pembahasan: ..."
            if ($curNum !== null && preg_match('/^pembahasan\s*[:=]\s*(.+)$/i', $t, $m)) {
                $questions[$curNum]['explanation'] = trim($m[1]);
                $curOpt = null;

                continue;
            }

            // Detect new question: "1. ..." or "1) ..."
            if (preg_match('/^(\d{1,3})[\.\)]\s*(.*)$/u', $t, $m)) {
                $num = (int) $m[1];
                $rest = trim($m[2]);
                if ($num >= 1 && $num <= 500 && ! isset($questions[$num])) {
                    $curNum = $num;
                    $curOpt = null;
                    $questions[$curNum] = [
                        'text_parts' => $rest !== '' ? [$rest] : [],
                        'options' => [],
                        'star_keys' => [],
                        'inline_key' => null,
                        'explanation' => '',
                        'img_rid' => $img,
                    ];

                    continue;
                }
            }

            if ($curNum === null) {
                continue;
            }

            // Detect option: "a. ..." or "*A. ..." or "A) ..."
            if (preg_match('/^(\*)?\s*([a-eA-E])[\.\)]\s*(.*)$/u', $t, $m)) {
                $isStar = $m[1] === '*';
                $lbl = strtoupper($m[2]);
                $rest = trim($m[3]);
                $curOpt = $lbl;
                $questions[$curNum]['options'][$lbl] = $rest;
                if ($isStar) {
                    $questions[$curNum]['star_keys'][] = $lbl;
                }

                continue;
            }

            if ($img && empty($questions[$curNum]['img_rid'])) {
                $questions[$curNum]['img_rid'] = $img;
            }

            if ($t !== '') {
                if ($curOpt !== null) {
                    $questions[$curNum]['options'][$curOpt] = trim(($questions[$curNum]['options'][$curOpt] ?? '').' '.$t);
                } else {
                    $questions[$curNum]['text_parts'][] = $t;
                }
            }
        }

        $items = [];
        foreach ($questions as $num => $q) {
            $qText = trim(implode("\n", $q['text_parts']));
            $opts = array_filter($q['options'], fn ($v) => trim($v) !== '');
            if ($qText === '' || count($opts) < 2) {
                continue;
            }

            $rawKey = $q['inline_key'] ?? ($bottomKeys[$num] ?? implode(',', $q['star_keys']));
            $keys = $this->parseAnswerKeys($rawKey, $opts);
            if (empty($keys)) {
                continue;
            }

            $savedImage = null;
            if (! empty($q['img_rid']) && isset($relMap[$q['img_rid']]) && isset($entries[$relMap[$q['img_rid']]])) {
                $mediaPath = $relMap[$q['img_rid']];
                $ext = strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                    $savedName = 'questions/docx_'.now()->format('YmdHis')."_{$num}_".substr(md5($mediaPath.uniqid('', true)), 0, 6).".{$ext}";
                    Storage::disk('public')->put($savedName, $entries[$mediaPath]);
                    $savedImage = $savedName;
                }
            }

            $type = count($keys) > 1 ? Question::TYPE_PGK : Question::TYPE_PG;

            $items[] = [
                'subject_hint' => '',
                'type' => $type,
                'difficulty' => 'medium',
                'score_weight' => $type === Question::TYPE_PGK ? 2.0 : 1.0,
                'question_text' => $qText,
                'options' => $opts,
                'keys' => $keys,
                'explanation' => trim($q['explanation']) ?: null,
                'image_path' => $savedImage,
            ];
        }

        return $this->persistItems($items, $defaultSubjectId, $userId);
    }

    /**
     * Smart import from pasted plain text (supports PG & PGK, Kunci:/Jawaban:, or *option).
     *
     * @return array{inserted: int, skipped: int, pg: int, pgk: int}
     */
    public function importFromText(string $rawText, int $subjectId, ?int $userId): array
    {
        $rawLines = preg_split('/\r\n|\r|\n/', $rawText);
        $blocks = [];
        $current = null;
        $curOpt = null;

        foreach ($rawLines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            // New numbered question: "1. ..." or "1) ..."
            if (preg_match('/^\d{1,3}[\.\)]\s*(.+)$/u', $line, $m)) {
                if ($current !== null) {
                    $blocks[] = $current;
                }
                $current = [
                    'text_parts' => [trim($m[1])],
                    'options' => [],
                    'star_keys' => [],
                    'inline_key' => null,
                    'explanation' => '',
                ];
                $curOpt = null;

                continue;
            }

            if ($current === null) {
                $current = [
                    'text_parts' => [$line],
                    'options' => [],
                    'star_keys' => [],
                    'inline_key' => null,
                    'explanation' => '',
                ];

                continue;
            }

            // Key line: "Kunci: B" or "Jawaban: A, C"
            if (preg_match('/^(?:kunci|kunci\s+jawaban|jawaban)\s*[:=]\s*([a-eA-E](?:\s*[,;&+]\s*[a-eA-E])*)/i', $line, $m)) {
                $current['inline_key'] = strtoupper($m[1]);
                $curOpt = null;

                continue;
            }

            // Explanation line: "Pembahasan: ..."
            if (preg_match('/^pembahasan\s*[:=]\s*(.+)$/i', $line, $m)) {
                $current['explanation'] = trim($m[1]);
                $curOpt = null;

                continue;
            }

            // Option line: "A. teks" or "*B. teks" or "a) teks"
            if (preg_match('/^(\*)?\s*([a-eA-E])[\.\)]\s*(.+)$/u', $line, $m)) {
                $isStar = $m[1] === '*';
                $lbl = strtoupper($m[2]);
                $current['options'][$lbl] = trim($m[3]);
                if ($isStar) {
                    $current['star_keys'][] = $lbl;
                }
                $curOpt = $lbl;

                continue;
            }

            if ($curOpt !== null) {
                $current['options'][$curOpt] = trim($current['options'][$curOpt].' '.$line);
            } else {
                $current['text_parts'][] = $line;
            }
        }

        if ($current !== null) {
            $blocks[] = $current;
        }

        $items = [];
        foreach ($blocks as $b) {
            $qText = trim(implode("\n", $b['text_parts']));
            $opts = array_filter($b['options'], fn ($v) => trim($v) !== '');
            $rawKey = $b['inline_key'] ?? implode(',', $b['star_keys']);
            $keys = $this->parseAnswerKeys($rawKey, $opts);

            if ($qText === '' || count($opts) < 2 || empty($keys)) {
                continue;
            }

            $type = count($keys) > 1 ? Question::TYPE_PGK : Question::TYPE_PG;
            $items[] = [
                'subject_hint' => '',
                'type' => $type,
                'difficulty' => 'medium',
                'score_weight' => $type === Question::TYPE_PGK ? 2.0 : 1.0,
                'question_text' => $qText,
                'options' => $opts,
                'keys' => $keys,
                'explanation' => trim($b['explanation']) ?: null,
                'image_path' => null,
            ];
        }

        return $this->persistItems($items, $subjectId, $userId);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{inserted: int, skipped: int, pg: int, pgk: int}
     */
    private function persistItems(array $items, ?int $defaultSubjectId, ?int $userId): array
    {
        $subjects = Subject::all();
        $byName = $subjects->keyBy(fn ($s) => strtolower(trim($s->name)));
        $byCode = $subjects->keyBy(fn ($s) => strtolower(trim($s->code)));

        $inserted = 0;
        $skipped = 0;
        $pgCount = 0;
        $pgkCount = 0;

        foreach ($items as $item) {
            $subjectId = $defaultSubjectId;
            $hint = strtolower(trim((string) ($item['subject_hint'] ?? '')));

            if ($hint !== '') {
                if ($byCode->has($hint)) {
                    $subjectId = $byCode->get($hint)->id;
                } elseif ($byName->has($hint)) {
                    $subjectId = $byName->get($hint)->id;
                } else {
                    // Auto-create new subject if named in Excel
                    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($item['subject_hint'], 0, 8))) ?: 'MAPEL';
                    $uniqueCode = $code;
                    $suffix = 1;
                    while (Subject::where('code', $uniqueCode)->exists()) {
                        $uniqueCode = substr($code, 0, 6).$suffix++;
                    }
                    $newSub = Subject::create([
                        'code' => $uniqueCode,
                        'name' => $item['subject_hint'],
                        'description' => 'Mata pelajaran '.$item['subject_hint'],
                        'is_active' => true,
                        'created_by' => $userId,
                    ]);
                    $byName->put($hint, $newSub);
                    $byCode->put(strtolower($uniqueCode), $newSub);
                    $subjectId = $newSub->id;
                }
            }

            if (! $subjectId) {
                $skipped++;

                continue;
            }

            // Skip exact duplicate in same subject
            $exists = Question::where('subject_id', $subjectId)
                ->where('question_text', $item['question_text'])
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            DB::transaction(function () use ($subjectId, $item, $userId) {
                $q = Question::create([
                    'subject_id' => $subjectId,
                    'type' => $item['type'],
                    'difficulty' => $item['difficulty'],
                    'question_text' => $item['question_text'],
                    'question_image' => $item['image_path'],
                    'score_weight' => $item['score_weight'],
                    'explanation' => $item['explanation'],
                    'is_active' => true,
                    'created_by' => $userId,
                ]);

                $order = 1;
                foreach ($item['options'] as $label => $optText) {
                    $q->options()->create([
                        'label' => $label,
                        'option_text' => $optText,
                        'is_correct' => in_array($label, $item['keys'], true),
                        'sort_order' => $order++,
                    ]);
                }
            });

            $inserted++;
            if ($item['type'] === Question::TYPE_PGK) {
                $pgkCount++;
            } else {
                $pgCount++;
            }
        }

        return [
            'inserted' => $inserted,
            'skipped' => $skipped,
            'pg' => $pgCount,
            'pgk' => $pgkCount,
        ];
    }

    /**
     * @param  array<string, string>  $options
     * @return array<int, string>
     */
    private function parseAnswerKeys(string $raw, array $options): array
    {
        if (trim($raw) === '') {
            return [];
        }

        preg_match_all('/[A-E]/', strtoupper($raw), $matches);

        return collect($matches[0] ?? [])
            ->unique()
            ->filter(fn ($lbl) => isset($options[$lbl]))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, string>  $aliases
     */
    private function findCol(array $header, array $aliases): ?int
    {
        foreach ($header as $idx => $col) {
            if (in_array($col, $aliases, true)) {
                return $idx;
            }
        }

        return null;
    }
}
