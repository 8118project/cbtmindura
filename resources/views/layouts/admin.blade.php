<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') — MINDURA CBT MIN 2 Jepara</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-official.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/mindura.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="d-lg-flex admin-shell">
        {{-- Modern Emerald Sidebar --}}
        <aside id="adminSidebar" class="admin-sidebar collapse d-lg-flex flex-column">
            <div class="sidebar-brand d-flex align-items-center gap-3">
                <div class="bg-white rounded-3 p-1 d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 46px; height: 46px;">
                    <img src="{{ asset('images/logo-website.jpg') }}" alt="Logo MIN 2 Jepara" class="rounded-2" style="width: 38px; height: 38px; object-fit: contain;">
                </div>
                <div>
                    <div class="fw-bold lh-sm fs-6">MINDURA CBT</div>
                    <div style="font-size: 0.72rem; color: #edb226; font-weight: 600;">MIN 2 Jepara &bull; Akreditasi A</div>
                </div>
            </div>

            <div class="p-3 flex-grow-1">
                <div class="sidebar-section-label">Menu Utama</div>
                <nav class="nav flex-column mb-3">
                    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.subjects.*') ? 'active' : '' }}" href="{{ route('admin.subjects.index') }}">
                        <i class="bi bi-book-half"></i> Mata Pelajaran
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.questions.*') ? 'active' : '' }}" href="{{ route('admin.questions.index') }}">
                        <i class="bi bi-journal-check"></i> Bank Soal (PG &amp; PGK)
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.exams.*') ? 'active' : '' }}" href="{{ route('admin.exams.index') }}">
                        <i class="bi bi-sliders"></i> Setting &amp; Jadwal Ujian
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
                        <i class="bi bi-bar-chart-line-fill"></i> Hasil &amp; Report Nilai
                    </a>
                </nav>

                <div class="sidebar-section-label mt-3">Master Data</div>
                <nav class="nav flex-column">
                    <a class="nav-link {{ request()->routeIs('admin.classrooms.*') ? 'active' : '' }}" href="{{ route('admin.classrooms.index') }}">
                        <i class="bi bi-building"></i> Kelas / Rombel
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                        <i class="bi bi-people-fill"></i> {{ auth()->user()->isSuperAdmin() ? 'Pengguna & Siswa' : 'Data Siswa' }}
                    </a>
                </nav>
            </div>

            <div class="p-3 border-top" style="border-color: rgba(255,255,255,0.12) !important;">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold"
                         style="width: 36px; height: 36px; background: rgba(255,255,255,0.18); font-size: 0.85rem;">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <div class="overflow-hidden">
                        <div class="fw-semibold small text-truncate">{{ auth()->user()->name }}</div>
                        <div style="font-size: 0.7rem; opacity: 0.75;">{{ auth()->user()->roleLabel() }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm w-100 text-white" style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.2);">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Area --}}
        <div class="flex-grow-1 d-flex flex-column min-w-0">
            <header class="admin-topbar d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminSidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div>
                        <span class="fw-bold text-dark">@yield('title', 'Dashboard')</span>
                        <span class="text-muted small d-none d-md-inline ms-2">&bull; Sistem Ujian Berbasis Komputer MIN 2 Jepara</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-soft-teal px-3 py-2 rounded-pill d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-calendar3"></i> {{ now()->format('d M Y') }}
                    </span>
                    <span class="badge bg-light text-dark border px-3 py-2 rounded-pill d-none d-md-inline-flex align-items-center gap-1">
                        <i class="bi bi-shield-check text-mindura"></i> {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1">
                @if(!request()->routeIs('admin.dashboard'))
                    @php
                        $liteMeta = match (true) {
                            request()->routeIs('admin.subjects.*')   => ['icon' => 'bi-book-half', 'desc' => 'Klasifikasi mata pelajaran & struktur kurikulum MIN 2 Jepara'],
                            request()->routeIs('admin.questions.*')  => ['icon' => 'bi-journal-check', 'desc' => 'Kelola bank soal Pilihan Ganda, PG Kompleks, & import cerdas'],
                            request()->routeIs('admin.exams.*')      => ['icon' => 'bi-sliders', 'desc' => 'Atur jadwal, durasi, jumlah soal acak, KKM, & target kelas'],
                            request()->routeIs('admin.reports.*')    => ['icon' => 'bi-bar-chart-line-fill', 'desc' => 'Pantau hasil evaluasi, cetak laporan kop resmi, & export Excel'],
                            request()->routeIs('admin.classrooms.*') => ['icon' => 'bi-building', 'desc' => 'Kelola rombongan belajar / kelas aktif siswa MIN 2 Jepara'],
                            request()->routeIs('admin.users.*')      => ['icon' => 'bi-people-fill', 'desc' => 'Kelola akun guru, admin, & siswa (tambah manual atau import Excel)'],
                            default                                  => ['icon' => 'bi-grid-1x2-fill', 'desc' => 'Sistem Ujian Berbasis Komputer MIN 2 Jepara'],
                        };
                    @endphp
                    <div class="hero-banner-lite mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="subject-card-icon" style="width: 42px; height: 42px; font-size: 1.2rem;">
                                <i class="bi {{ $liteMeta['icon'] }}"></i>
                            </div>
                            <div>
                                <div class="fw-bold fs-5 lh-sm">@yield('title', 'Admin Panel')</div>
                                <div class="opacity-75" style="font-size: 0.78rem;">{{ $liteMeta['desc'] }}</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="clock-chip d-inline-flex align-items-center gap-2 py-1 px-3" style="font-size: 0.75rem;">
                                <span class="live-dot"></span>
                                <span id="liteLiveClock">--:--:-- WIB</span>
                            </span>
                            <a href="{{ route('admin.dashboard') }}" class="clock-chip text-white text-decoration-none d-none d-md-inline-flex align-items-center gap-1 py-1 px-3" style="font-size: 0.75rem;">
                                <i class="bi bi-house-door-fill text-gold"></i> Dashboard
                            </a>
                        </div>
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div>{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i> Periksa kembali input berikut:</div>
                        <ul class="mb-0 ps-3 small">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="px-4 py-3 text-muted small border-top bg-white d-flex justify-content-between flex-wrap gap-2">
                <span>&copy; {{ date('Y') }} <strong>MIN 2 Jepara (MINDURA)</strong> &mdash; Jl. Masjid Jami' No. 7, Bawu, Batealit, Jepara</span>
                <span>NPSN 60712459 &bull; Telp. (0291) 596073</span>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        const el = document.getElementById('liteLiveClock');
        if (!el) return;
        function tick() {
            const d = new Date();
            el.textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0') + ' WIB';
        }
        tick();
        setInterval(tick, 1000);
    })();
    </script>
    @stack('scripts')
</body>
</html>
