@extends('layouts.admin')

@section('title', 'Hasil & Report Nilai')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Hasil, Report &amp; Nilai Ujian</h4>
        <div class="text-muted small">Rekap hasil pengerjaan siswa MIN 2 Jepara</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reports.print', request()->query()) }}" target="_blank" class="btn btn-sm btn-outline-dark">Cetak / PDF</a>
        <a href="{{ route('admin.reports.export-csv', request()->query()) }}" class="btn btn-sm btn-success">Export Excel (CSV)</a>
    </div>
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Ujian</label>
            <select name="exam_id" class="form-select form-select-sm">
                <option value="">Semua Ujian</option>
                @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" {{ request('exam_id') == $ex->id ? 'selected' : '' }}>{{ $ex->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Mapel</label>
            <select name="subject_id" class="form-select form-select-sm">
                <option value="">Semua Mapel</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Kelas</label>
            <select name="classroom_id" class="form-select form-select-sm">
                <option value="">Semua Kelas</option>
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" {{ request('classroom_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Ketuntasan</label>
            <select name="passed" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="1" {{ request('passed') === '1' ? 'selected' : '' }}>Tuntas</option>
                <option value="0" {{ request('passed') === '0' ? 'selected' : '' }}>Belum Tuntas</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nama / NISN...">
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-light">Reset</a>
        </div>
    </div>
</form>

<div class="row g-2 mb-3">
    <div class="col-6 col-md-2"><div class="card p-2 text-center"><div class="small text-muted">Total Peserta</div><div class="fw-bold fs-5">{{ $summary['total'] }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-2 text-center"><div class="small text-muted">Tuntas</div><div class="fw-bold fs-5 text-success">{{ $summary['passed'] }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-2 text-center"><div class="small text-muted">Belum Tuntas</div><div class="fw-bold fs-5 text-danger">{{ $summary['failed'] }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-2 text-center"><div class="small text-muted">Rata-rata</div><div class="fw-bold fs-5 text-primary">{{ $summary['avg'] }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-2 text-center"><div class="small text-muted">Tertinggi</div><div class="fw-bold fs-5 text-mindura">{{ $summary['max'] }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-2 text-center"><div class="small text-muted">Terendah</div><div class="fw-bold fs-5 text-secondary">{{ $summary['min'] }}</div></div></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Ujian &amp; Mapel</th>
                    <th class="text-center">Benar / Soal</th>
                    <th class="text-center">Nilai</th>
                    <th class="text-center">Status</th>
                    <th>Selesai</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attempts as $att)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $att->user->name ?? '-' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $att->user->username ?? '-' }}</div>
                        </td>
                        <td>{{ $att->user->classroom->name ?? '-' }}</td>
                        <td>
                            <div class="fw-semibold">{{ $att->exam->title ?? '-' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $att->exam->subject->name ?? '-' }} (Ke-{{ $att->attempt_number }})</div>
                        </td>
                        <td class="text-center">{{ $att->total_correct }} / {{ $att->total_questions }}</td>
                        <td class="text-center fw-bold fs-6">{{ number_format($att->final_score, 1) }}</td>
                        <td class="text-center">
                            <span class="badge {{ $att->is_passed ? 'bg-success' : 'bg-danger' }}">
                                {{ $att->is_passed ? 'Tuntas' : 'Belum Tuntas' }}
                            </span>
                        </td>
                        <td>{{ optional($att->finished_at)->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.reports.show', $att) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            <form action="{{ route('admin.reports.destroy', $att) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus hasil ujian ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Reset</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data hasil ujian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($attempts->hasPages())
        <div class="card-footer bg-white">{{ $attempts->links() }}</div>
    @endif
</div>
@endsection
