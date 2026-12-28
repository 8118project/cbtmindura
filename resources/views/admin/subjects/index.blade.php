@extends('layouts.admin')

@section('title', 'Mata Pelajaran')

@section('content')
<div class="mb-3">
    <h4 class="fw-bold mb-0">Master Mata Pelajaran</h4>
    <div class="text-muted small">Klasifikasi bank soal dan ujian berdasarkan mata pelajaran</div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-bold">Tambah Mata Pelajaran</div>
            <div class="card-body">
                <form action="{{ route('admin.subjects.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kode Mapel</label>
                        <input type="text" name="code" class="form-control" placeholder="Contoh: MTK, IPAS, FQ" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Mata Pelajaran</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Matematika" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keterangan (Opsional)</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="subActive" checked>
                        <label class="form-check-label small" for="subActive">Aktif</label>
                    </div>
                    <button type="submit" class="btn btn-mindura w-100">Simpan Mapel</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Mata Pelajaran</th>
                            <th class="text-center">Bank Soal</th>
                            <th class="text-center">Ujian</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subjects as $subject)
                            <tr>
                                <td><span class="badge bg-light text-dark border">{{ $subject->code }}</span></td>
                                <td>
                                    <div class="fw-semibold">{{ $subject->name }}</div>
                                    @if($subject->description)
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $subject->description }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.questions.index', ['subject_id' => $subject->id]) }}" class="badge bg-primary text-decoration-none">
                                        {{ $subject->questions_count }} soal
                                    </a>
                                </td>
                                <td class="text-center">{{ $subject->exams_count }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $subject->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $subject->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSub{{ $subject->id }}">Edit</button>
                                    <form action="{{ route('admin.subjects.destroy', $subject) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus mata pelajaran beserta semua soalnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada mata pelajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach($subjects as $subject)
<div class="modal fade" id="editSub{{ $subject->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.subjects.update', $subject) }}" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Mata Pelajaran</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kode Mapel</label>
                    <input type="text" name="code" class="form-control" value="{{ $subject->code }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Mata Pelajaran</label>
                    <input type="text" name="name" class="form-control" value="{{ $subject->name }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="description" class="form-control" rows="2">{{ $subject->description }}</textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="subAct{{ $subject->id }}" {{ $subject->is_active ? 'checked' : '' }}>
                    <label class="form-check-label small" for="subAct{{ $subject->id }}">Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-mindura px-4">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection
