@extends('layouts.admin')

@section('title', $exam ? 'Edit Setting Ujian' : 'Buat Ujian Baru')

@php
    $selectedClassrooms = old('classroom_ids', $exam ? $exam->classrooms->pluck('id')->all() : []);
    $targetType = old('target_type', $exam->target_type ?? 'classroom');
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">{{ $exam ? 'Edit Setting Ujian' : 'Buat Paket Ujian Baru' }}</h4>
        <div class="text-muted small">Atur mata pelajaran, target kelas, durasi, metode penilaian PGK, dan opsi ujian</div>
    </div>
    <a href="{{ route('admin.exams.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Kembali</a>
</div>

<form action="{{ $exam ? route('admin.exams.update', $exam) : route('admin.exams.store') }}" method="POST" class="card">
    @csrf
    @if($exam)
        @method('PUT')
    @endif

    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mata Pelajaran</label>
                <select name="subject_id" id="subjectSelect" class="form-select" required>
                    <option value="">-- Pilih Mapel --</option>
                    @foreach($subjects as $sub)
                        <option value="{{ $sub->id }}"
                                data-count="{{ $sub->questions_count ?? 0 }}"
                                {{ old('subject_id', $exam->subject_id ?? '') == $sub->id ? 'selected' : '' }}>
                            {{ $sub->name }} ({{ $sub->questions_count ?? 0 }} soal tersedia)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Judul Ujian</label>
                <input type="text" name="title" class="form-control" value="{{ old('title', $exam->title ?? '') }}" placeholder="Contoh: Penilaian Tengah Semester Matematika Kelas 6" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold">Petunjuk / Keterangan (Opsional)</label>
            <textarea name="description" rows="2" class="form-control" placeholder="Petunjuk singkat untuk siswa sebelum mulai...">{{ old('description', $exam->description ?? '') }}</textarea>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Durasi (Menit)</label>
                <input type="number" name="duration_minutes" min="1" max="600" class="form-control" value="{{ old('duration_minutes', $exam->duration_minutes ?? 60) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">KKM / Nilai Lulus</label>
                <input type="number" step="0.5" min="0" max="100" name="passing_score" class="form-control" value="{{ old('passing_score', $exam ? (float) $exam->passing_score : 75) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Maks. Percobaan</label>
                <input type="number" name="max_attempts" min="1" max="20" class="form-control" value="{{ old('max_attempts', $exam->max_attempts ?? 1) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Token Masuk (Opsional)</label>
                <input type="text" name="token" maxlength="16" class="form-control text-uppercase" value="{{ old('token', $exam->token ?? '') }}" placeholder="Kosongkan jika bebas">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Jadwal Mulai (Opsional)</label>
                <input type="datetime-local" name="start_time" class="form-control" value="{{ old('start_time', $exam && $exam->start_time ? $exam->start_time->format('Y-m-d\TH:i') : '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Jadwal Selesai (Opsional)</label>
                <input type="datetime-local" name="end_time" class="form-control" value="{{ old('end_time', $exam && $exam->end_time ? $exam->end_time->format('Y-m-d\TH:i') : '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Metode Penilaian PG Kompleks (PGK)</label>
                <select name="pgk_scoring_mode" class="form-select" required>
                    <option value="exact" {{ old('pgk_scoring_mode', $exam->pgk_scoring_mode ?? 'partial') === 'exact' ? 'selected' : '' }}>Skor Penuh (Semua opsi benar harus tepat)</option>
                    <option value="partial" {{ old('pgk_scoring_mode', $exam->pgk_scoring_mode ?? 'partial') === 'partial' ? 'selected' : '' }}>Skor Parsial (Proporsional sesuai opsi benar)</option>
                </select>
            </div>
        </div>

        <hr>

        {{-- Pengaturan Jumlah Soal Langsung --}}
        <div class="p-3 rounded-3 mb-3" style="background: #f2f7f5; border: 1px solid #dce8e2;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div class="fw-bold small text-mindura">
                    <i class="bi bi-journal-check me-1"></i> Pengaturan Jumlah Soal Ujian
                </div>
                @if($exam)
                    <div class="small">
                        Terpasang saat ini: <span class="badge bg-mindura">{{ $exam->questions_count ?? $exam->total_questions }} Soal</span>
                        <a href="{{ route('admin.exams.questions', $exam) }}" class="btn btn-sm btn-outline-success ms-1 py-0">Pilih Manual</a>
                    </div>
                @endif
            </div>
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Jumlah Soal (Ambil Acak Otomatis)</label>
                    <input type="number"
                           name="auto_question_count"
                           id="autoQuestionCount"
                           min="1"
                           max="200"
                           class="form-control"
                           value="{{ old('auto_question_count', $exam ? '' : 25) }}"
                           placeholder="{{ $exam ? 'Kosongkan agar soal tetap' : 'Misal: 25 atau 40' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Filter Soal Berdasarkan Kelas (Opsional)</label>
                    <select name="question_grade_filter" class="form-select">
                        <option value="">Semua Kelas di Bank Soal Mapel ini</option>
                        @for($g = 1; $g <= 6; $g++)
                            <option value="{{ $g }}" {{ old('question_grade_filter') == $g ? 'selected' : '' }}>Khusus Soal Kelas {{ $g }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="small text-muted" id="subjectQuestionHint">
                        Isi angka (misal <strong>25</strong>) untuk langsung mengambil soal acak saat disimpan, atau kosongkan jika ingin memilih soal manual satu per satu.
                    </div>
                </div>
            </div>
        </div>

        <hr>

        <div class="mb-3">
            <label class="form-label fw-semibold small d-block">Target Peserta Ujian</label>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="target_type" id="targetAll" value="all" {{ $targetType === 'all' ? 'checked' : '' }}>
                <label class="form-check-label small" for="targetAll">Semua Siswa</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="target_type" id="targetClassroom" value="classroom" {{ $targetType === 'classroom' ? 'checked' : '' }}>
                <label class="form-check-label small" for="targetClassroom">Kelas / Rombel Tertentu</label>
            </div>

            <div id="classroomPicker" class="mt-2 p-3 bg-light rounded border {{ $targetType === 'all' ? 'd-none' : '' }}">
                <div class="small fw-semibold mb-2">Pilih Kelas yang Dapat Mengerjakan:</div>
                <div class="d-flex flex-wrap gap-3">
                    @foreach($classrooms as $cls)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="classroom_ids[]" value="{{ $cls->id }}" id="clsPick{{ $cls->id }}" {{ in_array($cls->id, $selectedClassrooms) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="clsPick{{ $cls->id }}">{{ $cls->name }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <hr>

        <div class="row g-2">
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="shuffle_questions" value="1" id="shufQ" {{ old('shuffle_questions', $exam->shuffle_questions ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="shufQ">Acak Urutan Soal</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="shuffle_options" value="1" id="shufO" {{ old('shuffle_options', $exam->shuffle_options ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="shufO">Acak Opsi Jawaban</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="show_result" value="1" id="showRes" {{ old('show_result', $exam->show_result ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="showRes">Tampilkan Nilai ke Siswa</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="isPub" {{ old('is_published', $exam->is_published ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold text-success" for="isPub">Publikasikan Ujian</label>
                </div>
            </div>
        </div>
    </div>

    <div class="card-footer bg-white d-flex justify-content-end gap-2">
        <a href="{{ route('admin.exams.index') }}" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-mindura px-4">Simpan Pengaturan</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const picker = document.getElementById('classroomPicker');
    document.querySelectorAll('input[name="target_type"]').forEach(el => {
        el.addEventListener('change', () => {
            picker.classList.toggle('d-none', document.getElementById('targetAll').checked);
        });
    });

    const subjectSelect = document.getElementById('subjectSelect');
    const hint = document.getElementById('subjectQuestionHint');
    function updateSubjectHint() {
        const opt = subjectSelect?.selectedOptions?.[0];
        const count = opt?.dataset?.count;
        if (count !== undefined && subjectSelect.value !== '') {
            hint.innerHTML = `Tersedia <strong class="text-mindura">${count} soal aktif</strong> di Bank Soal mapel ini. Kosongkan jumlah jika ingin memilih manual.`;
        }
    }
    subjectSelect?.addEventListener('change', updateSubjectHint);
    updateSubjectHint();
});
</script>
@endpush
