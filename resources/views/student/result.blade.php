@extends('layouts.app')

@section('title', 'Hasil Ujian')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4 text-center">
                    <span class="badge bg-mindura mb-2">{{ $attempt->exam->subject->name }}</span>
                    <h4 class="fw-bold mb-1">{{ $attempt->exam->title }}</h4>
                    <div class="text-muted small mb-4">
                        {{ $attempt->user->name }} ({{ $attempt->user->classroom->name ?? '-' }}) &bull;
                        Selesai: {{ optional($attempt->finished_at)->format('d/m/Y H:i') }}
                    </div>

                    @if($attempt->exam->show_result)
                        <div class="display-3 fw-bold {{ $attempt->is_passed ? 'text-success' : 'text-danger' }}">
                            {{ number_format($attempt->final_score, 1) }}
                        </div>
                        <div class="mb-4">
                            <span class="badge fs-6 px-3 py-2 {{ $attempt->is_passed ? 'bg-success' : 'bg-danger' }}">
                                {{ $attempt->is_passed ? 'ALHAMDULILLAH, TUNTAS!' : 'BELUM TUNTAS (KKM: '.(float) $attempt->exam->passing_score.')' }}
                            </span>
                        </div>

                        <div class="row g-2 justify-content-center small mb-4">
                            <div class="col-4 col-md-3">
                                <div class="p-2 rounded bg-light border">
                                    <div class="text-muted">Total Soal</div>
                                    <div class="fw-bold fs-5">{{ $attempt->total_questions }}</div>
                                </div>
                            </div>
                            <div class="col-4 col-md-3">
                                <div class="p-2 rounded bg-light border">
                                    <div class="text-muted">Benar Penuh</div>
                                    <div class="fw-bold fs-5 text-success">{{ $attempt->total_correct }}</div>
                                </div>
                            </div>
                            <div class="col-4 col-md-3">
                                <div class="p-2 rounded bg-light border">
                                    <div class="text-muted">Poin</div>
                                    <div class="fw-bold fs-5 text-primary">{{ (float) $attempt->raw_score }}/{{ (float) $attempt->max_score }}</div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-success my-4">
                            <strong>Terima kasih!</strong> Jawaban ujian kamu telah berhasil disimpan. Nilai akan diumumkan oleh Bapak/Ibu Guru.
                        </div>
                    @endif

                    <a href="{{ route('student.dashboard') }}" class="btn btn-mindura px-4">
                        &larr; Kembali ke Beranda
                    </a>
                </div>
            </div>

            @if($attempt->exam->show_result)
                <h6 class="fw-bold mb-2">Ringkasan Jawaban</h6>
                @foreach($attempt->answers as $idx => $ans)
                    @php
                        $q = $ans->question;
                        $selected = $ans->selected_option_ids ?? [];
                    @endphp
                    <div class="card border-0 shadow-sm mb-2">
                        <div class="card-body small">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="fw-bold">No. {{ $idx + 1 }} ({{ $q->isPgk() ? 'PGK' : 'PG' }})</span>
                                <span class="badge {{ $ans->is_correct ? 'bg-success' : ($ans->score_earned > 0 ? 'bg-warning text-dark' : 'bg-danger') }}">
                                    Poin: {{ (float) $ans->score_earned }} / {{ (float) $q->score_weight }}
                                </span>
                            </div>
                            <div class="mb-2">{!! nl2br(e($q->question_text)) !!}</div>
                            @if($q->explanation)
                                <div class="p-2 rounded bg-light text-muted">
                                    <strong>Pembahasan:</strong> {{ $q->explanation }}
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
