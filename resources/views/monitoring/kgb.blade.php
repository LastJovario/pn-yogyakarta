@extends('layouts.app')

@section('title', 'Monitoring Kenaikan Gaji Berkala (KGB)')

@section('content')
<div class="container-fluid p-0">
    <!-- Header Page -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Monitoring Kenaikan Gaji Berkala (KGB)</h4>
            <p class="text-secondary mb-0 small">
                Pemantauan jadwal jatuh tempo KGB pegawai Pengadilan Negeri Yogyakarta secara berkala dan estimasi penyesuaian gaji pokok sesuai PP No. 5 Tahun 2024.
            </p>
        </div>
        <div>
            <a href="{{ route('monitoring.kgb.pdf', ['filter' => $filter]) }}" target="_blank" class="btn btn-danger btn-sm shadow-sm me-1">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak Laporan PDF
            </a>
            <a href="{{ route('monitoring.kgb.docx', ['filter' => $filter]) }}" class="btn btn-primary btn-sm shadow-sm me-1">
                <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word
            </a>
            <a href="{{ route('surat.kgb.create') }}" class="btn btn-pn-primary btn-sm shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Buat Surat KGB
            </a>
        </div>
    </div>

    <!-- Ringkasan Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card card-custom p-3 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Jatuh Tempo (KGB Siap)</div>
                        <div class="fs-4 fw-bold text-danger">{{ $countJatuhTempo }} <small class="fs-6 text-muted">Pegawai</small></div>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-custom p-3 border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Mendatang (1 - 3 Bulan)</div>
                        <div class="fs-4 fw-bold text-warning">{{ $count3Bulan }} <small class="fs-6 text-muted">Pegawai</small></div>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-custom p-3 border-start border-4 border-info">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Mendatang (3 - 6 Bulan)</div>
                        <div class="fs-4 fw-bold text-info">{{ $count6Bulan }} <small class="fs-6 text-muted">Pegawai</small></div>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3 text-info">
                        <i class="bi bi-calendar-event fs-4"></i>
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

    <!-- Filter & Tabel Data -->
    <div class="card card-custom">
        <div class="card-header card-header-custom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="fw-bold">
                <i class="bi bi-funnel-fill me-1 text-primary"></i> Filter Waktu KGB
            </div>
            <div class="btn-group btn-group-sm" role="group">
                <a href="{{ route('monitoring.kgb', ['filter' => 'semua']) }}" class="btn {{ $filter === 'semua' ? 'btn-primary' : 'btn-outline-primary' }}">Semua Pegawai</a>
                <a href="{{ route('monitoring.kgb', ['filter' => 'jatuh_tempo']) }}" class="btn {{ $filter === 'jatuh_tempo' ? 'btn-danger' : 'btn-outline-danger' }}">Jatuh Tempo (KGB Siap)</a>
                <a href="{{ route('monitoring.kgb', ['filter' => '3_bulan']) }}" class="btn {{ $filter === '3_bulan' ? 'btn-warning text-dark' : 'btn-outline-warning' }}">Mendatang (&le; 3 Bulan)</a>
                <a href="{{ route('monitoring.kgb', ['filter' => '6_bulan']) }}" class="btn {{ $filter === '6_bulan' ? 'btn-info text-dark' : 'btn-outline-info' }}">Mendatang (&le; 6 Bulan)</a>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle datatable w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 25%;">Nama Pegawai & NIP</th>
                            <th style="width: 15%;">Pangkat / Gol.</th>
                            <th style="width: 20%;">Jabatan & Unit Kerja</th>
                            <th style="width: 12%;">TMT Terakhir</th>
                            <th style="width: 12%;">Estimasi TMT Baru</th>
                            <th style="width: 18%;">Perubahan Gaji Pokok (PP 5/2024)</th>
                            <th style="width: 12%;">Status</th>
                            <th style="width: 8%;" class="text-center">Aksi</th>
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
                                <span class="badge bg-light text-dark border">{{ $item['pegawai']->pangkat }}</span>
                                <div class="small fw-semibold text-secondary">Gol. {{ $item['pegawai']->golongan }}</div>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $item['pegawai']->jabatan }}</div>
                                <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $item['pegawai']->unit_kerja }}</small>
                            </td>
                            <td><span class="font-monospace small">{{ $item['tmt_lama_formatted'] }}</span></td>
                            <td><span class="font-monospace fw-bold text-primary small">{{ $item['next_kgb_formatted'] }}</span></td>
                            <td>
                                <div class="small">
                                    <span class="text-muted text-decoration-line-through">{{ $item['gaji_lama_formatted'] }}</span>
                                    <i class="bi bi-arrow-right text-success mx-1"></i>
                                    <span class="fw-bold text-success">{{ $item['gaji_baru_formatted'] }}</span>
                                </div>
                                <small class="text-muted" style="font-size: 0.7rem;">MKG: {{ $item['mkg_baru'] }}</small>
                            </td>
                            <td>
                                <span class="badge {{ $item['status_badge'] }} px-2 py-1" style="font-size: 0.72rem;">
                                    {{ $item['status_text'] }}
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('surat.kgb.create', ['pegawai_id' => $item['pegawai']->id]) }}" class="btn btn-outline-success btn-sm p-1 px-2" title="Buat Surat KGB">
                                    <i class="bi bi-file-earmark-plus-fill"></i> Buat KGB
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
            order: [[5, 'asc']] // urut berdasarkan estimasi TMT baru
        });
    });
</script>
@endpush
