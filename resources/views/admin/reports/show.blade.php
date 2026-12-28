@extends('layouts.admin')

@section('title', 'Detail Jawaban Siswa')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Detail Lembar Jawaban Siswa</h4>
        <div class="text-muted small">{{ $attempt->exam->title }} &bull; {{ $attempt->exam->subject->name }}</div>
    </div>
    <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Laporan</a>
</div>

<div class="card card-body mb-3">
    <div class="row g-3 small">
        <div class="col-md-3">
            <div class="text-muted">Nama Siswa</div>
            <div class="fw-bold">{{ $attempt->user->name }} ({{ $attempt->user->username }})</div>
        </div>
        <div class="col-md-2">
            <div class="text-muted">Kelas</div>
            <div class="fw-bold">{{ $attempt->user->classroom->name ?? '-' }}</div>
        </div>
        <div class="col-md-2">
            <div class="text-muted">Nilai Akhir</div>
            <div class="fw-bold fs-5 text-mindura">{{ number_format($attempt->final_score, 2) }}</div>
        </div>
        <div class="col-md-2">
            <div class="text-muted">Ketuntasan (KKM {{ (float) $attempt->exam->passing_score }})</div>
            <span class="badge {{ $attempt->is_passed ? 'bg-success' : 'bg-danger' }}">
                {{ $attempt->is_passed ? 'TUNTAS' : 'BELUM TUNTAS' }}
            </span>
        </div>
        <div class="col-md-3">
            <div class="text-muted">Poin &amp; Waktu</div>
            <div>Poin: {{ (float) $attempt->raw_score }} / {{ (float) $attempt->max_score }} &bull; {{ optional($attempt->finished_at)->format('d/m/Y H:i') }}</div>
        </div>
    </div>
</div>

@foreach($attempt->answers as $index => $ans)
    @php
        $q = $ans->question;
        $selectedIds = $ans->selected_option_ids ?? [];
    @endphp
    <div class="card mb-2">
        <div class="card-body small">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <span class="badge bg-secondary me-1">No. {{ $index + 1 }}</span>
                    <span class="badge {{ $q->isPgk() ? 'bg-warning text-dark' : 'bg-info text-dark' }}">{{ $q->typeLabel() }}</span>
                </div>
                <div>
                    <span class="badge {{ $ans->is_correct ? 'bg-success' : ($ans->score_earned > 0 ? 'bg-warning text-dark' : 'bg-danger') }}">
                        Poin: {{ (float) $ans->score_earned }} / {{ (float) $q->score_weight }}
                    </span>
                </div>
            </div>
            <div class="fw-semibold mb-2">{!! nl2br(e($q->question_text)) !!}</div>
            <ul class="list-group list-group-flush">
                @foreach($q->options as $opt)
                    @php $picked = in_array($opt->id, $selectedIds); @endphp
                    <li class="list-group-item px-2 py-1 d-flex justify-content-between align-items-center {{ $opt->is_correct ? 'list-group-item-success' : ($picked ? 'list-group-item-danger' : '') }}">
                        <span><strong>{{ $opt->label }}.</strong> {{ $opt->option_text }}</span>
                        <span>
                            @if($picked) <span class="badge bg-primary">Dipilih Siswa</span> @endif
                            @if($opt->is_correct) <span class="badge bg-success">Kunci</span> @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endforeach
@endsection
