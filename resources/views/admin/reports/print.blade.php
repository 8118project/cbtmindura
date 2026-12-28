<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Nilai — MIN 2 Jepara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: "Times New Roman", Times, serif; color: #000; background: #fff; }
        .kop { border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">
    <div class="no-print mb-3 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
        <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
    </div>

    <div class="kop d-flex align-items-center justify-content-center gap-3 text-center">
        <img src="{{ asset('images/logo-website.jpg') }}" alt="Logo MIN 2 Jepara" style="width: 76px; height: 76px; object-fit: contain;">
        <div>
            <div class="fw-bold fs-6">KEMENTERIAN AGAMA REPUBLIK INDONESIA</div>
            <div class="fw-bold fs-4">MADRASAH IBTIDAIYAH NEGERI 2 JEPARA</div>
            <div style="font-size: 0.82rem;">Jl. Masjid Jami' No. 7, Bawu, Batealit, Jepara &bull; Telp. (0291) 596073 &bull; Email: min2jepara@gmail.com</div>
            <div class="small fw-semibold">NPSN: 60712459 &bull; NSM: 111133200039 &bull; Terakreditasi A (Unggul)</div>
        </div>
    </div>

    <div class="mb-3 small">
        @if($selectedExam)
            <div><strong>Judul Ujian:</strong> {{ $selectedExam->title }} ({{ $selectedExam->subject->name }})</div>
        @endif
        @if($selectedClassroom)
            <div><strong>Kelas:</strong> {{ $selectedClassroom->name }}</div>
        @endif
        <div><strong>Tanggal Cetak:</strong> {{ now()->format('d/m/Y H:i') }} WIB</div>
    </div>

    <table class="table table-bordered table-sm small align-middle">
        <thead class="table-light text-center">
            <tr>
                <th style="width: 40px;">No</th>
                <th>NISN</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>Mata Pelajaran / Ujian</th>
                <th>Benar</th>
                <th>Nilai</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attempts as $idx => $att)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $att->user->username ?? '-' }}</td>
                    <td>{{ $att->user->name ?? '-' }}</td>
                    <td class="text-center">{{ $att->user->classroom->name ?? '-' }}</td>
                    <td>{{ $att->exam->subject->name ?? '-' }} — {{ $att->exam->title ?? '-' }}</td>
                    <td class="text-center">{{ $att->total_correct }}/{{ $att->total_questions }}</td>
                    <td class="text-center fw-bold">{{ number_format($att->final_score, 1) }}</td>
                    <td class="text-center">{{ $att->is_passed ? 'Tuntas' : 'Belum Tuntas' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-3">Tidak ada data nilai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="row mt-5 small">
        <div class="col-8"></div>
        <div class="col-4 text-center">
            <div>Jepara, {{ now()->format('d F Y') }}</div>
            <div>Guru / Admin CBT MIN 2 Jepara</div>
            <div style="height: 60px;"></div>
            <div class="fw-bold text-decoration-underline">{{ auth()->user()->name }}</div>
        </div>
    </div>
</body>
</html>
