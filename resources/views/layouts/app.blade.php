<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MINDURA CBT') — MIN 2 Jepara</title>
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
    @auth
    <div class="bg-mindura-deep text-white py-1 d-none d-md-block" style="font-size: 0.74rem;">
        <div class="container d-flex justify-content-between align-items-center">
            <span><i class="bi bi-geo-alt-fill text-gold me-1"></i>Jl. Masjid Jami' No. 7, Bawu, Batealit, Jepara &bull; Telp. (0291) 596073</span>
            <span><i class="bi bi-patch-check-fill text-gold me-1"></i>Madrasah Ibtidaiyah Negeri Berakreditasi A (Unggul)</span>
        </div>
    </div>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm py-2 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2 text-dark" href="{{ auth()->user()->isStaff() ? route('admin.dashboard') : route('student.dashboard') }}">
                <img src="{{ asset('images/logo-website.jpg') }}" alt="Logo MIN 2 Jepara" class="rounded-3 border" style="width: 40px; height: 40px; object-fit: contain;">
                <div class="lh-sm">
                    <div class="fw-bold text-mindura" style="font-size: 1rem;">MINDURA CBT</div>
                    <div class="text-muted fw-normal" style="font-size: 0.72rem;">MIN 2 Jepara</div>
                </div>
            </a>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-bold small lh-sm text-dark">{{ auth()->user()->name }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">
                        <i class="bi bi-person-badge text-mindura me-1"></i>{{ auth()->user()->username }}
                        @if(auth()->user()->classroom)
                            &bull; {{ auth()->user()->classroom->name }}
                        @endif
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </nav>
    @endauth

    <main class="@yield('main_class', 'py-4')">
        @if(session('success'))
            <div class="container mb-3">
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif
        @if(session('error'))
            <div class="container mb-3">
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif
        @if(session('info'))
            <div class="container mb-3">
                <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-info-circle-fill"></i>
                    <div>{{ session('info') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
