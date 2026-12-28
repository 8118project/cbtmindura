@extends('layouts.admin')

@section('title', 'Setting & Jadwal Ujian')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Setting &amp; Manajemen Ujian</h4>
        <div class="text-muted small">Atur jadwal, durasi, KKM, target kelas, token, dan soal untuk siswa</div>
    </div>
    <a href="{{ route('admin.exams.create') }}" class="btn btn-mindura btn-sm">+ Buat Ujian Baru</a>
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Filter Mata Pelajaran</label>
            <select name="subject_id" class="form-select form-select-sm">
                <option value="">Semua Mapel</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Judul Ujian &amp; Mapel</th>
                    <th>Target Peserta</th>
                    <th>Pengaturan</th>
                    <th class="text-center">Soal</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($exams as $exam)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $exam->title }}</div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                {{ $exam->subject->name ?? '-' }}
                                @if($exam->token)
                                    &bull; Token: <span class="badge bg-dark">{{ $exam->token }}</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($exam->target_type === 'all')
                                <span class="badge bg-primary">Semua Siswa</span>
                            @else
                                @foreach($exam->classrooms as $cls)
                                    <span class="badge bg-light text-dark border">{{ $cls->name }}</span>
                                @endforeach
                            @endif
                        </td>
                        <td style="font-size: 0.78rem;">
                            <div>Durasi: <strong>{{ $exam->duration_minutes }} menit</strong> &bull; KKM: <strong>{{ (float) $exam->passing_score }}</strong></div>
                            <div class="text-muted">
                                PGK: {{ $exam->pgk_scoring_mode === 'partial' ? 'Skor Parsial' : 'Skor Penuh' }} &bull; Maks: {{ $exam->max_attempts }}x
                            </div>
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.exams.questions', $exam) }}" class="btn btn-sm btn-outline-success">
                                {{ $exam->questions_count }} Soal
                            </a>
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.exams.toggle-publish', $exam) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $exam->is_published ? 'btn-success' : 'btn-outline-secondary' }}">
                                    {{ $exam->is_published ? 'Aktif / Publik' : 'Draft' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.exams.edit', $exam) }}" class="btn btn-sm btn-outline-primary">Setting</a>
                            <form action="{{ route('admin.exams.destroy', $exam) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus ujian ini beserta semua hasil siswanya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada paket ujian. Klik "+ Buat Ujian Baru" untuk memulai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($exams->hasPages())
        <div class="card-footer bg-white">{{ $exams->links() }}</div>
    @endif
</div>
@endsection
