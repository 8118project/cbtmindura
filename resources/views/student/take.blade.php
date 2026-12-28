<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mengerjakan: {{ $exam->title }} — MINDURA CBT</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-official.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/mindura.css') }}" rel="stylesheet">
</head>
<body class="cbt-font-md" id="cbtBody">
    {{-- Distraction-Free Sticky Top Exam Bar --}}
    <header class="bg-white border-bottom shadow-sm sticky-top" style="z-index: 1025;">
        <div class="container py-2">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('images/logo-website.jpg') }}" alt="Logo MIN 2 Jepara" class="rounded-3 border d-none d-sm-block" style="width: 38px; height: 38px; object-fit: contain;">
                    <div>
                        <div class="fw-bold text-dark lh-sm">{{ $exam->title }}</div>
                        <div class="small text-muted d-flex align-items-center gap-2 flex-wrap">
                            <span><i class="bi bi-person-fill text-mindura"></i> {{ auth()->user()->name }}</span>
                            <span class="d-none d-md-inline">&bull; {{ $exam->subject->name }}</span>
                            <span>&bull;</span>
                            <span id="saveStatus" class="text-success fw-semibold"><i class="bi bi-cloud-check-fill me-1"></i>Siap</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    {{-- Font Size Comfort Controls --}}
                    <div class="btn-group btn-group-sm d-none d-md-inline-flex" role="group" title="Atur ukuran huruf soal">
                        <button type="button" class="btn btn-light border font-btn" data-size="sm">A-</button>
                        <button type="button" class="btn btn-mindura font-btn" data-size="md">A</button>
                        <button type="button" class="btn btn-light border font-btn" data-size="lg">A+</button>
                    </div>

                    {{-- Subtle Sound Effect Toggle --}}
                    <button type="button" id="soundToggleBtn" class="btn btn-sm btn-light border d-none d-md-inline-flex align-items-center" title="Efek suara klik halus (ON/OFF)">
                        <i class="bi bi-volume-up-fill text-mindura"></i>
                    </button>

                    {{-- Fullscreen Focus Toggle --}}
                    <button type="button" id="fullscreenBtn" class="btn btn-sm btn-light border d-none d-md-inline-flex align-items-center" title="Mode Layar Penuh">
                        <i class="bi bi-arrows-fullscreen"></i>
                    </button>

                    {{-- Dynamic Color Countdown Timer --}}
                    <div id="timerBox" class="px-3 py-1 rounded-3 border text-center cbt-timer-box timer-safe">
                        <div style="font-size: 0.62rem;" class="text-uppercase fw-bold lh-1 opacity-75">Sisa Waktu</div>
                        <div id="cbtTimer" class="cbt-timer lh-sm">--:--:--</div>
                    </div>

                    <button type="button" class="btn btn-gold btn-sm px-3 py-2 fw-bold" data-bs-toggle="modal" data-bs-target="#submitModal" id="openSubmitModalBtn">
                        <i class="bi bi-send-check-fill me-1"></i> Selesai
                    </button>
                </div>
            </div>

            {{-- Live Progress Bar --}}
            <div class="d-flex align-items-center gap-2 mt-2">
                <div class="progress flex-grow-1" style="height: 7px; border-radius: 99px; background: #e6efe9;">
                    <div id="examProgressBar" class="progress-bar bg-mindura" style="width: 0%; transition: width 0.3s ease;"></div>
                </div>
                <span id="progressText" class="small fw-bold text-mindura text-nowrap" style="font-size: 0.76rem;">0 / {{ count($items) }} terjawab</span>
            </div>
        </div>
    </header>

    {{-- Milestone Motivation Toast --}}
    <div id="milestoneToast" class="cbt-milestone-toast"></div>

    <main class="container py-3 py-md-4 cbt-room-wrap" id="cbtSwipeArea">
        <div class="row g-3 g-lg-4">
            {{-- Area Soal Utama --}}
            <div class="col-lg-8">
                @foreach($items as $index => $item)
                    @php
                        $q = $item['question'];
                        $isPgk = $q->isPgk();
                        $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                    @endphp
                    <div class="card border-0 shadow-sm question-pane cbt-question-stage {{ $index === 0 ? '' : 'd-none' }}"
                         data-index="{{ $index }}"
                         data-number="{{ $item['number'] }}"
                         data-question-id="{{ $q->id }}"
                         data-type="{{ $q->type }}">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3 px-4">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-mindura rounded-pill px-3 py-2 fs-6">Soal {{ $item['number'] }}</span>
                                <span class="text-muted small">dari {{ count($items) }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge rounded-pill px-3 py-2 {{ $isPgk ? 'badge-soft-warning' : 'badge-soft-teal' }}">
                                    <i class="bi {{ $isPgk ? 'bi-ui-checks' : 'bi-ui-radios' }} me-1"></i>
                                    {{ $isPgk ? 'PG Kompleks (Pilih > 1)' : 'Pilihan Ganda (Pilih 1)' }}
                                </span>
                                @if($isPgk)
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-2 pgk-counter" style="font-size: 0.76rem;">
                                        {{ count($item['selected']) }} dipilih
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="card-body p-4">
                            @if($q->question_image)
                                <div class="mb-4 text-center">
                                    <img src="{{ asset('storage/'.$q->question_image) }}"
                                         alt="Gambar soal {{ $item['number'] }}"
                                         class="img-fluid rounded-4 border cbt-zoom-img"
                                         style="max-height: 300px;"
                                         title="Klik untuk memperbesar gambar">
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        <i class="bi bi-zoom-in me-1"></i>Klik gambar untuk memperbesar
                                    </div>
                                </div>
                            @endif

                            <div class="cbt-q-text mb-4 text-dark">
                                {!! nl2br(e($q->question_text)) !!}
                            </div>

                            <div class="options-list">
                                @foreach($item['options'] as $optIdx => $opt)
                                    @php $checked = in_array($opt->id, $item['selected'], true); @endphp
                                    <label class="cbt-option-card {{ $checked ? 'selected' : '' }}">
                                        <input type="{{ $isPgk ? 'checkbox' : 'radio' }}"
                                               name="q_{{ $q->id }}{{ $isPgk ? '[]' : '' }}"
                                               value="{{ $opt->id }}"
                                               class="answer-input"
                                               {{ $checked ? 'checked' : '' }}>
                                        <span class="cbt-letter-badge">{{ $letters[$optIdx] ?? ($optIdx + 1) }}</span>
                                        <div class="flex-grow-1">{{ $opt->option_text }}</div>
                                        <i class="bi bi-check-circle-fill cbt-option-check"></i>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="card-footer bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-secondary px-3 btn-prev" {{ $index === 0 ? 'disabled' : '' }}>
                                <i class="bi bi-arrow-left me-1"></i> Sebelumnya
                            </button>

                            <label class="btn btn-outline-warning text-dark fw-semibold mb-0 px-3">
                                <input type="checkbox" class="form-check-input me-1 doubtful-input" {{ $item['is_doubtful'] ? 'checked' : '' }}>
                                Ragu-ragu
                            </label>

                            @if($index < count($items) - 1)
                                <button type="button" class="btn btn-mindura px-4 btn-next">
                                    Berikutnya <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            @else
                                <button type="button" class="btn btn-gold px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#submitModal">
                                    <i class="bi bi-send-check-fill me-1"></i> Kumpulkan Jawaban
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="text-center text-muted small mt-3 d-none d-lg-block">
                    <i class="bi bi-keyboard me-1"></i> Tips: Gunakan tombol panah <strong>&larr;</strong> / <strong>&rarr;</strong> di keyboard untuk berpindah soal dengan cepat.
                </div>
            </div>

            {{-- Desktop Sticky Navigasi Nomor Soal --}}
            <div class="col-lg-4 d-none d-lg-block">
                <div class="card border-0 shadow-sm cbt-nav-sticky">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><i class="bi bi-grid-3x3-gap-fill text-mindura me-1"></i> Navigasi Soal</span>
                        <button type="button" class="btn btn-sm btn-light border py-0 px-2 small" id="filterUnansweredBtn" title="Sorot soal yang belum dijawab">
                            Belum Dijawab
                        </button>
                    </div>
                    <div class="card-body">
                        {{-- Live Mini Counters --}}
                        <div class="row g-2 text-center mb-3 small">
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: #e3f4ec;">
                                    <div class="fw-bold text-mindura fs-5 lh-1" id="cntAnswered">0</div>
                                    <div style="font-size: 0.7rem;" class="text-muted">Dijawab</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: #fef3c7;">
                                    <div class="fw-bold text-warning fs-5 lh-1" id="cntDoubtful">0</div>
                                    <div style="font-size: 0.7rem;" class="text-muted">Ragu</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3 bg-light border">
                                    <div class="fw-bold text-secondary fs-5 lh-1" id="cntUnanswered">{{ count($items) }}</div>
                                    <div style="font-size: 0.7rem;" class="text-muted">Belum</div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-3 nav-grid-sync">
                            @foreach($items as $index => $item)
                                @php
                                    $hasAns = count($item['selected']) > 0;
                                    $cls = $item['is_doubtful'] ? 'doubtful' : ($hasAns ? 'answered' : '');
                                @endphp
                                <button type="button"
                                        class="cbt-nav-btn {{ $cls }} {{ $index === 0 ? 'current' : '' }}"
                                        data-nav-index="{{ $index }}">
                                    {{ $item['number'] }}
                                </button>
                            @endforeach
                        </div>

                        <div class="small text-muted border-top pt-2 d-flex flex-wrap gap-3" style="font-size: 0.76rem;">
                            <span><span class="badge bg-mindura">&nbsp;</span> Dijawab</span>
                            <span><span class="badge" style="background: #edb226;">&nbsp;</span> Ragu</span>
                            <span><span class="badge bg-light border text-dark">&nbsp;</span> Belum</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    {{-- Mobile Floating Bottom Bar --}}
    <div class="cbt-mobile-bar d-lg-none">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="mobPrevBtn">
                <i class="bi bi-arrow-left"></i>
            </button>
            <button type="button" class="btn btn-light border btn-sm flex-grow-1 fw-bold" data-bs-toggle="offcanvas" data-bs-target="#mobileNavDrawer">
                <i class="bi bi-grid-3x3-gap-fill text-mindura me-1"></i>
                Daftar Soal (<span id="mobCurrentLabel">1/{{ count($items) }}</span>)
            </button>
            <button type="button" class="btn btn-mindura btn-sm px-3" id="mobNextBtn">
                <i class="bi bi-arrow-right"></i>
            </button>
        </div>
    </div>

    {{-- Mobile Offcanvas Drawer for Number Grid + Font Size --}}
    <div class="offcanvas offcanvas-bottom rounded-top-4" tabindex="-1" id="mobileNavDrawer" style="height: 62vh;">
        <div class="offcanvas-header border-bottom">
            <h6 class="offcanvas-title fw-bold"><i class="bi bi-grid-3x3-gap-fill text-mindura me-1"></i> Pilih Nomor Soal</h6>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small fw-semibold text-muted">Ukuran Huruf:</span>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-light border font-btn" data-size="sm">A-</button>
                    <button type="button" class="btn btn-mindura font-btn" data-size="md">A</button>
                    <button type="button" class="btn btn-light border font-btn" data-size="lg">A+</button>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 nav-grid-sync">
                @foreach($items as $index => $item)
                    @php
                        $hasAns = count($item['selected']) > 0;
                        $cls = $item['is_doubtful'] ? 'doubtful' : ($hasAns ? 'answered' : '');
                    @endphp
                    <button type="button"
                            class="cbt-nav-btn {{ $cls }} {{ $index === 0 ? 'current' : '' }}"
                            data-nav-index="{{ $index }}"
                            data-bs-dismiss="offcanvas">
                        {{ $item['number'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Modal Zoom Gambar Soal --}}
    <div class="modal fade" id="imageZoomModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold small"><i class="bi bi-image text-mindura me-1"></i> Perbesar Gambar Soal</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-3">
                    <img id="zoomedImgEl" src="" alt="Gambar diperbesar" class="img-fluid rounded-3">
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Selesai Cerdas --}}
    <div class="modal fade" id="submitModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-check2-circle text-mindura me-1"></i> Kumpulkan Jawaban Ujian?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2 text-muted small">Pastikan semua soal sudah kamu periksa dengan teliti sebelum dikumpulkan.</p>
                    <div class="alert alert-light border small mb-2" id="submitSummary"></div>
                    <div id="submitJumpHints" class="small"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Periksa Lagi</button>
                    <form action="{{ route('student.exams.submit', $attempt) }}" method="POST" id="submitExamForm">
                        @csrf
                        <button type="submit" class="btn btn-gold fw-bold px-4">Ya, Kumpulkan Sekarang</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const panes = Array.from(document.querySelectorAll('.question-pane'));
        const allNavBtns = Array.from(document.querySelectorAll('.cbt-nav-btn'));
        const saveStatus = document.getElementById('saveStatus');
        const timerEl = document.getElementById('cbtTimer');
        const progressText = document.getElementById('progressText');
        const progressBar = document.getElementById('examProgressBar');
        const cntAnswered = document.getElementById('cntAnswered');
        const cntDoubtful = document.getElementById('cntDoubtful');
        const cntUnanswered = document.getElementById('cntUnanswered');
        const mobCurrentLabel = document.getElementById('mobCurrentLabel');
        const mobPrevBtn = document.getElementById('mobPrevBtn');
        const mobNextBtn = document.getElementById('mobNextBtn');
        const submitForm = document.getElementById('submitExamForm');
        const saveUrl = @json(route('student.exams.save', $attempt));
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let currentIndex = 0;
        let remainingSeconds = {{ (int) $remainingSeconds }};
        let isSubmitting = false;
        let filterUnansweredOnly = false;
        let soundEnabled = localStorage.getItem('mindura_cbt_sound') !== '0';
        let shownHalfToast = false;
        let shownFullToast = false;
        const timerBox = document.getElementById('timerBox');
        const milestoneToast = document.getElementById('milestoneToast');

        // Lightweight Web Audio API gentle click & chime (no audio files needed)
        function playTone(freq = 540, duration = 0.06) {
            if (!soundEnabled) return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(0.06, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + duration);
            } catch (e) {}
        }

        function showToast(msg) {
            if (!milestoneToast) return;
            milestoneToast.innerHTML = msg;
            milestoneToast.classList.add('show');
            setTimeout(() => milestoneToast.classList.remove('show'), 3200);
        }

        const soundBtn = document.getElementById('soundToggleBtn');
        function syncSoundUI() {
            if (!soundBtn) return;
            soundBtn.innerHTML = soundEnabled
                ? '<i class="bi bi-volume-up-fill text-mindura"></i>'
                : '<i class="bi bi-volume-mute-fill text-muted"></i>';
        }
        syncSoundUI();
        soundBtn?.addEventListener('click', function () {
            soundEnabled = !soundEnabled;
            localStorage.setItem('mindura_cbt_sound', soundEnabled ? '1' : '0');
            syncSoundUI();
            if (soundEnabled) playTone(620, 0.07);
        });

        function getNavButtonsFor(index) {
            return allNavBtns.filter(b => parseInt(b.dataset.navIndex, 10) === index);
        }

        function updateProgress(triggerMilestones = false) {
            let answered = 0, doubtful = 0;
            panes.forEach(pane => {
                if (pane.querySelectorAll('.answer-input:checked').length > 0) answered++;
                if (pane.querySelector('.doubtful-input').checked) doubtful++;
            });
            const unanswered = panes.length - answered;
            const pct = panes.length > 0 ? Math.round((answered / panes.length) * 100) : 0;

            progressText.textContent = `${answered} / ${panes.length} terjawab (${pct}%)`;
            progressBar.style.width = `${pct}%`;
            if (cntAnswered) cntAnswered.textContent = answered;
            if (cntDoubtful) cntDoubtful.textContent = doubtful;
            if (cntUnanswered) cntUnanswered.textContent = unanswered;

            if (triggerMilestones && panes.length >= 2) {
                if (answered === panes.length && !shownFullToast) {
                    shownFullToast = true;
                    playTone(780, 0.14);
                    showToast('<i class="bi bi-trophy-fill text-gold me-1"></i> Hebat! Semua soal sudah terjawab. Periksa kembali lalu klik Selesai!');
                } else if (pct >= 50 && answered < panes.length && !shownHalfToast) {
                    shownHalfToast = true;
                    showToast('<i class="bi bi-stars text-gold me-1"></i> Keren! Sudah setengah jalan, tetap semangat ya!');
                }
            }
        }

        function showQuestion(index) {
            if (index < 0 || index >= panes.length || index === currentIndex) return;
            const goingBack = index < currentIndex;
            panes[currentIndex].classList.add('d-none');
            getNavButtonsFor(currentIndex).forEach(b => b.classList.remove('current'));

            currentIndex = index;
            const nextPane = panes[currentIndex];
            nextPane.classList.toggle('slide-left', goingBack);
            nextPane.classList.remove('d-none');
            getNavButtonsFor(currentIndex).forEach(b => b.classList.add('current'));

            if (mobCurrentLabel) mobCurrentLabel.textContent = `${currentIndex + 1}/${panes.length}`;
            if (mobPrevBtn) mobPrevBtn.disabled = currentIndex === 0;
            if (mobNextBtn) mobNextBtn.disabled = currentIndex === panes.length - 1;

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function updateNavState(index, triggerPop = false) {
            const pane = panes[index];
            const checkedCount = pane.querySelectorAll('.answer-input:checked').length;
            const isDoubtful = pane.querySelector('.doubtful-input').checked;

            getNavButtonsFor(index).forEach(btn => {
                btn.classList.remove('answered', 'doubtful');
                if (isDoubtful) btn.classList.add('doubtful');
                else if (checkedCount > 0) btn.classList.add('answered');
            });

            pane.querySelectorAll('.cbt-option-card').forEach(card => {
                const input = card.querySelector('.answer-input');
                const wasSelected = card.classList.contains('selected');
                card.classList.toggle('selected', input.checked);
                if (triggerPop && input.checked && !wasSelected) {
                    card.classList.remove('just-picked');
                    void card.offsetWidth;
                    card.classList.add('just-picked');
                }
            });

            const pgkCounter = pane.querySelector('.pgk-counter');
            if (pgkCounter) {
                pgkCounter.textContent = `${checkedCount} dipilih`;
            }

            applyUnansweredFilter();
            updateProgress(triggerPop);
        }

        function applyUnansweredFilter() {
            allNavBtns.forEach(btn => {
                const idx = parseInt(btn.dataset.navIndex, 10);
                const hasAns = panes[idx].querySelectorAll('.answer-input:checked').length > 0;
                btn.classList.toggle('opacity-25', filterUnansweredOnly && hasAns);
            });
        }

        document.getElementById('filterUnansweredBtn')?.addEventListener('click', function () {
            filterUnansweredOnly = !filterUnansweredOnly;
            this.classList.toggle('btn-mindura', filterUnansweredOnly);
            this.classList.toggle('btn-light', !filterUnansweredOnly);
            applyUnansweredFilter();
        });

        async function savePane(index) {
            const pane = panes[index];
            const questionId = parseInt(pane.dataset.questionId, 10);
            const selectedIds = Array.from(pane.querySelectorAll('.answer-input:checked')).map(el => parseInt(el.value, 10));
            const isDoubtful = pane.querySelector('.doubtful-input').checked;

            updateNavState(index, true);
            playTone(540, 0.05);
            saveStatus.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Menyimpan...';
            saveStatus.className = 'text-warning fw-semibold';

            try {
                const res = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        question_id: questionId,
                        selected_option_ids: selectedIds,
                        is_doubtful: isDoubtful
                    })
                });

                const json = await res.json();
                if (json.expired) {
                    autoSubmit();
                    return;
                }
                if (json.ok) {
                    saveStatus.innerHTML = '<i class="bi bi-cloud-check-fill me-1"></i>Tersimpan otomatis';
                    saveStatus.className = 'text-success fw-semibold';
                    if (typeof json.remaining_seconds === 'number') {
                        remainingSeconds = json.remaining_seconds;
                    }
                } else {
                    saveStatus.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i>Gagal menyimpan';
                    saveStatus.className = 'text-danger fw-semibold';
                }
            } catch (e) {
                saveStatus.innerHTML = '<i class="bi bi-wifi-off me-1"></i>Koneksi terganggu';
                saveStatus.className = 'text-danger fw-semibold';
            }
        }

        panes.forEach((pane, idx) => {
            pane.querySelectorAll('.answer-input').forEach(input => {
                input.addEventListener('change', () => savePane(idx));
            });
            pane.querySelector('.doubtful-input').addEventListener('change', () => savePane(idx));
            pane.querySelector('.btn-prev')?.addEventListener('click', () => showQuestion(idx - 1));
            pane.querySelector('.btn-next')?.addEventListener('click', () => showQuestion(idx + 1));
        });

        allNavBtns.forEach(btn => {
            btn.addEventListener('click', () => showQuestion(parseInt(btn.dataset.navIndex, 10)));
        });

        mobPrevBtn?.addEventListener('click', () => showQuestion(currentIndex - 1));
        mobNextBtn?.addEventListener('click', () => showQuestion(currentIndex + 1));

        // Keyboard navigation (Left/Right arrows)
        document.addEventListener('keydown', function (e) {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            if (e.key === 'ArrowRight') showQuestion(currentIndex + 1);
            if (e.key === 'ArrowLeft') showQuestion(currentIndex - 1);
        });

        // Font Size Switcher (persisted in localStorage)
        const cbtBody = document.getElementById('cbtBody');
        function setFontSize(size) {
            cbtBody.classList.remove('cbt-font-sm', 'cbt-font-md', 'cbt-font-lg');
            cbtBody.classList.add('cbt-font-' + size);
            localStorage.setItem('mindura_cbt_font', size);
            document.querySelectorAll('.font-btn').forEach(b => {
                const active = b.dataset.size === size;
                b.classList.toggle('btn-mindura', active);
                b.classList.toggle('btn-light', !active);
                b.classList.toggle('border', !active);
            });
        }
        setFontSize(localStorage.getItem('mindura_cbt_font') || 'md');
        document.querySelectorAll('.font-btn').forEach(b => {
            b.addEventListener('click', () => setFontSize(b.dataset.size));
        });

        // Fullscreen toggle
        document.getElementById('fullscreenBtn')?.addEventListener('click', function () {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        });

        // Clickable Image Zoom Lightbox
        const zoomModal = new bootstrap.Modal(document.getElementById('imageZoomModal'));
        const zoomedImgEl = document.getElementById('zoomedImgEl');
        document.querySelectorAll('.cbt-zoom-img').forEach(img => {
            img.addEventListener('click', function () {
                zoomedImgEl.src = this.src;
                zoomModal.show();
            });
        });

        // Smart Submit Confirmation Modal with clickable jump-to-unanswered badges
        const submitModalEl = document.getElementById('submitModal');
        submitModalEl.addEventListener('show.bs.modal', function () {
            let answered = 0;
            const unansweredNums = [];
            const doubtfulNums = [];

            panes.forEach((pane, idx) => {
                const num = pane.dataset.number;
                if (pane.querySelectorAll('.answer-input:checked').length > 0) answered++;
                else unansweredNums.push({ idx, num });
                if (pane.querySelector('.doubtful-input').checked) doubtfulNums.push({ idx, num });
            });

            document.getElementById('submitSummary').innerHTML =
                `Total Soal: <strong>${panes.length}</strong> &bull; ` +
                `Dijawab: <strong class="text-success">${answered}</strong> &bull; ` +
                `Belum Dijawab: <strong class="text-danger">${unansweredNums.length}</strong> &bull; ` +
                `Ragu-ragu: <strong class="text-warning">${doubtfulNums.length}</strong>`;

            let hintsHtml = '';
            if (unansweredNums.length > 0) {
                hintsHtml += '<div class="mb-2"><div class="text-danger fw-semibold mb-1">Klik nomor untuk mengisi soal yang belum dijawab:</div><div class="d-flex flex-wrap gap-1">';
                unansweredNums.forEach(item => {
                    hintsHtml += `<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 jump-from-modal" data-idx="${item.idx}">No. ${item.num}</button>`;
                });
                hintsHtml += '</div></div>';
            }
            if (doubtfulNums.length > 0) {
                hintsHtml += '<div><div class="text-warning fw-semibold mb-1">Soal ditandai Ragu-ragu:</div><div class="d-flex flex-wrap gap-1">';
                doubtfulNums.forEach(item => {
                    hintsHtml += `<button type="button" class="btn btn-sm btn-outline-warning text-dark py-0 px-2 jump-from-modal" data-idx="${item.idx}">No. ${item.num}</button>`;
                });
                hintsHtml += '</div></div>';
            }
            const hintsBox = document.getElementById('submitJumpHints');
            hintsBox.innerHTML = hintsHtml;
            hintsBox.querySelectorAll('.jump-from-modal').forEach(btn => {
                btn.addEventListener('click', function () {
                    bootstrap.Modal.getInstance(submitModalEl)?.hide();
                    showQuestion(parseInt(this.dataset.idx, 10));
                });
            });
        });

        function autoSubmit() {
            if (isSubmitting) return;
            isSubmitting = true;
            submitForm.submit();
        }

        function formatTime(sec) {
            const h = String(Math.floor(sec / 3600)).padStart(2, '0');
            const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
            const s = String(sec % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        }

        // Touch Swipe Support for Mobile/Tablet
        let touchStartX = 0;
        const swipeArea = document.getElementById('cbtSwipeArea');
        swipeArea?.addEventListener('touchstart', e => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });
        swipeArea?.addEventListener('touchend', e => {
            const diff = e.changedTouches[0].screenX - touchStartX;
            if (Math.abs(diff) > 65) {
                if (diff < 0) showQuestion(currentIndex + 1);
                else showQuestion(currentIndex - 1);
            }
        }, { passive: true });

        function tick() {
            timerEl.textContent = formatTime(Math.max(0, remainingSeconds));
            timerEl.classList.toggle('urgent', remainingSeconds <= 300);
            if (timerBox) {
                timerBox.classList.remove('timer-safe', 'timer-warn', 'timer-danger');
                if (remainingSeconds <= 300) timerBox.classList.add('timer-danger');
                else if (remainingSeconds <= 600) timerBox.classList.add('timer-warn');
                else timerBox.classList.add('timer-safe');
            }
            if (remainingSeconds <= 0) {
                autoSubmit();
                return;
            }
            remainingSeconds--;
        }

        updateProgress();
        if (mobPrevBtn) mobPrevBtn.disabled = true;
        if (mobNextBtn) mobNextBtn.disabled = panes.length <= 1;
        tick();
        setInterval(tick, 1000);
    });
    </script>
</body>
</html>
