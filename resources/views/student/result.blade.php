@extends('layouts.app')

@section('title', 'Hasil Ujian')

@php
    $scoreVal = min(100, max(0, (float) $attempt->final_score));
    $circumference = 2 * pi() * 72; // r = 72
    $strokeColor = $attempt->is_passed ? '#135335' : '#dc2626';
@endphp

@section('content')
@if($attempt->exam->show_result && $attempt->is_passed)
    <canvas id="confettiCanvas" style="position: fixed; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 1080;"></canvas>
@endif

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4 overflow-hidden">
                <div class="hero-banner p-4 text-center" style="border-radius: 0;">
                    <span class="badge rounded-pill px-3 py-2 mb-2" style="background: rgba(255,255,255,0.18);">
                        <i class="bi bi-book me-1 text-gold"></i> {{ $attempt->exam->subject->name }}
                    </span>
                    <h4 class="fw-bold mb-1">{{ $attempt->exam->title }}</h4>
                    <div class="small opacity-90">
                        {{ $attempt->user->name }} ({{ $attempt->user->classroom->name ?? '-' }}) &bull;
                        Selesai: {{ optional($attempt->finished_at)->format('d/m/Y H:i') }} WIB
                    </div>
                </div>

                <div class="card-body p-4 text-center">
                    @if($attempt->exam->show_result)
                        {{-- Animated Circular SVG Score Gauge --}}
                        <div class="score-ring-wrap my-2">
                            <svg class="score-ring-svg" viewBox="0 0 170 170">
                                <circle class="score-ring-bg" cx="85" cy="85" r="72"></circle>
                                <circle id="scoreRingCircle"
                                        class="score-ring-progress"
                                        cx="85"
                                        cy="85"
                                        r="72"
                                        stroke="{{ $strokeColor }}"
                                        stroke-dasharray="{{ $circumference }}"
                                        stroke-dashoffset="{{ $circumference }}"></circle>
                            </svg>
                            <div class="score-ring-center">
                                <div class="text-muted small fw-semibold">NILAI AKHIR</div>
                                <div id="animatedScoreText" class="display-5 fw-bold lh-1 {{ $attempt->is_passed ? 'text-mindura' : 'text-danger' }}">
                                    {{ number_format($attempt->final_score, 1) }}
                                </div>
                            </div>
                        </div>

                        <div class="my-3">
                            <span class="badge rounded-pill fs-6 px-4 py-2 {{ $attempt->is_passed ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                <i class="bi {{ $attempt->is_passed ? 'bi-trophy-fill me-1' : 'bi-exclamation-circle-fill me-1' }}"></i>
                                {{ $attempt->is_passed ? 'ALHAMDULILLAH, TUNTAS!' : 'BELUM TUNTAS (KKM: '.(float) $attempt->exam->passing_score.')' }}
                            </span>
                        </div>

                        <div class="row g-2 justify-content-center small mb-4">
                            <div class="col-4 col-md-3">
                                <div class="p-3 rounded-4 bg-light border">
                                    <div class="text-muted">Total Soal</div>
                                    <div class="fw-bold fs-4 text-dark">{{ $attempt->total_questions }}</div>
                                </div>
                            </div>
                            <div class="col-4 col-md-3">
                                <div class="p-3 rounded-4" style="background: #eaf5ef; border: 1px solid #cce6d7;">
                                    <div class="text-muted">Benar Penuh</div>
                                    <div class="fw-bold fs-4 text-mindura">{{ $attempt->total_correct }}</div>
                                </div>
                            </div>
                            <div class="col-4 col-md-3">
                                <div class="p-3 rounded-4" style="background: #fef3c7; border: 1px solid #fde68a;">
                                    <div class="text-muted">Poin</div>
                                    <div class="fw-bold fs-4 text-dark">{{ (float) $attempt->raw_score }}/{{ (float) $attempt->max_score }}</div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-success my-4 border-0">
                            <i class="bi bi-check-circle-fill fs-3 d-block mb-2"></i>
                            <strong>Terima kasih!</strong> Jawaban ujian kamu telah berhasil disimpan. Nilai akan diumumkan oleh Bapak/Ibu Guru.
                        </div>
                    @endif

                    <a href="{{ route('student.dashboard') }}" class="btn btn-gold px-4 py-2">
                        <i class="bi bi-house-door-fill me-1"></i> Kembali ke Beranda Siswa
                    </a>
                </div>
            </div>

            @if($attempt->exam->show_result)
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-journal-check text-mindura me-1"></i> Ringkasan Jawaban &amp; Pembahasan</h6>
                    <div class="d-flex gap-1" id="reviewFilterGroup">
                        <button type="button" class="filter-pill active py-1 px-3" data-rf="all">Semua</button>
                        <button type="button" class="filter-pill py-1 px-3" data-rf="correct">Benar</button>
                        <button type="button" class="filter-pill py-1 px-3" data-rf="wrong">Salah</button>
                    </div>
                </div>

                @foreach($attempt->answers as $idx => $ans)
                    @php
                        $q = $ans->question;
                    @endphp
                    <div class="card border-0 shadow-sm mb-2 review-card" data-state="{{ $ans->is_correct ? 'correct' : 'wrong' }}">
                        <div class="card-body small">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-dark">
                                    <span class="badge bg-light text-dark border me-1">No. {{ $idx + 1 }}</span>
                                    {{ $q->isPgk() ? 'PG Kompleks' : 'Pilihan Ganda' }}
                                </span>
                                <span class="badge rounded-pill px-3 py-1 {{ $ans->is_correct ? 'badge-soft-success' : ($ans->score_earned > 0 ? 'badge-soft-warning' : 'badge-soft-danger') }}">
                                    Poin: {{ (float) $ans->score_earned }} / {{ (float) $q->score_weight }}
                                </span>
                            </div>
                            <div class="mb-2">{!! nl2br(e($q->question_text)) !!}</div>
                            @if($q->explanation)
                                <div class="p-2 rounded-3 bg-light border text-muted">
                                    <i class="bi bi-lightbulb-fill text-warning me-1"></i><strong>Pembahasan:</strong> {{ $q->explanation }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Animate SVG Score Ring & Score Counter
    const targetScore = {{ $scoreVal }};
    const circumference = {{ $circumference }};
    const ring = document.getElementById('scoreRingCircle');
    const scoreText = document.getElementById('animatedScoreText');

    if (ring && scoreText) {
        requestAnimationFrame(() => {
            const offset = circumference * (1 - (targetScore / 100));
            ring.style.strokeDashoffset = offset;
        });

        const start = performance.now();
        const duration = 950;
        function step(now) {
            const p = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            scoreText.textContent = (targetScore * eased).toFixed(1);
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    // 2. Interactive Filter on Review Cards
    document.querySelectorAll('#reviewFilterGroup .filter-pill').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#reviewFilterGroup .filter-pill').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const rf = this.dataset.rf;
            document.querySelectorAll('.review-card').forEach(card => {
                card.classList.toggle('d-none', rf !== 'all' && card.dataset.state !== rf);
            });
        });
    });

    // 3. Lightweight Celebratory Confetti for Passed Students
    const canvas = document.getElementById('confettiCanvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        const colors = ['#135335', '#288a59', '#edb226', '#f4ba34', '#4ade80'];
        const pieces = Array.from({ length: 85 }, () => ({
            x: Math.random() * canvas.width,
            y: -20 - Math.random() * 240,
            w: 7 + Math.random() * 6,
            h: 5 + Math.random() * 5,
            c: colors[Math.floor(Math.random() * colors.length)],
            vy: 2.2 + Math.random() * 3.2,
            vx: (Math.random() - 0.5) * 2.2,
            rot: Math.random() * 360,
            vr: (Math.random() - 0.5) * 8
        }));

        let frames = 0;
        function drawConfetti() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            pieces.forEach(p => {
                p.x += p.vx;
                p.y += p.vy;
                p.rot += p.vr;
                ctx.save();
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rot * Math.PI / 180);
                ctx.fillStyle = p.c;
                ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                ctx.restore();
            });
            frames++;
            if (frames < 190) requestAnimationFrame(drawConfetti);
            else canvas.remove();
        }
        requestAnimationFrame(drawConfetti);
    }
});
</script>
@endpush
