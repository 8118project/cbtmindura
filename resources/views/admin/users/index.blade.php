@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">{{ auth()->user()->isSuperAdmin() ? 'Manajemen Pengguna & Siswa' : 'Data Siswa' }}</h4>
        <div class="text-muted small">Kelola akun login peserta ujian (NISN/Username)</div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#importUserModal">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Import Excel
        </button>
        <button class="btn btn-mindura btn-sm" data-bs-toggle="modal" data-bs-target="#createUserModal">
            + Tambah Pengguna
        </button>
    </div>
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Cari Nama / NISN</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Ketik nama atau NISN...">
        </div>
        @if(auth()->user()->isSuperAdmin())
        <div class="col-md-3">
            <label class="form-label small mb-1">Role</label>
            <select name="role" class="form-select form-select-sm">
                <option value="">Semua Role</option>
                <option value="super_admin" {{ request('role') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin / Guru</option>
                <option value="user" {{ request('role') === 'user' ? 'selected' : '' }}>Siswa</option>
            </select>
        </div>
        @endif
        <div class="col-md-3">
            <label class="form-label small mb-1">Kelas</label>
            <select name="classroom_id" class="form-select form-select-sm">
                <option value="">Semua Kelas</option>
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" {{ request('classroom_id') == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light">Reset</a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nama</th>
                    <th>NISN / Username</th>
                    <th>Role</th>
                    <th>Kelas</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $u->name }}</div>
                            @if($u->email)
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $u->email }}</div>
                            @endif
                        </td>
                        <td><code>{{ $u->username }}</code></td>
                        <td>
                            <span class="badge {{ $u->isSuperAdmin() ? 'bg-dark' : ($u->isAdmin() ? 'bg-info text-dark' : 'bg-light text-dark border') }}">
                                {{ $u->roleLabel() }}
                            </span>
                        </td>
                        <td>{{ $u->classroom->name ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-secondary' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUser{{ $u->id }}">Edit</button>
                            @if($u->id !== auth()->id())
                            <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus akun {{ $u->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada data pengguna.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="card-footer bg-white">{{ $users->links() }}</div>
    @endif
</div>

@foreach($users as $u)
<div class="modal fade" id="editUser{{ $u->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.users.update', $u) }}" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Pengguna</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="{{ $u->name }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">NISN / Username</label>
                    <input type="text" name="username" class="form-control" value="{{ $u->username }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                    <input type="email" name="email" class="form-control" value="{{ $u->email }}">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Baru (kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" class="form-control">
                </div>
                @if(auth()->user()->isSuperAdmin())
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role" class="form-select">
                        <option value="user" {{ $u->role === 'user' ? 'selected' : '' }}>Siswa</option>
                        <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Admin / Guru</option>
                        <option value="super_admin" {{ $u->role === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                    </select>
                </div>
                @else
                    <input type="hidden" name="role" value="user">
                @endif
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kelas (khusus Siswa)</label>
                    <select name="classroom_id" class="form-select">
                        <option value="">-- Tanpa Kelas --</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}" {{ $u->classroom_id == $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="uAct{{ $u->id }}" {{ $u->is_active ? 'checked' : '' }}>
                    <label class="form-check-label small" for="uAct{{ $u->id }}">Akun Aktif</label>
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

<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.users.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Pengguna Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">NISN / Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control" value="123456" required>
                    <div class="form-text">Default siswa bisa menggunakan 123456.</div>
                </div>
                @if(auth()->user()->isSuperAdmin())
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role" class="form-select">
                        <option value="user">Siswa</option>
                        <option value="admin">Admin / Guru</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                @else
                    <input type="hidden" name="role" value="user">
                @endif
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kelas (khusus Siswa)</label>
                    <select name="classroom_id" class="form-select">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createUAct" checked>
                    <label class="form-check-label small" for="createUAct">Akun Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-mindura">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Import Pengguna Kolektif (Excel / CSV) --}}
<div class="modal fade" id="importUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.users.import') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-file-earmark-excel-fill text-success me-1"></i> Import Pengguna Kolektif (Excel / CSV)
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    <div class="fw-semibold mb-2">1. Unduh template terlebih dahulu agar format kolom sesuai:</div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('admin.users.template', ['format' => 'xlsx']) }}" class="btn btn-sm btn-success">
                            <i class="bi bi-download me-1"></i> Download Template Excel (.xlsx)
                        </a>
                        <a href="{{ route('admin.users.template', ['format' => 'csv']) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-filetype-csv me-1"></i> Template CSV
                        </a>
                    </div>
                    <div class="text-muted mt-2" style="font-size: 0.76rem;">
                        Kolom wajib: <code>nama</code> &amp; <code>username</code> (NISN). Kolom opsional: <code>password</code> (default <code>123456</code>), <code>kelas</code> (otomatis dibuat jika belum ada), <code>role</code> (<code>siswa</code>/<code>admin</code>), <code>email</code>.
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">2. Pilih File Excel (.xlsx) atau CSV</label>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.csv" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kelas Default (jika kolom <code>kelas</code> di Excel kosong)</label>
                    <select name="default_classroom_id" class="form-select">
                        <option value="">-- Sesuai isi file Excel --</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="update_existing" value="1" id="updateExistingCheck">
                    <label class="form-check-label small" for="updateExistingCheck">
                        Perbarui data jika NISN / Username sudah terdaftar
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-mindura px-4">
                    <i class="bi bi-upload me-1"></i> Upload &amp; Import
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
