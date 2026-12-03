@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="container-fluid p-0">
    <!-- Welcome Banner -->
    <div class="card-custom p-4 mb-4 dashboard-welcome-banner">
        <div class="d-md-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center mb-3 mb-md-0">
                <img src="{{ asset('assets/images/pn.png') }}" alt="Logo PN Yogyakarta" class="dashboard-banner-logo me-3">
                <div>
                    <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                        Selamat Datang di Sistem Otomatisasi Surat
                    </h4>
                    <p class="text-secondary mb-0 small">
                        Pangkalan data kepegawaian & otomatisasi persuratan resmi Pengadilan Negeri Yogyakarta.
                    </p>
                </div>
            </div>
            <div class="text-md-end">
                <span class="badge bg-light text-dark border px-3 py-2">
                    <i class="bi bi-calendar-event me-1 text-success"></i> {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Quick Action Bar -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="{{ route('surat.kgb.create') }}" class="btn btn-pn-primary w-100 quick-action-btn shadow-sm">
                <i class="bi bi-file-earmark-ruled fs-4 me-2"></i>
                <div class="text-start">
                    <div class="fw-bold">Buat Surat KGB</div>
                    <small style="font-size: 0.72rem; opacity: 0.85;">Hitung Otomatis PP 5/2024</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('surat.tugas.create') }}" class="btn btn-dark w-100 quick-action-btn shadow-sm" style="background-color: #2c3e50; border-color: #2c3e50;">
                <i class="bi bi-briefcase fs-4 me-2"></i>
                <div class="text-start">
                    <div class="fw-bold">Buat Surat Tugas</div>
                    <small style="font-size: 0.72rem; opacity: 0.85;">Multi Pegawai & Lokasi</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('monitoring.kgb') }}" class="btn btn-outline-success w-100 py-3 d-flex align-items-center justify-content-center shadow-sm text-decoration-none rounded-3">
                <i class="bi bi-graph-up-arrow fs-4 me-2"></i>
                <div class="text-start">
                    <div class="fw-bold">Monitoring KGB & Pensiun</div>
                    <small style="font-size: 0.72rem;">Pantau Jatuh Tempo</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('pegawai.create') }}" class="btn btn-light border w-100 py-3 d-flex align-items-center justify-content-center shadow-sm text-decoration-none rounded-3">
                <i class="bi bi-person-plus-fill text-success fs-4 me-2"></i>
                <div class="text-start">
                    <div class="fw-bold text-dark">Tambah Pegawai</div>
                    <small class="text-muted" style="font-size: 0.72rem;">Master Data NIP</small>
                </div>
            </a>
        </div>
    </div>

    <!-- Analytics Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-custom p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">Total Pegawai PNS</span>
                        <h3 class="fw-bold mt-1 mb-0" style="color: var(--pn-primary);">{{ $totalPegawai }}</h3>
                        <small class="text-success"><i class="bi bi-check-circle-fill"></i> {{ $totalPegawaiAktif }} Pegawai Aktif</small>
                    </div>
                    <div class="p-3 rounded-circle bg-success bg-opacity-10 text-success">
                        <i class="bi bi-people-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card-custom p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">Surat Dibuat Bulan Ini</span>
                        <h3 class="fw-bold mt-1 mb-0 text-primary">{{ $suratBulanIni }}</h3>
                        <small class="text-muted">Total: {{ $totalSurat }} Arsip</small>
                    </div>
                    <div class="p-3 rounded-circle bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-file-earmark-text-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card-custom p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">KGB Diterbitkan Bulan Ini</span>
                        <h3 class="fw-bold mt-1 mb-0 text-warning" style="color: #b78a02 !important;">{{ $kgbBulanIni }}</h3>
                        <small class="text-muted">SK Pemberitahuan</small>
                    </div>
                    <div class="p-3 rounded-circle bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-cash-coin fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card-custom p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">Acuan Tarif Gaji</span>
                        <h4 class="fw-bold mt-1 mb-0 text-dark">PP No. 5 / 2024</h4>
                        <small class="text-muted">{{ $totalRefGaji }} Tangga Golongan</small>
                    </div>
                    <div class="p-3 rounded-circle bg-secondary bg-opacity-10 text-secondary">
                        <i class="bi bi-bank fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Pegawai Mendekati Jatuh Tempo KGB -->
        <div class="col-lg-8">
            <div class="card card-custom h-100">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-alarm-fill text-warning me-2 fs-5"></i>
                        <span>Pegawai Memasuki Jadwal Kenaikan Gaji Berkala (KGB)</span>
                    </div>
                    <span class="badge bg-danger rounded-pill">{{ $pegawaiKgbDue->count() }} Pegawai</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Pegawai</th>
                                    <th>Gol. / Jabatan</th>
                                    <th>TMT Terakhir</th>
                                    <th>Jatuh Tempo KGB</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pegawaiKgbDue as $p)
                                @php
                                    $nextDate = $p->next_kgb_date;
                                    $isOverdue = $nextDate && $nextDate->isPast();
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $p->nama_lengkap }}</div>
                                        <small class="text-muted">NIP. {{ $p->nip_formatted }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $p->golongan }}</span>
                                        <div class="small text-muted text-truncate" style="max-width: 180px;">{{ $p->jabatan }}</div>
                                    </td>
                                    <td>
                                        <small>{{ $p->tmt_kgb_terakhir ? $p->tmt_kgb_terakhir->format('d/m/Y') : '-' }}</small>
                                    </td>
                                    <td>
                                        @if($nextDate)
                                            <div class="fw-bold {{ $isOverdue ? 'text-danger' : 'text-warning' }}">
                                                {{ $nextDate->format('d/m/Y') }}
                                            </div>
                                            <small class="badge {{ $isOverdue ? 'bg-danger' : 'bg-warning text-dark' }}" style="font-size: 0.65rem;">
                                                {{ $isOverdue ? 'Jatuh Tempo Lewat' : 'Segera Terbit' }}
                                            </small>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('surat.kgb.create', ['pegawai_id' => $p->id]) }}" class="btn btn-sm btn-pn-primary py-1 px-2" title="Generate Surat KGB untuk Pegawai ini">
                                            <i class="bi bi-file-earmark-ruled me-1"></i> Buat KGB
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>
                                        Tidak ada pegawai yang mendesak untuk Kenaikan Gaji Berkala saat ini.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Arsip Surat Terbaru -->
        <div class="col-lg-4">
            <div class="card card-custom h-100">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-clock-history text-primary me-2 fs-5"></i>
                        <span>Riwayat Surat Terbaru</span>
                    </div>
                    <a href="{{ route('arsip.index') }}" class="small text-decoration-none">Semua</a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse($suratTerbaru as $surat)
                        <div class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="badge {{ $surat->badge_class }}" style="font-size: 0.68rem;">
                                    {{ $surat->jenis_surat }}
                                </span>
                                <small class="text-muted">{{ $surat->tanggal_surat ? $surat->tanggal_surat->format('d M Y') : '' }}</small>
                            </div>
                            <div class="fw-semibold text-dark small text-truncate" title="{{ $surat->nomor_surat }}">
                                {{ $surat->nomor_surat }}
                            </div>
                            <div class="text-muted small text-truncate mb-2" style="font-size: 0.78rem;">
                                {{ $surat->nama_pegawai_terkait ?: $surat->perihal }}
                            </div>
                            <div class="d-flex gap-2">
                                @if($surat->file_path_pdf)
                                    <a href="{{ route('arsip.download.pdf', $surat->id) }}" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.75rem;">
                                        <i class="bi bi-file-earmark-pdf"></i> PDF
                                    </a>
                                @endif
                                @if($surat->file_path_docx)
                                    <a href="{{ route('arsip.download.docx', $surat->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                        <i class="bi bi-file-earmark-word"></i> DOCX
                                    </a>
                                @endif
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-4 text-muted small">
                            Belum ada dokumen surat yang di-generate.
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
