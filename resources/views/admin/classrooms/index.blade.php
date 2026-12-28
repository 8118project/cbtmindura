@extends('layouts.admin')

@section('title', 'Kelas / Rombel')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Master Kelas / Rombel</h4>
        <div class="text-muted small">Kelola rombongan belajar siswa MIN 2 Jepara</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-bold">Tambah Kelas Baru</div>
            <div class="card-body">
                <form action="{{ route('admin.classrooms.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kelas</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Kelas 6A" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tingkat (Kelas 1 - 6)</label>
                        <select name="grade_level" class="form-select" required>
                            @for($i = 1; $i <= 6; $i++)
                                <option value="{{ $i }}">Kelas {{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tahun Ajaran</label>
                        <input type="text" name="academic_year" class="form-control" value="2026/2027" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="clsActive" checked>
                        <label class="form-check-label small" for="clsActive">Aktif</label>
                    </div>
                    <button type="submit" class="btn btn-mindura w-100">Simpan Kelas</button>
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
                            <th>Nama Kelas</th>
                            <th>Tingkat</th>
                            <th>Tahun Ajaran</th>
                            <th class="text-center">Siswa</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classrooms as $classroom)
                            <tr>
                                <td class="fw-semibold">{{ $classroom->name }}</td>
                                <td>Kelas {{ $classroom->grade_level }}</td>
                                <td>{{ $classroom->academic_year }}</td>
                                <td class="text-center"><span class="badge bg-secondary">{{ $classroom->students_count }}</span></td>
                                <td class="text-center">
                                    <span class="badge {{ $classroom->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editClass{{ $classroom->id }}">Edit</button>
                                    <form action="{{ route('admin.classrooms.destroy', $classroom) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kelas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada data kelas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach($classrooms as $classroom)
<div class="modal fade" id="editClass{{ $classroom->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.classrooms.update', $classroom) }}" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Kelas</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kelas</label>
                    <input type="text" name="name" class="form-control" value="{{ $classroom->name }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tingkat</label>
                    <select name="grade_level" class="form-select">
                        @for($i = 1; $i <= 6; $i++)
                            <option value="{{ $i }}" {{ $classroom->grade_level == $i ? 'selected' : '' }}>Kelas {{ $i }}</option>
                        @endfor
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tahun Ajaran</label>
                    <input type="text" name="academic_year" class="form-control" value="{{ $classroom->academic_year }}" required>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive{{ $classroom->id }}" {{ $classroom->is_active ? 'checked' : '' }}>
                    <label class="form-check-label small" for="editActive{{ $classroom->id }}">Aktif</label>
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
