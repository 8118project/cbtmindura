@extends('layouts.app')

@section('title', 'Masuk — MINDURA CBT')
@section('main_class', 'min-vh-100 d-flex flex-column justify-content-center py-3 py-md-4')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="card border-0 login-card">
                <div class="row g-0">
                    {{-- Left Branding Panel with Gedung MIN 2 Jepara Photo --}}
                    <div class="col-md-5 login-hero p-3 p-md-4 p-lg-5 d-flex flex-column justify-content-between">
                        <div class="position-relative" style="z-index: 1;">
                            <div class="d-flex align-items-center gap-3 mb-md-3">
                                <div class="bg-white rounded-4 p-1 d-inline-flex align-items-center justify-content-center shadow flex-shrink-0" style="width: 56px; height: 56px;">
                                    <img src="{{ asset('images/logo-website.jpg') }}" alt="Logo MIN 2 Jepara" class="rounded-3" style="width: 48px; height: 48px; object-fit: contain;">
                                </div>
                                <div>
                                    <span class="badge rounded-pill px-2 py-1 mb-1 fw-bold" style="background: #edb226; color: #131d34; font-size: 0.68rem;">
                                        <i class="bi bi-patch-check-fill me-1"></i>Terakreditasi A (Unggul)
                                    </span>
                                    <h5 class="fw-bold mb-0 lh-sm">MINDURA CBT</h5>
                                    <div class="opacity-75" style="font-size: 0.75rem;">MIN 2 Jepara</div>
                                </div>
                            </div>

                            <p class="small opacity-90 mb-3 d-none d-md-block" style="line-height: 1.6;">
                                <em>"Terwujudnya peserta didik yang cerdas, beriman, bertakwa, berakhlak mulia, dan berprestasi dalam bingkai Ahlussunnah wal Jama'ah."</em>
                            </p>

                            <div class="d-none d-md-flex flex-column gap-2 small mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill text-gold"></i>
                                    <span>Soal Pilihan Ganda &amp; PG Kompleks</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill text-gold"></i>
                                    <span>Simpan Jawaban Otomatis (Auto-Save)</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill text-gold"></i>
                                    <span>Rekap Nilai &amp; Laporan Instan</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-top position-relative d-none d-md-block" style="z-index: 1; border-color: rgba(255,255,255,0.18) !important; font-size: 0.74rem; opacity: 0.88;">
                            <div><i class="bi bi-geo-alt-fill text-gold me-1"></i>Jl. Masjid Jami' No. 7, Bawu, Batealit, Jepara</div>
                            <div class="mt-1"><i class="bi bi-telephone-fill text-gold me-1"></i>(0291) 596073 &bull; NPSN 60712459</div>
                        </div>
                    </div>

                    {{-- Right Login Form --}}
                    <div class="col-md-7 bg-white p-4 p-lg-5 d-flex flex-column justify-content-center">
                        <div class="mb-4">
                            <span class="badge badge-soft-teal rounded-pill px-3 py-2 mb-2">
                                <i class="bi bi-mortarboard-fill me-1"></i> Portal Ujian Berbasis Komputer
                            </span>
                            <h4 class="fw-bold mb-1">Selamat Datang di MINDURA CBT</h4>
                            <p class="text-muted small mb-0">Masuk menggunakan NISN (Siswa) atau Username (Guru/Admin).</p>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger py-2 small border-0 d-flex align-items-center gap-2">
                                <i class="bi bi-exclamation-circle-fill"></i>
                                <div>{{ $errors->first() }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.post') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="username" class="form-label small fw-semibold">NISN / Username</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person-fill"></i></span>
                                    <input type="text"
                                           id="username"
                                           name="username"
                                           value="{{ old('username') }}"
                                           class="form-control border-start-0 ps-0 fs-6"
                                           placeholder="Contoh: 2026001 atau admin"
                                           required
                                           autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">Password</label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password"
                                           id="password"
                                           name="password"
                                           class="form-control border-start-0 border-end-0 ps-0 fs-6"
                                           placeholder="Masukkan password"
                                           required>
                                    <button type="button" class="input-group-text bg-light border-start-0 text-muted" id="togglePwd" title="Lihat/Sembunyikan Password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label small text-muted" for="remember">Ingat saya di perangkat ini</label>
                            </div>

                            <button type="submit" class="btn btn-gold btn-lg w-100 py-2">
                                Masuk ke Aplikasi <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('togglePwd')?.addEventListener('click', function () {
    const input = document.getElementById('password');
    const icon = this.querySelector('i');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
});
</script>
@endpush
