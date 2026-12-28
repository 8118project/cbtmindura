@extends('layouts.admin')

@section('title', 'Bank Soal')

@section('content')
@if(! $isListMode)
    {{-- MODE GRID: Pilih Mata Pelajaran dulu --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0">Bank Soal (PG &amp; PGK)</h4>
            <div class="text-muted small">
                Pilih folder mata pelajaran untuk membuka daftar soal &bull; Total: <strong>{{ number_format($totalAllQuestions) }} soal</strong>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#smartImportModal">
                <i class="bi bi-stars me-1"></i> Import Soal Cerdas
            </button>
            <a href="{{ route('admin.questions.index', ['show' => 'all']) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list-ul me-1"></i> Lihat Semua
            </a>
            <a href="{{ route('admin.questions.create') }}" class="btn btn-gold btn-sm">
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Soal Baru
            </a>
        </div>
    </div>

    {{-- Pencarian Cepat Mapel atau Langsung Cari Teks Soal --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-funnel"></i></span>
                        <input type="text" id="filterSubjectGrid" class="form-control border-start-0 ps-0" placeholder="Filter kartu mata pelajaran...">
                    </div>
                </div>
                <div class="col-md-6">
                    <form method="GET" action="{{ route('admin.questions.index') }}" class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Cari kata kunci di seluruh bank soal...">
                        <button type="submit" class="btn btn-mindura px-3">Cari Soal</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Grid Kartu Mata Pelajaran Berwarna & Dinamis --}}
    @php
        $palette = [
            'TMK'    => ['grad' => 'linear-gradient(135deg, #0b3d25 0%, #135335 50%, #288a59 100%)', 'accent' => '#135335', 'icon' => 'bi-layers-fill'],
            'BIND'   => ['grad' => 'linear-gradient(135deg, #9f1239 0%, #e11d48 100%)', 'accent' => '#e11d48', 'icon' => 'bi-chat-quote-fill'],
            'PPKN'   => ['grad' => 'linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%)', 'accent' => '#2563eb', 'icon' => 'bi-shield-shaded'],
            'SBDP'   => ['grad' => 'linear-gradient(135deg, #6b21a8 0%, #9333ea 100%)', 'accent' => '#9333ea', 'icon' => 'bi-palette-fill'],
            'IPS'    => ['grad' => 'linear-gradient(135deg, #b45309 0%, #f59e0b 100%)', 'accent' => '#d97706', 'icon' => 'bi-globe-asia-australia'],
            'IPA'    => ['grad' => 'linear-gradient(135deg, #0e7490 0%, #06b6d4 100%)', 'accent' => '#0891b2', 'icon' => 'bi-lightbulb-fill'],
            'MTK'    => ['grad' => 'linear-gradient(135deg, #3730a3 0%, #4f46e5 100%)', 'accent' => '#4f46e5', 'icon' => 'bi-calculator-fill'],
            'PJOK'   => ['grad' => 'linear-gradient(135deg, #c2410c 0%, #f97316 100%)', 'accent' => '#ea580c', 'icon' => 'bi-trophy-fill'],
            'PAI-FQ' => ['grad' => 'linear-gradient(135deg, #065f46 0%, #10b981 100%)', 'accent' => '#059669', 'icon' => 'bi-moon-stars-fill'],
            'IPAS'   => ['grad' => 'linear-gradient(135deg, #0369a1 0%, #0ea5e9 100%)', 'accent' => '#0284c7', 'icon' => 'bi-compass-fill'],
        ];
        $fallbackList = array_values($palette);
        $maxQ = max(1, (int) $subjects->max('questions_count'));
    @endphp

    <div class="row g-3" id="subjectGrid">
        @forelse($subjects as $idx => $sub)
            @php
                $theme = $palette[$sub->code] ?? $fallbackList[$idx % count($fallbackList)];
                $barPct = $sub->questions_count > 0 ? max(8, round(($sub->questions_count / $maxQ) * 100)) : 0;
            @endphp
            <div class="col-sm-6 col-lg-4 col-xl-3 subject-grid-col" data-name="{{ strtolower($sub->name.' '.$sub->code) }}">
                <div class="subject-grid-card h-100 d-flex flex-column"
                     style="--card-gradient: {{ $theme['grad'] }}; --card-accent: {{ $theme['accent'] }}; animation-delay: {{ $idx * 0.04 }}s;">
                    {{-- Colored Gradient Header --}}
                    <a href="{{ route('admin.questions.index', ['subject_id' => $sub->id]) }}" class="subject-card-banner text-decoration-none d-block">
                        <div class="d-flex justify-content-between align-items-start mb-2 position-relative" style="z-index: 1;">
                            <div class="subject-card-icon">
                                <i class="bi {{ $theme['icon'] }}"></i>
                            </div>
                            <span class="badge rounded-pill px-2 py-1" style="background: rgba(255,255,255,0.22); color: #fff; font-weight: 700;">
                                {{ $sub->code }}
                            </span>
                        </div>
                        <h5 class="fw-bold mb-0 text-white position-relative" style="z-index: 1;">{{ $sub->name }}</h5>
                    </a>

                    {{-- Card Body --}}
                    <div class="p-3 flex-grow-1 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-baseline mb-2">
                            <div>
                                <span class="fs-3 fw-bold" style="color: {{ $theme['accent'] }};">{{ number_format($sub->questions_count) }}</span>
                                <span class="text-muted small ms-1">butir soal</span>
                            </div>
                            <div class="d-flex gap-1">
                                <span class="badge badge-soft-info rounded-pill">PG: {{ $sub->pg_count }}</span>
                                <span class="badge badge-soft-warning rounded-pill">PGK: {{ $sub->pgk_count }}</span>
                            </div>
                        </div>

                        <div class="progress mb-3" style="height: 6px; border-radius: 99px; background: #eef2f0;">
                            <div class="progress-bar" style="width: {{ $barPct }}%; background: {{ $theme['grad'] }};"></div>
                        </div>

                        <div class="mt-auto d-flex gap-2">
                            <a href="{{ route('admin.questions.index', ['subject_id' => $sub->id]) }}" class="btn subject-card-btn btn-sm flex-grow-1 py-2">
                                Buka Bank Soal <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                            <a href="{{ route('admin.questions.create', ['subject_id' => $sub->id]) }}" class="btn btn-light border btn-sm px-2 d-inline-flex align-items-center" title="Tambah soal di {{ $sub->name }}">
                                <i class="bi bi-plus-lg fw-bold" style="color: {{ $theme['accent'] }};"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-body text-center text-muted py-5">
                    Belum ada mata pelajaran. Silakan buat mata pelajaran terlebih dahulu.
                </div>
            </div>
        @endforelse
    </div>

    @push('scripts')
    <script>
    document.getElementById('filterSubjectGrid')?.addEventListener('input', function () {
        const kw = this.value.trim().toLowerCase();
        document.querySelectorAll('.subject-grid-col').forEach(col => {
            col.classList.toggle('d-none', kw !== '' && !col.dataset.name.includes(kw));
        });
    });
    </script>
    @endpush

@else
    {{-- MODE LIST: Isi Soal dari Mapel yang Dipilih --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('admin.questions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-grid-fill me-1"></i> Kembali ke Grid Mapel
            </a>
            <div>
                <h4 class="fw-bold mb-0">
                    Bank Soal{{ $selectedSubject ? ': '.$selectedSubject->name : ' (Semua Mapel)' }}
                </h4>
                <div class="text-muted small">
                    Menampilkan {{ number_format($questions->total()) }} soal
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#smartImportModal">
                <i class="bi bi-stars me-1"></i> Import Soal Cerdas
            </button>
            <a href="{{ route('admin.questions.create', ['subject_id' => request('subject_id')]) }}" class="btn btn-gold btn-sm">
                <i class="bi bi-plus-circle-fill me-1"></i> Tambah Soal Baru
            </a>
        </div>
    </div>

    <form method="GET" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Mata Pelajaran</label>
                <select name="subject_id" class="form-select form-select-sm">
                    <option value="">Semua Mapel</option>
                    @foreach($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>
                            {{ $sub->name }} ({{ $sub->questions_count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Tipe Soal</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua Tipe</option>
                    <option value="pg" {{ request('type') === 'pg' ? 'selected' : '' }}>Pilihan Ganda (PG)</option>
                    <option value="pgk" {{ request('type') === 'pgk' ? 'selected' : '' }}>PG Kompleks (PGK)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Kelas (Tag)</label>
                <select name="grade" class="form-select form-select-sm">
                    <option value="">Semua Kelas</option>
                    @for($g = 1; $g <= 6; $g++)
                        <option value="{{ $g }}" {{ request('grade') == $g ? 'selected' : '' }}>Kelas {{ $g }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Cari Teks Soal</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Kata kunci...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-mindura w-100">Filter</button>
                <a href="{{ route('admin.questions.index', $selectedSubject ? ['subject_id' => $selectedSubject->id] : []) }}" class="btn btn-sm btn-light border">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width: 145px;">Mapel &amp; Tipe</th>
                        <th>Pertanyaan &amp; Kunci Jawaban</th>
                        <th class="text-center" style="width: 80px;">Bobot</th>
                        <th class="text-end" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($questions as $q)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $q->subject->name ?? '-' }}</div>
                                <span class="badge {{ $q->isPgk() ? 'badge-soft-warning' : 'badge-soft-info' }}">
                                    {{ $q->isPgk() ? 'PG Kompleks' : 'Pilihan Ganda' }}
                                </span>
                                @if($q->question_image)
                                    <span class="badge badge-soft-teal" title="Ada gambar"><i class="bi bi-image"></i></span>
                                @endif
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $q->difficultyLabel() }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold mb-1">{{ \Illuminate\Support\Str::limit(strip_tags($q->question_text), 180) }}</div>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($q->options as $opt)
                                        <span class="badge {{ $opt->is_correct ? 'bg-success' : 'bg-light text-dark border' }}">
                                            {{ $opt->label }}. {{ \Illuminate\Support\Str::limit($opt->option_text, 35) }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="text-center fw-semibold">{{ (float) $q->score_weight }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.questions.edit', $q) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.questions.destroy', $q) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus soal ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Belum ada soal yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($questions->hasPages())
            <div class="card-footer bg-white">{{ $questions->links() }}</div>
        @endif
    </div>
@endif

{{-- Modal Import Soal Kolektif Cerdas (Excel, Word .docx, & Smart Paste Teks) --}}
<div class="modal fade" id="smartImportModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-stars text-warning me-1"></i> Import Soal Kolektif Cerdas (PG &amp; PGK)
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <ul class="nav nav-pills mb-3 gap-2" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active small fw-semibold" data-bs-toggle="pill" data-bs-target="#tabImportFile" type="button">
                            <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Upload Excel / Word (.xlsx, .csv, .docx)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link small fw-semibold" data-bs-toggle="pill" data-bs-target="#tabImportText" type="button">
                            <i class="bi bi-clipboard-check-fill me-1"></i> Tempel Teks Soal (Smart Paste)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    {{-- TAB 1: UPLOAD FILE --}}
                    <div class="tab-pane fade show active" id="tabImportFile">
                        <form action="{{ route('admin.questions.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="import_mode" value="file">

                            <div class="alert alert-light border small mb-3">
                                <div class="fw-semibold mb-2">Deteksi Otomatis Cerdas:</div>
                                <ul class="mb-2 ps-3">
                                    <li><strong>Excel (.xlsx / .csv):</strong> Kunci 1 huruf (<code>B</code>) otomatis jadi <strong>PG</strong>, kunci &gt;1 huruf (<code>A, C, E</code>) otomatis jadi <strong>PG Kompleks</strong>.</li>
                                    <li><strong>Word (.docx):</strong> Membaca soal bernomor + opsi A–E + <code>Kunci: B</code> / <code>Jawaban: A, C</code> / daftar <code>KUNCI JAWABAN</code> di akhir file + ekstrak gambar otomatis!</li>
                                </ul>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('admin.questions.template', ['format' => 'xlsx']) }}" class="btn btn-sm btn-success">
                                        <i class="bi bi-download me-1"></i> Download Template Excel (.xlsx)
                                    </a>
                                    <a href="{{ route('admin.questions.template', ['format' => 'csv']) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-filetype-csv me-1"></i> Template CSV
                                    </a>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Mata Pelajaran Tujuan</label>
                                <select name="subject_id" class="form-select">
                                    <option value="">-- Sesuai kolom "mapel" di Excel (wajib pilih jika upload .docx) --</option>
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub->id }}" {{ ($selectedSubject && $selectedSubject->id === $sub->id) ? 'selected' : '' }}>
                                            {{ $sub->name }} ({{ $sub->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Pilih File Soal (.xlsx, .csv, atau .docx)</label>
                                <input type="file" name="file" class="form-control" accept=".xlsx,.csv,.docx" required>
                            </div>

                            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-gold px-4">
                                    <i class="bi bi-upload me-1"></i> Proses Import File
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- TAB 2: SMART PASTE TEKS --}}
                    <div class="tab-pane fade" id="tabImportText">
                        <form action="{{ route('admin.questions.import') }}" method="POST">
                            @csrf
                            <input type="hidden" name="import_mode" value="text">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Mata Pelajaran Tujuan</label>
                                <select name="subject_id" class="form-select" required>
                                    <option value="">-- Pilih Mata Pelajaran --</option>
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub->id }}" {{ ($selectedSubject && $selectedSubject->id === $sub->id) ? 'selected' : '' }}>
                                            {{ $sub->name }} ({{ $sub->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Tempelkan Teks Soal (dari Word / PDF / WA)</label>
                                <textarea name="raw_text" rows="9" class="form-control font-monospace small" required placeholder="1. Hasil dari 12 x 5 adalah ...
A. 50
B. 60
C. 70
D. 80
Kunci: B
Pembahasan: 12 dikali 5 sama dengan 60.

2. Pilih bilangan prima berikut!
*A. 2
B. 4
*C. 7
D. 9"></textarea>
                                <div class="form-text">
                                    Bisa pakai baris <code>Kunci: B</code> / <code>Kunci: A, C</code> (otomatis PGK) <strong>atau</strong> beri tanda bintang <code>*</code> di depan opsi benar (contoh: <code>*A. 2</code>).
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-gold px-4">
                                    <i class="bi bi-magic me-1"></i> Analisis &amp; Import Teks
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
