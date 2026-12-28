@extends('layouts.admin')

@section('title', $question ? 'Edit Soal' : 'Tambah Soal Baru')

@php
    $currentType = old('type', $question->type ?? 'pg');
    $existingOptions = $question ? $question->options->values() : collect();
    $labels = ['A', 'B', 'C', 'D', 'E'];
    $oldOptions = old('options');
    $oldCorrectPg = old('correct_pg');
    $oldCorrectPgk = old('correct_pgk', []);
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">{{ $question ? 'Edit Soal' : 'Tambah Soal Baru' }}</h4>
        <div class="text-muted small">Mendukung Pilihan Ganda (1 jawaban benar) dan Pilihan Ganda Kompleks (lebih dari 1 jawaban benar)</div>
    </div>
    <a href="{{ route('admin.questions.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Kembali</a>
</div>

<form action="{{ $question ? route('admin.questions.update', $question) : route('admin.questions.store') }}" method="POST" enctype="multipart/form-data" class="card">
    @csrf
    @if($question)
        @method('PUT')
    @endif
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Mata Pelajaran</label>
                <select name="subject_id" class="form-select" required>
                    <option value="">-- Pilih Mapel --</option>
                    @foreach($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ old('subject_id', $selectedSubjectId) == $sub->id ? 'selected' : '' }}>
                            {{ $sub->name }} ({{ $sub->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Tipe Soal</label>
                <select name="type" id="questionType" class="form-select" required>
                    <option value="pg" {{ $currentType === 'pg' ? 'selected' : '' }}>Pilihan Ganda (1 Jawaban Benar)</option>
                    <option value="pgk" {{ $currentType === 'pgk' ? 'selected' : '' }}>Pilihan Ganda Kompleks (Lebih dari 1 Benar)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold small">Kesulitan</label>
                <select name="difficulty" class="form-select" required>
                    <option value="easy" {{ old('difficulty', $question->difficulty ?? 'medium') === 'easy' ? 'selected' : '' }}>Mudah</option>
                    <option value="medium" {{ old('difficulty', $question->difficulty ?? 'medium') === 'medium' ? 'selected' : '' }}>Sedang</option>
                    <option value="hard" {{ old('difficulty', $question->difficulty ?? 'medium') === 'hard' ? 'selected' : '' }}>Sulit</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold small">Bobot Nilai</label>
                <input type="number" step="0.5" min="0.5" max="100" name="score_weight" class="form-control" value="{{ old('score_weight', $question ? (float) $question->score_weight : 1) }}" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold small">Teks Pertanyaan</label>
            <textarea name="question_text" rows="4" class="form-control" placeholder="Tuliskan pertanyaan soal di sini..." required>{{ old('question_text', $question->question_text ?? '') }}</textarea>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold small">Gambar Soal (Opsional, maks 2MB)</label>
            <input type="file" name="question_image" class="form-control" accept="image/*">
            @if($question && $question->question_image)
                <div class="mt-2 d-flex align-items-center gap-3">
                    <img src="{{ asset('storage/'.$question->question_image) }}" alt="Gambar soal" class="img-thumbnail" style="max-height: 120px;">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="removeImg">
                        <label class="form-check-label small text-danger" for="removeImg">Hapus gambar ini</label>
                    </div>
                </div>
            @endif
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label fw-semibold mb-0">Pilihan Jawaban &amp; Kunci Jawaban</label>
                <span id="typeHint" class="badge bg-light text-dark border"></span>
            </div>

            @for($i = 0; $i < 5; $i++)
                @php
                    $optModel = $existingOptions->get($i);
                    $optValue = $oldOptions !== null ? ($oldOptions[$i] ?? '') : ($optModel->option_text ?? '');
                    $isCheckedPg = $oldCorrectPg !== null
                        ? ((string) $oldCorrectPg === (string) $i)
                        : ($optModel && $optModel->is_correct);
                    $isCheckedPgk = $oldOptions !== null
                        ? in_array($i, array_map('intval', $oldCorrectPgk), true)
                        : ($optModel && $optModel->is_correct);
                @endphp
                <div class="input-group mb-2">
                    <span class="input-group-text fw-bold" style="width: 44px; justify-content: center;">{{ $labels[$i] }}</span>
                    <div class="input-group-text bg-white">
                        <input class="form-check-input mt-0 pg-key" type="radio" name="correct_pg" value="{{ $i }}" {{ $isCheckedPg ? 'checked' : '' }} title="Tandai kunci jawaban benar">
                        <input class="form-check-input mt-0 pgk-key d-none" type="checkbox" name="correct_pgk[]" value="{{ $i }}" {{ $isCheckedPgk ? 'checked' : '' }} title="Centang jika termasuk jawaban benar">
                    </div>
                    <input type="text" name="options[{{ $i }}]" class="form-control" value="{{ $optValue }}" placeholder="Isi pilihan {{ $labels[$i] }}{{ $i >= 4 ? ' (opsional)' : '' }}">
                </div>
            @endfor
            <div class="form-text">Kosongkan baris opsi E jika hanya ingin memakai 4 pilihan jawaban (A–D).</div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold small">Pembahasan (Opsional)</label>
            <textarea name="explanation" rows="2" class="form-control" placeholder="Penjelasan singkat kunci jawaban...">{{ old('explanation', $question->explanation ?? '') }}</textarea>
        </div>

        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="qActive" {{ old('is_active', $question->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small" for="qActive">Soal Aktif (bisa dipilih untuk ujian)</label>
        </div>
    </div>

    <div class="card-footer bg-white d-flex justify-content-end gap-2">
        <a href="{{ route('admin.questions.index') }}" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-mindura px-4">Simpan Soal</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('questionType');
    const hint = document.getElementById('typeHint');
    const pgInputs = document.querySelectorAll('.pg-key');
    const pgkInputs = document.querySelectorAll('.pgk-key');

    function syncTypeUI() {
        const isPgk = typeSelect.value === 'pgk';
        pgInputs.forEach(el => el.classList.toggle('d-none', isPgk));
        pgkInputs.forEach(el => el.classList.toggle('d-none', !isPgk));
        hint.textContent = isPgk
            ? 'Mode PG Kompleks: Centang semua jawaban yang benar (bisa lebih dari 1)'
            : 'Mode Pilihan Ganda: Pilih tepat 1 jawaban benar';
    }

    typeSelect.addEventListener('change', syncTypeUI);
    syncTypeUI();
});
</script>
@endpush
