@extends('layouts.app')

@section('title', 'Beranda Siswa')

@php
    $completedAttempts = $myAttempts->filter(fn($a) => !$a->isInProgress());
    $passedCount = $completedAttempts->where('is_passed', true)->count();
    $studentAvg = $completedAttempts->count() ? round((float) $completedAttempts->avg('final_score'), 1) : 0;
    $bestScore = $completedAttempts->count() ? round((float) $completedAttempts->max('final_score'), 1) : 0;
    $activeAttempt = $myAttempts->first(fn($a) => $a->isInProgress() && $a->remainingSeconds() > 0);
    $subjectsList = $exams->pluck('subject')->filter()->unique('id')->values();

    $countReady = 0;
    $countOngoing = 0;
    $countDone = 0;

    $preparedExams = $exams->map(function ($exam) use ($attemptsByExam, &$countReady, &$countOngoing, &$countDone) {
        $examAttempts = $attemptsByExam->get($exam->id, collect());
        $inProgress = $examAttempts->firstWhere('status', \App\Models\ExamAttempt::STATUS_IN_PROGRESS);
        $usedCount = $examAttempts->count();
        $availability = $exam->availabilityStatus();

        if ($inProgress) {
            $state = 'ongoing';
            $countOngoing++;
        } elseif ($usedCount >= $exam->max_attempts) {
            $state = 'done';
            $countDone++;
        } elseif ($availability === 'active') {
            $state = 'ready';
            $countReady++;
        } else {
            $state = $availability; // upcoming or ended
        }

        return [
            'exam' => $exam,
            'attempts' => $examAttempts,
            'in_progress' => $inProgress,
            'used_count' => $usedCount,
            'availability' => $availability,
            'state' => $state,
        ];
    });
@endphp

@section('content')
<div class="container">
    {{-- Dynamic Greeting Hero Banner --}}
    <div class="hero-banner p-4 mb-4">
        <div class="row align-items-center g-3 position-relative" style="z-index: 1;">
            <div class="col-lg-7">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="clock-chip d-inline-flex align-items-center gap-2">
                        <span class="live-dot"></span>
                        <span id="liveClock">--:--:-- WIB</span>
                    </span>
                    <span class="clock-chip d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-calendar3"></i>
                        <span id="liveDate">{{ now()->translatedFormat('l, d F Y') }}</span>
                    </span>
                </div>
                <h3 class="fw-bold mb-1">
                    <span id="dynamicGreeting">Assalamu'alaikum</span>, {{ $user->name }}!
                </h3>
                <div class="small opacity-90 mb-2">
                    <i class="bi bi-person-badge me-1"></i>NISN: <strong>{{ $user->username }}</strong>
                    &bull; <i class="bi bi-building ms-1 me-1"></i>Kelas: <strong>{{ $user->classroom->name ?? 'Belum diatur' }}</strong>
                    &bull; MIN 2 Jepara
                </div>
                <div class="small opacity-75" id="motivationText">
                    <i class="bi bi-stars text-warning me-1"></i> Tetap semangat belajar, baca soal dengan teliti, dan berdoa sebelum mulai!
                </div>
            </div>

            <div class="col-lg-5">
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="rounded-4 p-3 h-100" style="background: rgba(255,255,255,0.14); backdrop-filter: blur(4px);">
                            <div class="fs-3 fw-bold lh-sm count-up" data-target="{{ $countReady + $countOngoing }}">0</div>
                            <div style="font-size: 0.72rem; opacity: 0.88;">Ujian Aktif</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="rounded-4 p-3 h-100" style="background: rgba(255,255,255,0.14); backdrop-filter: blur(4px);">
                            <div class="fs-3 fw-bold lh-sm count-up" data-target="{{ $studentAvg }}" data-decimal="1">0</div>
                            <div style="font-size: 0.72rem; opacity: 0.88;">Rata-rata</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="rounded-4 p-3 h-100" style="background: rgba(255,255,255,0.14); backdrop-filter: blur(4px);">
                            <div class="fs-3 fw-bold lh-sm count-up" data-target="{{ $bestScore }}" data-decimal="1">0</div>
                            <div style="font-size: 0.72rem; opacity: 0.88;">Nilai Terbaik</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Live Alert Banner jika ada Ujian yang Sedang Dikerjakan --}}
    @if($activeAttempt)
        <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important;">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3 py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon stat-icon-amber">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="live-dot live-dot-warning"></span>
                            <span class="fw-bold text-dark">Ujian Sedang Berlangsung!</span>
                        </div>
                        <div class="small text-muted">
                            <strong>{{ $activeAttempt->exam->title }}</strong> &bull;
                            Sisa waktu: <span class="fw-bold text-danger countdown-timer" data-seconds="{{ $activeAttempt->remainingSeconds() }}">--:--:--</span>
                        </div>
                    </div>
                </div>
                <a href="{{ route('student.exams.take', $activeAttempt) }}" class="btn btn-warning fw-bold px-4">
                    <i class="bi bi-play-circle-fill me-1"></i> Lanjutkan Sekarang
                </a>
            </div>
        </div>
    @endif

    {{-- Dynamic Filter & Search Toolbar --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap gap-2" id="statusFilterGroup">
                        <button type="button" class="filter-pill active" data-status="all">
                            <i class="bi bi-grid-fill"></i> Semua <span class="badge bg-white text-dark rounded-pill ms-1">{{ $exams->count() }}</span>
                        </button>
                        <button type="button" class="filter-pill" data-status="ready">
                            <i class="bi bi-play-fill"></i> Bisa Dikerjakan <span class="badge bg-light text-dark rounded-pill ms-1">{{ $countReady }}</span>
                        </button>
                        @if($countOngoing > 0)
                            <button type="button" class="filter-pill" data-status="ongoing">
                                <i class="bi bi-hourglass-split"></i> Berjalan <span class="badge bg-warning text-dark rounded-pill ms-1">{{ $countOngoing }}</span>
                            </button>
                        @endif
                        <button type="button" class="filter-pill" data-status="done">
                            <i class="bi bi-check-circle-fill"></i> Selesai <span class="badge bg-light text-dark rounded-pill ms-1">{{ $countDone }}</span>
                        </button>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" id="examSearchInput" class="form-control border-start-0 ps-0" placeholder="Cari ujian atau mapel...">
                    </div>
                </div>
            </div>

            @if($subjectsList->count() > 1)
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top" id="subjectFilterGroup">
                    <span class="small text-muted fw-semibold me-1"><i class="bi bi-funnel me-1"></i>Mapel:</span>
                    <button type="button" class="btn btn-sm btn-mindura rounded-pill px-3 subject-pill" data-subject="all">Semua</button>
                    @foreach($subjectsList as $sub)
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 subject-pill" data-subject="{{ $sub->id }}">
                            {{ $sub->name }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Dynamic Exam Cards Grid --}}
    <div class="row g-3 mb-4" id="examsGrid">
        @forelse($preparedExams as $idx => $item)
            @php
                $exam = $item['exam'];
                $inProgress = $item['in_progress'];
                $usedCount = $item['used_count'];
                $availability = $item['availability'];
                $state = $item['state'];
                $upcomingSeconds = ($availability === 'upcoming' && $exam->start_time)
                    ? max(0, (int) now()->diffInSeconds($exam->start_time, false))
                    : 0;
            @endphp
            <div class="col-md-6 exam-card-col"
                 data-state="{{ $state }}"
                 data-subject="{{ $exam->subject_id }}"
                 data-search="{{ strtolower($exam->title.' '.($exam->subject->name ?? '').' '.($exam->description ?? '')) }}">
                <div class="card stat-card exam-item-card h-100 border-0" style="animation-delay: {{ $idx * 0.05 }}s;">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap">
                            <span class="badge badge-soft-teal rounded-pill px-3 py-2">
                                <i class="bi bi-book me-1"></i>{{ $exam->subject->name }}
                            </span>
                            <div class="d-flex align-items-center gap-1">
                                @if($state === 'ongoing')
                                    <span class="badge badge-soft-warning rounded-pill px-3 py-2">
                                        <i class="bi bi-hourglass-split me-1"></i>Sedang Dikerjakan
                                    </span>
                                @elseif($state === 'done')
                                    <span class="badge badge-soft-success rounded-pill px-3 py-2">
                                        <i class="bi bi-check-circle-fill me-1"></i>Selesai
                                    </span>
                                @elseif($state === 'ready')
                                    <span class="badge badge-soft-info rounded-pill px-3 py-2">
                                        <i class="bi bi-lightning-charge-fill me-1"></i>Siap Dikerjakan
                                    </span>
                                @endif

                                @if($exam->token)
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-2" title="Memerlukan Token">
                                        <i class="bi bi-key-fill text-warning"></i>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <h5 class="fw-bold mb-1 text-dark">{{ $exam->title }}</h5>
                        @if($exam->description)
                            <p class="text-muted small mb-3">{{ $exam->description }}</p>
                        @endif

                        <div class="d-flex flex-wrap gap-2 small mb-4">
                            <span class="badge bg-light text-dark border py-2 px-2">
                                <i class="bi bi-list-ol text-mindura me-1"></i>{{ $exam->questions_count }} Soal
                            </span>
                            <span class="badge bg-light text-dark border py-2 px-2">
                                <i class="bi bi-stopwatch text-primary me-1"></i>{{ $exam->duration_minutes }} Menit
                            </span>
                            <span class="badge bg-light text-dark border py-2 px-2">
                                <i class="bi bi-arrow-repeat text-secondary me-1"></i>{{ $usedCount }}/{{ $exam->max_attempts }}x
                            </span>
                        </div>

                        <div class="mt-auto">
                            @if($inProgress)
                                <a href="{{ route('student.exams.take', $inProgress) }}" class="btn btn-warning w-100 py-2 fw-bold">
                                    <i class="bi bi-play-circle-fill me-1"></i> Lanjutkan Ujian
                                    <span class="ms-1 small countdown-timer" data-seconds="{{ $inProgress->remainingSeconds() }}"></span>
                                </a>
                            @elseif($usedCount >= $exam->max_attempts)
                                @php $lastAtt = $item['attempts']->first(); @endphp
                                <a href="{{ route('student.exams.result', $lastAtt) }}" class="btn btn-outline-success w-100 py-2">
                                    <i class="bi bi-award-fill me-1"></i> Lihat Hasil &amp; Nilai
                                </a>
                            @elseif($availability === 'upcoming')
                                <button class="btn btn-secondary w-100 py-2" disabled>
                                    <i class="bi bi-clock me-1"></i> Mulai dalam
                                    <span class="countdown-timer fw-bold" data-seconds="{{ $upcomingSeconds }}" data-reload="1">--:--:--</span>
                                </button>
                            @elseif($availability === 'ended')
                                <button class="btn btn-secondary w-100 py-2" disabled>
                                    <i class="bi bi-lock-fill me-1"></i> Waktu Ujian Berakhir
                                </button>
                            @else
                                <a href="{{ route('student.exams.confirm', $exam) }}" class="btn btn-gold w-100 py-2">
                                    Mulai Kerjakan Ujian <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-body text-center text-muted py-5 border-0 shadow-sm">
                    <i class="bi bi-calendar2-x fs-1 mb-2 opacity-50"></i>
                    <div class="fw-semibold">Belum ada ujian yang tersedia untuk kelas Anda saat ini.</div>
                </div>
            </div>
        @endforelse
    </div>

    {{-- Empty state when filtered --}}
    <div id="emptyFilterState" class="card card-body text-center text-muted py-5 border-0 shadow-sm mb-4 d-none">
        <i class="bi bi-search fs-1 mb-2 opacity-50"></i>
        <div class="fw-semibold">Tidak ada ujian yang cocok dengan filter pencarian.</div>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-3 mx-auto" id="resetFilterBtn">Tampilkan Semua Ujian</button>
    </div>

    {{-- Galeri Semangat & Prestasi MIN 2 Jepara --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="gallery-mini-card">
                <img src="{{ asset('images/hero-gedung.jpeg') }}" alt="Gedung MIN 2 Jepara">
                <div class="gallery-mini-caption"><i class="bi bi-building text-gold me-1"></i>Kampus MIN 2 Jepara (Akreditasi A)</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="gallery-mini-card">
                <img src="{{ asset('images/galeri-omi.webp') }}" alt="Prestasi OMI MIN 2 Jepara">
                <div class="gallery-mini-caption"><i class="bi bi-trophy-fill text-gold me-1"></i>Prestasi Olimpiade Madrasah Indonesia</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="gallery-mini-card">
                <img src="{{ asset('images/galeri-pramuka.webp') }}" alt="Pesta Siaga Pramuka MIN 2 Jepara">
                <div class="gallery-mini-caption"><i class="bi bi-stars text-gold me-1"></i>Juara 1 Pesta Siaga Pramuka</div>
            </div>
        </div>
    </div>

    {{-- Riwayat Pengerjaan & Progress Ketuntasan --}}
    @if($myAttempts->isNotEmpty())
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-mindura me-2"></i>Riwayat Pengerjaan Saya</h5>
            @if($completedAttempts->count() > 0)
                <span class="badge badge-soft-success rounded-pill px-3 py-2">
                    <i class="bi bi-trophy-fill me-1"></i> {{ $passedCount }} dari {{ $completedAttempts->count() }} Ujian Tuntas
                </span>
            @endif
        </div>
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Ujian</th>
                            <th>Mapel</th>
                            <th class="text-center">Status</th>
                            <th style="width: 170px;">Nilai</th>
                            <th>Tanggal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($myAttempts as $att)
                            <tr>
                                <td class="fw-semibold text-dark">{{ $att->exam->title ?? '-' }}</td>
                                <td><span class="badge badge-soft-teal">{{ $att->exam->subject->name ?? '-' }}</span></td>
                                <td class="text-center">
                                    @if($att->isInProgress())
                                        <span class="badge rounded-pill badge-soft-warning px-3">Sedang Dikerjakan</span>
                                    @else
                                        <span class="badge rounded-pill {{ $att->is_passed ? 'badge-soft-success' : 'badge-soft-danger' }} px-3">
                                            {{ $att->is_passed ? 'Tuntas' : 'Belum Tuntas' }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if(!$att->isInProgress() && $att->exam->show_result)
                                        @php $scorePct = min(100, max(0, (float) $att->final_score)); @endphp
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold {{ $att->is_passed ? 'text-success' : 'text-danger' }}" style="min-width: 38px;">
                                                {{ number_format($att->final_score, 1) }}
                                            </span>
                                            <div class="progress flex-grow-1" style="height: 7px; border-radius: 99px;">
                                                <div class="progress-bar {{ $att->is_passed ? 'bg-success' : 'bg-danger' }}" style="width: {{ $scorePct }}%;"></div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ optional($att->finished_at ?? $att->started_at)->format('d/m/Y H:i') }}</td>
                                <td class="text-end">
                                    @if($att->isInProgress())
                                        <a href="{{ route('student.exams.take', $att) }}" class="btn btn-sm btn-warning fw-semibold">Lanjutkan</a>
                                    @else
                                        <a href="{{ route('student.exams.result', $att) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Live Clock & Dynamic Time-of-Day Greeting
    const clockEl = document.getElementById('liveClock');
    const greetEl = document.getElementById('dynamicGreeting');

    function updateClock() {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const ss = String(now.getSeconds()).padStart(2, '0');
        if (clockEl) clockEl.textContent = `${hh}:${mm}:${ss} WIB`;

        const h = now.getHours();
        let greet = "Assalamu'alaikum";
        if (h >= 4 && h < 11) greet = "Selamat Pagi";
        else if (h >= 11 && h < 15) greet = "Selamat Siang";
        else if (h >= 15 && h < 18) greet = "Selamat Sore";
        else greet = "Selamat Malam";
        if (greetEl) greetEl.textContent = greet;
    }
    updateClock();
    setInterval(updateClock, 1000);

    // 2. Smooth Count-Up Animation for Stats
    document.querySelectorAll('.count-up').forEach(el => {
        const target = parseFloat(el.dataset.target || '0');
        const decimal = parseInt(el.dataset.decimal || '0', 10);
        const duration = 600;
        const start = performance.now();

        function step(now) {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            const value = target * eased;
            el.textContent = decimal > 0 ? value.toFixed(decimal) : Math.round(value);
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    });

    // 3. Live Countdown Timers (Ongoing & Upcoming Exams)
    const timers = Array.from(document.querySelectorAll('.countdown-timer')).map(el => ({
        el,
        sec: parseInt(el.dataset.seconds || '0', 10),
        reload: el.dataset.reload === '1'
    }));

    function formatTimer(s) {
        const h = String(Math.floor(s / 3600)).padStart(2, '0');
        const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
        const sc = String(s % 60).padStart(2, '0');
        return `${h}:${m}:${sc}`;
    }

    if (timers.length > 0) {
        function tickTimers() {
            timers.forEach(t => {
                if (t.sec <= 0) {
                    t.el.textContent = '00:00:00';
                    if (t.reload) window.location.reload();
                    return;
                }
                t.el.textContent = formatTimer(t.sec);
                t.sec--;
            });
        }
        tickTimers();
        setInterval(tickTimers, 1000);
    }

    // 4. Instant Filter (Status + Subject + Search) without Reload
    let selectedStatus = 'all';
    let selectedSubject = 'all';
    const cards = Array.from(document.querySelectorAll('.exam-card-col'));
    const searchInput = document.getElementById('examSearchInput');
    const emptyState = document.getElementById('emptyFilterState');

    function applyFilters() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach(card => {
            const matchStatus = selectedStatus === 'all' || card.dataset.state === selectedStatus;
            const matchSubject = selectedSubject === 'all' || card.dataset.subject === selectedSubject;
            const matchSearch = keyword === '' || card.dataset.search.includes(keyword);
            const show = matchStatus && matchSubject && matchSearch;
            card.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        if (emptyState && cards.length > 0) {
            emptyState.classList.toggle('d-none', visibleCount > 0);
        }
    }

    document.querySelectorAll('#statusFilterGroup .filter-pill').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#statusFilterGroup .filter-pill').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            selectedStatus = this.dataset.status;
            applyFilters();
        });
    });

    document.querySelectorAll('.subject-pill').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.subject-pill').forEach(b => {
                b.classList.remove('btn-mindura');
                b.classList.add('btn-light', 'border');
            });
            this.classList.remove('btn-light', 'border');
            this.classList.add('btn-mindura');
            selectedSubject = this.dataset.subject;
            applyFilters();
        });
    });

    searchInput?.addEventListener('input', applyFilters);

    document.getElementById('resetFilterBtn')?.addEventListener('click', function () {
        selectedStatus = 'all';
        selectedSubject = 'all';
        if (searchInput) searchInput.value = '';
        document.querySelector('#statusFilterGroup .filter-pill[data-status="all"]')?.click();
        document.querySelector('.subject-pill[data-subject="all"]')?.click();
    });
});
</script>
@endpush
