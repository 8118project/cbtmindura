@extends('layouts.admin')

@section('title', 'Kelola Soal Ujian')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Pilih Soal Ujian</h4>
        <div class="text-muted small">{{ $exam->title }} &bull; Mapel: <strong>{{ $exam->subject->name }}</strong> ({{ count($selectedIds) }} soal terpilih)</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.questions.create', ['subject_id' => $exam->subject_id]) }}" class="btn btn-sm btn-outline-success">+ Buat Soal Baru</a>
        <a href="{{ route('admin.exams.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="card card-body mb-3 bg-light">
    <form action="{{ route('admin.exams.questions.sync', $exam) }}" method="POST" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Ambil Soal Secara Acak dari Bank Soal {{ $exam->subject->name }}</label>
            <input type="number" name="random_count" min="1" max="{{ max(1, $availableQuestions->count()) }}" class="form-control form-control-sm" placeholder="Jumlah soal, misal: 10" required>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm btn-outline-primary w-100">Pilih Acak Sekarang</button>
        </div>
        <div class="col-md-5 text-muted small">
            Tersedia {{ $availableQuestions->count() }} soal aktif pada mata pelajaran ini.
        </div>
    </form>
</div>

<form action="{{ route('admin.exams.questions.sync', $exam) }}" method="POST" class="card">
    @csrf
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div class="form-check mb-0">
            <input type="checkbox" class="form-check-input" id="checkAll">
            <label class="form-check-label small fw-semibold" for="checkAll">Pilih Semua Soal</label>
        </div>
        <button type="submit" class="btn btn-mindura btn-sm px-4">Simpan Soal Terpilih</button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th style="width: 40px;"></th>
                    <th style="width: 110px;">Tipe</th>
                    <th>Pertanyaan</th>
                    <th class="text-center" style="width: 80px;">Bobot</th>
                </tr>
            </thead>
            <tbody>
                @forelse($availableQuestions as $q)
                    <tr>
                        <td>
                            <input type="checkbox" name="question_ids[]" value="{{ $q->id }}" class="form-check-input q-check" {{ in_array($q->id, $selectedIds) ? 'checked' : '' }}>
                        </td>
                        <td>
                            <span class="badge {{ $q->isPgk() ? 'bg-warning text-dark' : 'bg-info text-dark' }}">
                                {{ $q->isPgk() ? 'PGK' : 'PG' }}
                            </span>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ \Illuminate\Support\Str::limit(strip_tags($q->question_text), 170) }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $q->options->count() }} pilihan jawaban &bull; {{ $q->difficultyLabel() }}</div>
                        </td>
                        <td class="text-center">{{ (float) $q->score_weight }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            Belum ada soal di Bank Soal untuk mata pelajaran {{ $exam->subject->name }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.getElementById('checkAll')?.addEventListener('change', function () {
    document.querySelectorAll('.q-check').forEach(cb => cb.checked = this.checked);
});
</script>
@endpush
