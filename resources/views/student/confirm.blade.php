@extends('layouts.app')

@section('title', 'Konfirmasi Ujian')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-mindura text-white py-3">
                    <h5 class="mb-0 fw-bold">Konfirmasi Mulai Ujian</h5>
                </div>
                <div class="card-body p-4">
                    <span class="badge bg-light text-dark border mb-2">{{ $exam->subject->name }}</span>
                    <h4 class="fw-bold mb-2">{{ $exam->title }}</h4>
                    @if($exam->description)
                        <p class="text-muted small">{{ $exam->description }}</p>
                    @endif

                    <div class="bg-light rounded p-3 mb-3 small">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Jumlah Soal</span>
                            <strong>{{ $exam->questions_count }} Soal</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">Waktu Pengerjaan</span>
                            <strong>{{ $exam->duration_minutes }} Menit</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span class="text-muted">KKM</span>
                            <strong>{{ (float) $exam->passing_score }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Percobaan Ke</span>
                            <strong>{{ $usedAttempts + 1 }} dari {{ $exam->max_attempts }}</strong>
                        </div>
                    </div>

                    <div class="alert alert-info small mb-3">
                        <strong>Petunjuk Singkat:</strong>
                        <ul class="mb-0 ps-3 mt-1">
                            <li>Berdoalah sebelum mulai mengerjakan soal.</li>
                            <li><strong>Pilihan Ganda (PG):</strong> Pilih 1 jawaban yang paling benar.</li>
                            <li><strong>Pilihan Ganda Kompleks (PGK):</strong> Centang semua jawaban yang benar (boleh lebih dari 1).</li>
                            <li>Jawaban tersimpan otomatis setiap kali kamu memilih.</li>
                        </ul>
                    </div>

                    <form action="{{ route('student.exams.start', $exam) }}" method="POST">
                        @csrf
                        @if($exam->token)
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Masukkan Token Ujian</label>
                                <input type="text" name="token" class="form-control form-control-lg text-uppercase text-center fw-bold" placeholder="TOKEN" required autofocus>
                            </div>
                        @endif

                        <div class="d-flex gap-2">
                            <a href="{{ route('student.dashboard') }}" class="btn btn-light btn-lg">Kembali</a>
                            <button type="submit" class="btn btn-mindura btn-lg flex-grow-1 fw-bold">
                                Mulai Kerjakan Sekarang
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
