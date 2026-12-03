@extends('layouts.app')

@section('title', 'Monitoring Pensiun Pegawai')

@section('content')
<div class="container-fluid p-0">
    <!-- Header Page -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Monitoring Batas Usia Pensiun (BUP) Pegawai</h4>
            <p class="text-secondary mb-0 small">
                Sistem pemantauan estimasi TMT Pensiun pegawai Pengadilan Negeri Yogyakarta. Hitung mundur dimulai 3 bulan sebelum TMT agar pegawai dapat menyiapkan berkas pensiun lebih awal.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('pensiun.index') }}" class="btn btn-pn-primary btn-sm shadow-sm">
                <i class="bi bi-folder2-open me-1"></i> Modul Pengajuan Pensiun
            </a>
            <a href="{{ route('monitoring.pensiun.pdf', ['filter' => $filter]) }}" target="_blank" class="btn btn-danger btn-sm shadow-sm">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak Laporan PDF
            </a>
            <a href="{{ route('monitoring.pensiun.docx', ['filter' => $filter]) }}" class="btn btn-primary btn-sm shadow-sm">
                <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word
            </a>
        </div>
    </div>

    <!-- Alert Dasar Hukum Resmi BUP PNS PN Yogyakarta -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #004d20 0%, #002b12 100%); color: white;">
        <div class="card-body p-3">
            <div class="d-flex align-items-start">
                <div class="me-3 fs-2 text-warning"><i class="bi bi-shield-check"></i></div>
                <div>
                    <h6 class="fw-bold mb-1 text-warning"><i class="bi bi-book-half me-1"></i> Landasan Hukum Batas Usia Pensiun (BUP) PNS Pengadilan Negeri</h6>
                    <div class="row g-2 mt-1 small" style="font-size: 0.78rem; opacity: 0.95;">
                        <div class="col-md-3 border-end border-secondary pe-2">
                            <span class="badge bg-warning text-dark me-1">67 Tahun</span>
                            <strong>Hakim PN</strong>
                            <div class="text-light opacity-75">Pasal 19 UU No. 49 Tahun 2009 tentang Peradilan Umum.</div>
                        </div>
                        <div class="col-md-3 border-end border-secondary pe-2">
                            <span class="badge bg-warning text-dark me-1">62 Tahun</span>
                            <strong>Panitera & Jurusita</strong>
                            <div class="text-light opacity-75">Pasal 44 UU No. 49 Tahun 2009 tentang Peradilan Umum.</div>
                        </div>
                        <div class="col-md-3 border-end border-secondary pe-2">
                            <span class="badge bg-warning text-dark me-1">60 Tahun</span>
                            <strong>Sekretaris / Pimpinan / Madya</strong>
                            <div class="text-light opacity-75">Pasal 239 PP No. 11 Tahun 2017 tentang Manajemen PNS.</div>
                        </div>
                        <div class="col-md-3">
                            <span class="badge bg-warning text-dark me-1">58 Tahun</span>
                            <strong>Pelaksana / Administrasi</strong>
                            <div class="text-light opacity-75">Pasal 239 PP 11/2017 jo. UU No. 20 Tahun 2023 (ASN).</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ringkasan Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card card-custom p-3 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Pensiun (&lt; 1 Tahun)</div>
                        <div class="fs-4 fw-bold text-danger">{{ $count1Tahun }} <small class="fs-6 text-muted">Pegawai</small></div>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger">
                        <i class="bi bi-alarm-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-custom p-3 border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Persiapan Pensiun (1 - 3 Th)</div>
                        <div class="fs-4 fw-bold text-warning">{{ $count3Tahun }} <small class="fs-6 text-muted">Pegawai</small></div>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning">
                        <i class="bi bi-hourglass-split fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-custom p-3 border-start border-4 border-info">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Persiapan Pensiun (3 - 5 Th)</div>
                        <div class="fs-4 fw-bold text-info">{{ $count5Tahun }} <small class="fs-6 text-muted">Pegawai</small></div>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3 text-info">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-custom p-3 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Pegawai Aktif</div>
                        <div class="fs-4 fw-bold text-primary">{{ $countTotal }} <small class="fs-6 text-muted">Pegawai</small></div>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Radar Resmi H-12 / H-6 / Sudah BUP -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card card-custom p-3 border-start border-4 border-dark">
                <div class="small text-muted fw-semibold">Radar Sudah Mencapai / Lewat BUP</div>
                <div class="fs-4 fw-bold text-dark">{{ $countSudahBup ?? 0 }} <small class="fs-6 text-muted">Pegawai</small></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-3 border-start border-4 border-danger">
                <div class="small text-muted fw-semibold">Radar H-6 Bulan (Prioritas Tinggi)</div>
                <div class="fs-4 fw-bold text-danger">{{ $countH6 ?? 0 }} <small class="fs-6 text-muted">Pegawai</small></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-custom p-3 border-start border-4 border-warning">
                <div class="small text-muted fw-semibold">Radar H-12 Bulan (Persiapan Berkas)</div>
                <div class="fs-4 fw-bold text-warning">{{ $countH12 ?? 0 }} <small class="fs-6 text-muted">Pegawai</small></div>
            </div>
        </div>
    </div>

    <!-- Filter & Tabel Data -->
    <div class="card card-custom">
        <div class="card-header card-header-custom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="fw-bold">
                <i class="bi bi-funnel-fill me-1 text-primary"></i> Filter Radar &amp; Rentang Masa Kerja Menuju Pensiun
            </div>
            <div class="btn-group btn-group-sm flex-wrap" role="group">
                <a href="{{ route('monitoring.pensiun', ['filter' => 'semua']) }}" class="btn {{ $filter === 'semua' ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
                <a href="{{ route('monitoring.pensiun', ['filter' => 'sudah_bup']) }}" class="btn {{ $filter === 'sudah_bup' ? 'btn-dark' : 'btn-outline-dark' }}">Sudah BUP</a>
                <a href="{{ route('monitoring.pensiun', ['filter' => 'h6']) }}" class="btn {{ $filter === 'h6' ? 'btn-danger' : 'btn-outline-danger' }}">Radar H-6 Bln</a>
                <a href="{{ route('monitoring.pensiun', ['filter' => 'h12']) }}" class="btn {{ $filter === 'h12' ? 'btn-warning text-dark' : 'btn-outline-warning' }}">Radar H-12 Bln</a>
                <a href="{{ route('monitoring.pensiun', ['filter' => '1_tahun']) }}" class="btn {{ $filter === '1_tahun' ? 'btn-outline-danger active' : 'btn-outline-danger' }}">&lt; 1 Th</a>
                <a href="{{ route('monitoring.pensiun', ['filter' => '3_tahun']) }}" class="btn {{ $filter === '3_tahun' ? 'btn-outline-warning active' : 'btn-outline-warning' }}">1-3 Th</a>
                <a href="{{ route('monitoring.pensiun', ['filter' => '5_tahun']) }}" class="btn {{ $filter === '5_tahun' ? 'btn-outline-info active' : 'btn-outline-info' }}">3-5 Th</a>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle datatable w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 4%;">No</th>
                            <th style="width: 22%;">Nama Pegawai & NIP</th>
                            <th style="width: 19%;">Jabatan & Unit Kerja</th>
                            <th style="width: 11%;">Tgl Lahir (Usia)</th>
                            <th style="width: 13%;">Batas Usia Pensiun</th>
                            <th style="width: 11%;">Estimasi TMT Pensiun</th>
                            <th style="width: 10%;">Radar H-12/H-6 &amp; Sisa</th>
                            <th style="width: 10%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($filteredData as $idx => $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $item['pegawai']->nama_lengkap }}</div>
                                <small class="text-muted font-monospace">NIP. {{ $item['pegawai']->nip_formatted }}</small>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $item['pegawai']->jabatan }}</div>
                                <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $item['pegawai']->unit_kerja }} &bull; Gol. {{ $item['pegawai']->golongan }}</small>
                            </td>
                            <td>
                                <span class="small font-monospace">{{ $item['tgl_lahir_formatted'] }}</span>
                                <div class="small text-muted">({{ $item['usia'] }} Tahun)</div>
                            </td>
                            <td>
                                <span class="badge bg-warning text-dark px-2">{{ $item['bup_ref'] ?? $item['bup'] }} Tahun</span>
                                @if(($item['status_aturan_bup'] ?? '') === 'REVIEW_MANUAL')
                                    <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">Review Manual</span>
                                @endif
                                <small class="text-muted d-block" style="font-size: 0.7rem;">{{ $item['dasar_hukum_ref'] ?? $item['dasar_hukum'] }}</small>
                            </td>
                            <td>
                                <span class="font-monospace fw-bold text-danger small">{{ $item['tmt_ref_formatted'] ?? $item['tmt_pensiun_formatted'] }}</span>
                                <small class="text-muted d-block">Persiapan: {{ $item['tanggal_persiapan_formatted'] }}</small>
                            </td>
                            <td>
                                <span class="badge {{ $item['radar_badge'] ?? $item['status_badge'] }} px-2 py-1 d-inline-block mb-1" style="font-size: 0.7rem;">
                                    {{ $item['radar_label'] ?? $item['status_text'] }}
                                </span>
                                <div class="fw-semibold text-dark small">{{ $item['sisa_masa_kerja'] }}</div>
                            </td>
                            <td>
                                <a href="{{ route('pensiun.create', ['pegawai_id' => $item['pegawai']->id]) }}" class="btn btn-sm btn-pn-primary text-nowrap">
                                    <i class="bi bi-file-earmark-plus me-1"></i> Inisiasi Berkas Pensiun
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('.datatable').DataTable({
            language: {
                search: "Cari Pegawai:",
                lengthMenu: "Tampilkan _MENU_ baris",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ pegawai",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Lanjut",
                    previous: "Kembali"
                }
            },
            order: [[5, 'asc']] // urut berdasarkan estimasi TMT Pensiun terdekat
        });
    });
</script>
@endpush
