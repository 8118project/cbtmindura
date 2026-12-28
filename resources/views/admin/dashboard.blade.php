@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@php
    $passRate = $stats['attempts_completed'] > 0
        ? round(($stats['attempts_passed'] / $stats['attempts_completed']) * 100)
        : 0;
    $pgRate = $stats['questions'] > 0
        ? round(($stats['questions_pg'] / $stats['questions']) * 100)
        : 0;
    $pgkRate = $stats['questions'] > 0 ? 100 - $pgRate : 0;
    $maxSubQuestions = max(1, (int) $subjectBreakdown->max('questions_count'));
@endphp

@section('content')
{{-- Dynamic Welcome Hero Banner --}}
<div class="hero-banner p-4 mb-4">
    <div class="row align-items-center g-3 position-relative" style="z-index: 1;">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="clock-chip d-inline-flex align-items-center gap-2">
                    <span class="live-dot"></span>
                    <span id="adminLiveClock">--:--:-- WIB</span>
                </span>
                @if($stats['attempts_ongoing'] > 0)
                    <span class="clock-chip d-inline-flex align-items-center gap-2" style="background: rgba(245,158,11,0.28); border-color: rgba(254,243,199,0.5);">
                        <span class="live-dot live-dot-warning"></span>
                        <span>{{ $stats['attempts_ongoing'] }} Siswa Sedang Ujian</span>
                    </span>
                @else
                    <span class="clock-chip d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-stars text-warning"></i> Panel Guru &amp; Admin MIN 2 Jepara
                    </span>
                @endif
            </div>
            <h3 class="fw-bold mb-1">
                <span id="adminGreeting">Selamat Datang</span>, {{ auth()->user()->name }}
            </h3>
            <p class="mb-0 opacity-90 small">
                Kelola bank soal PG &amp; PG Kompleks, jadwalkan ujian siswa, dan pantau hasil evaluasi secara real-time.
            </p>
        </div>
        <div class="col-lg-4 text-lg-end d-flex flex-wrap gap-2 justify-content-lg-end">
            <button type="button" id="autoRefreshToggle" class="btn btn-sm text-white px-3" style="background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28);" title="Otomatis refresh tiap 30 detik saat memantau ujian">
                <i class="bi bi-arrow-clockwise me-1"></i> <span id="autoRefreshLabel">Live Monitor: OFF</span>
            </button>
            <a href="{{ route('admin.questions.create') }}" class="btn btn-light text-mindura fw-bold">
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Soal
            </a>
            <a href="{{ route('admin.exams.create') }}" class="btn btn-gold">
                <i class="bi bi-calendar-plus-fill me-1"></i> Buat Ujian
            </a>
        </div>
    </div>
</div>

{{-- 4 Animated KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.subjects.index') }}" class="text-decoration-none">
            <div class="card stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">Mata Pelajaran</div>
                        <div class="fs-2 fw-bold text-dark lh-sm my-1 count-up" data-target="{{ $stats['subjects'] }}">0</div>
                        <span class="badge badge-soft-teal rounded-pill">
                            <i class="bi bi-building me-1"></i>{{ $stats['classrooms'] }} Kelas/Rombel
                        </span>
                    </div>
                    <div class="stat-icon stat-icon-teal"><i class="bi bi-book-half"></i></div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.questions.index') }}" class="text-decoration-none">
            <div class="card stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">Total Bank Soal</div>
                        <div class="fs-2 fw-bold text-dark lh-sm my-1 count-up" data-target="{{ $stats['questions'] }}">0</div>
                        <span class="badge badge-soft-info rounded-pill">
                            PG: {{ $stats['questions_pg'] }} &bull; PGK: {{ $stats['questions_pgk'] }}
                        </span>
                    </div>
                    <div class="stat-icon stat-icon-blue"><i class="bi bi-journal-check"></i></div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.exams.index') }}" class="text-decoration-none">
            <div class="card stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">Paket Ujian</div>
                        <div class="fs-2 fw-bold text-dark lh-sm my-1 count-up" data-target="{{ $stats['exams'] }}">0</div>
                        <span class="badge badge-soft-success rounded-pill">
                            <i class="bi bi-broadcast me-1"></i>{{ $stats['exams_published'] }} Aktif / Publik
                        </span>
                    </div>
                    <div class="stat-icon stat-icon-emerald"><i class="bi bi-clipboard2-check-fill"></i></div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.users.index') }}" class="text-decoration-none">
            <div class="card stat-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="text-muted small fw-semibold">Total Siswa</div>
                        <div class="fs-2 fw-bold text-dark lh-sm my-1 count-up" data-target="{{ $stats['students'] }}">0</div>
                        <span class="badge badge-soft-warning rounded-pill">
                            <i class="bi bi-graph-up me-1"></i>Rata-rata: {{ $stats['avg_score'] }}
                        </span>
                    </div>
                    <div class="stat-icon stat-icon-amber"><i class="bi bi-people-fill"></i></div>
                </div>
            </div>
        </a>
    </div>
</div>

{{-- Live Ongoing Exams Strip (Muncul otomatis jika ada siswa sedang ujian) --}}
@if($ongoingAttempts->isNotEmpty())
<div class="card border-0 shadow-sm mb-4" style="border-left: 5px solid #f59e0b !important;">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <span class="live-dot live-dot-warning"></span>
            <h6 class="fw-bold mb-0">Sedang Mengerjakan Ujian Sekarang ({{ $ongoingAttempts->count() }} Siswa)</h6>
        </div>
        <span class="small text-muted">Sisa waktu real-time</span>
    </div>
    <div class="card-body py-2">
        <div class="row g-2">
            @foreach($ongoingAttempts as $live)
                <div class="col-md-6 col-xl-4">
                    <div class="p-2 rounded-3 bg-light border d-flex justify-content-between align-items-center small">
                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                            <div class="avatar-initials" style="width: 32px; height: 32px; font-size: 0.72rem;">
                                {{ strtoupper(substr($live->user->name ?? 'S', 0, 2)) }}
                            </div>
                            <div class="text-truncate">
                                <div class="fw-bold text-truncate">{{ $live->user->name ?? '-' }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                    {{ $live->user->classroom->name ?? '-' }} &bull; {{ $live->exam->subject->name ?? '-' }}
                                </div>
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark ms-2 countdown-timer" data-seconds="{{ $live->remainingSeconds() }}">--:--:--</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="row g-3">
    {{-- Interactive Recent Exam Results --}}
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="stat-icon stat-icon-teal" style="width: 34px; height: 34px; font-size: 0.95rem;">
                            <i class="bi bi-award-fill"></i>
                        </span>
                        <div>
                            <h6 class="fw-bold mb-0">Hasil Ujian Terbaru</h6>
                            <div class="text-muted" style="font-size: 0.74rem;">{{ $stats['attempts_completed'] }} pengerjaan telah selesai dinilai</div>
                        </div>
                    </div>
                    <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-secondary">
                        Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>

                {{-- Instant Filter Toolbar --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                    <div class="d-flex flex-wrap gap-1" id="adminResultFilter">
                        <button type="button" class="filter-pill active py-1 px-3" data-filter="all">Semua</button>
                        <button type="button" class="filter-pill py-1 px-3" data-filter="passed">Tuntas</button>
                        <button type="button" class="filter-pill py-1 px-3" data-filter="failed">Belum Tuntas</button>
                    </div>
                    <div class="input-group input-group-sm" style="max-width: 230px;">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" id="adminResultSearch" class="form-control border-start-0 ps-0" placeholder="Cari siswa / ujian...">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small" id="recentAttemptsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Siswa</th>
                            <th>Ujian &amp; Mapel</th>
                            <th class="text-center">Nilai</th>
                            <th class="text-center">Status</th>
                            <th>Selesai</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAttempts as $att)
                            <tr class="attempt-row"
                                data-status="{{ $att->is_passed ? 'passed' : 'failed' }}"
                                data-search="{{ strtolower(($att->user->name ?? '').' '.($att->user->classroom->name ?? '').' '.($att->exam->title ?? '').' '.($att->exam->subject->name ?? '')) }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-initials">
                                            {{ strtoupper(substr($att->user->name ?? 'S', 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $att->user->name ?? '-' }}</div>
                                            <div class="text-muted" style="font-size: 0.74rem;">{{ $att->user->classroom->name ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $att->exam->title ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        <i class="bi bi-book me-1"></i>{{ $att->exam->subject->name ?? '-' }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold fs-6 {{ $att->is_passed ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($att->final_score, 1) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 py-1 {{ $att->is_passed ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                        <i class="bi {{ $att->is_passed ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} me-1"></i>
                                        {{ $att->is_passed ? 'Tuntas' : 'Belum Tuntas' }}
                                    </span>
                                </td>
                                <td class="text-muted text-nowrap">
                                    {{ optional($att->finished_at)->format('d/m H:i') }}
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.reports.show', $att) }}" class="btn btn-sm btn-light border" title="Lihat Detail Jawaban">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                    Belum ada siswa yang menyelesaikan ujian.
                                </td>
                            </tr>
                        @endforelse
                        <tr id="emptySearchRow" class="d-none">
                            <td colspan="6" class="text-center text-muted py-4">
                                Tidak ada data hasil ujian yang cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Right Column: Visual Statistics, Subject Breakdown & Published Exams --}}
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill text-mindura me-2"></i>Ringkasan Statistik</h6>
            </div>
            <div class="card-body small">
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fw-semibold">Tingkat Ketuntasan Siswa</span>
                        <span class="fw-bold text-success">{{ $passRate }}%</span>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 99px;">
                        <div class="progress-bar bg-success" style="width: {{ $passRate }}%;"></div>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 0.74rem;">
                        {{ $stats['attempts_passed'] }} tuntas dari {{ $stats['attempts_completed'] }} hasil ujian
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fw-semibold">Komposisi Bank Soal</span>
                        <span class="text-muted">PG {{ $pgRate }}% &bull; PGK {{ $pgkRate }}%</span>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 99px;">
                        <div class="progress-bar bg-info" style="width: {{ $pgRate }}%;" title="Pilihan Ganda"></div>
                        <div class="progress-bar bg-warning" style="width: {{ $pgkRate }}%;" title="Pilihan Ganda Kompleks"></div>
                    </div>
                </div>

                @if($subjectBreakdown->isNotEmpty())
                <div class="pt-2 border-top">
                    <div class="fw-semibold mb-2">Sebaran Soal per Mapel</div>
                    @foreach($subjectBreakdown as $sub)
                        @php $w = round(($sub->questions_count / $maxSubQuestions) * 100); @endphp
                        <a href="{{ route('admin.questions.index', ['subject_id' => $sub->id]) }}" class="d-block text-decoration-none text-dark mb-2">
                            <div class="d-flex justify-content-between" style="font-size: 0.78rem;">
                                <span>{{ $sub->name }}</span>
                                <span class="fw-bold text-mindura">{{ $sub->questions_count }} soal</span>
                            </div>
                            <div class="progress mt-1" style="height: 6px; border-radius: 99px;">
                                <div class="progress-bar bg-mindura" style="width: {{ $w }}%;"></div>
                            </div>
                        </a>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <div class="card flex-grow-1">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-lightning-charge-fill text-warning me-1"></i>Ujian Dipublikasikan</h6>
                <a href="{{ route('admin.exams.index') }}" class="small text-decoration-none text-mindura fw-semibold">Kelola</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($activeExams as $exam)
                    <a href="{{ route('admin.exams.edit', $exam) }}" class="list-group-item list-group-item-action py-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-bold small text-dark">{{ $exam->title }}</div>
                                <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                    <span class="badge badge-soft-teal me-1">{{ $exam->subject->name }}</span>
                                    {{ $exam->questions_count }} soal &bull; {{ $exam->duration_minutes }} mnt
                                </div>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </div>
                    </a>
                @empty
                    <div class="p-4 text-center text-muted small">Belum ada ujian yang dipublikasikan.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Live Clock & Dynamic Greeting
    const clockEl = document.getElementById('adminLiveClock');
    const greetEl = document.getElementById('adminGreeting');

    function updateClock() {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const ss = String(now.getSeconds()).padStart(2, '0');
        if (clockEl) clockEl.textContent = `${hh}:${mm}:${ss} WIB`;

        const h = now.getHours();
        let greet = 'Selamat Datang';
        if (h >= 4 && h < 11) greet = 'Selamat Pagi';
        else if (h >= 11 && h < 15) greet = 'Selamat Siang';
        else if (h >= 15 && h < 18) greet = 'Selamat Sore';
        else greet = 'Selamat Malam';
        if (greetEl) greetEl.textContent = greet;
    }
    updateClock();
    setInterval(updateClock, 1000);

    // 2. Smooth Count-Up Animation for KPI Numbers
    document.querySelectorAll('.count-up').forEach(el => {
        const target = parseFloat(el.dataset.target || '0');
        const duration = 550;
        const start = performance.now();
        function step(now) {
            const p = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased);
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    });

    // 3. Countdown Timers for Live Ongoing Students
    const timers = Array.from(document.querySelectorAll('.countdown-timer')).map(el => ({
        el,
        sec: parseInt(el.dataset.seconds || '0', 10)
    }));
    if (timers.length > 0) {
        function tickTimers() {
            timers.forEach(t => {
                const s = Math.max(0, t.sec);
                const h = String(Math.floor(s / 3600)).padStart(2, '0');
                const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
                const sc = String(s % 60).padStart(2, '0');
                t.el.textContent = `${h}:${m}:${sc}`;
                if (t.sec > 0) t.sec--;
            });
        }
        tickTimers();
        setInterval(tickTimers, 1000);
    }

    // 4. Instant Filter & Search on Recent Attempts Table
    let currentFilter = 'all';
    const rows = Array.from(document.querySelectorAll('.attempt-row'));
    const searchInput = document.getElementById('adminResultSearch');
    const emptyRow = document.getElementById('emptySearchRow');

    function filterTable() {
        const kw = (searchInput?.value || '').trim().toLowerCase();
        let visible = 0;
        rows.forEach(row => {
            const matchStatus = currentFilter === 'all' || row.dataset.status === currentFilter;
            const matchSearch = kw === '' || row.dataset.search.includes(kw);
            const show = matchStatus && matchSearch;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        if (emptyRow && rows.length > 0) {
            emptyRow.classList.toggle('d-none', visible > 0);
        }
    }

    document.querySelectorAll('#adminResultFilter .filter-pill').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#adminResultFilter .filter-pill').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.dataset.filter;
            filterTable();
        });
    });
    searchInput?.addEventListener('input', filterTable);

    // 5. Optional Live Monitor Auto-Refresh (30s, persisted in localStorage)
    const toggleBtn = document.getElementById('autoRefreshToggle');
    const toggleLabel = document.getElementById('autoRefreshLabel');
    let refreshTimer = null;

    function syncAutoRefresh(enabled) {
        localStorage.setItem('mindura_live_monitor', enabled ? '1' : '0');
        if (refreshTimer) clearInterval(refreshTimer);
        if (enabled) {
            toggleLabel.textContent = 'Live Monitor: ON (30s)';
            toggleBtn.style.background = 'rgba(34, 197, 94, 0.35)';
            refreshTimer = setInterval(() => window.location.reload(), 30000);
        } else {
            toggleLabel.textContent = 'Live Monitor: OFF';
            toggleBtn.style.background = 'rgba(255, 255, 255, 0.16)';
        }
    }

    const savedState = localStorage.getItem('mindura_live_monitor') === '1';
    syncAutoRefresh(savedState);

    toggleBtn?.addEventListener('click', function () {
        const next = localStorage.getItem('mindura_live_monitor') !== '1';
        syncAutoRefresh(next);
    });
});
</script>
@endpush
