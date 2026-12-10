@extends('layouts.app')

@section('title', 'Pengajuan & Monitoring Pensiun PNS')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                <i class="bi bi-person-walking me-2 text-success"></i>Layanan Pengajuan Pensiun PNS
            </h4>
            <p class="text-secondary mb-0 small">
                Administrasi usulan Pensiun BUP, APS, Uzur/Sakit, dan Janda/Duda beserta DPCP &amp; pelacakan PT Yogyakarta &rarr; Ditjen Badilum / MA &rarr; SIASN BKN.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('monitoring.pensiun') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-radar me-1"></i> Radar BUP H-12 / H-6
            </a>
            <a href="{{ route('pensiun.create') }}" class="btn btn-pn-primary btn-sm shadow-sm">
                <i class="bi bi-plus-circle-fill me-1"></i> Inisiasi / Ajukan Pensiun
            </a>
            @php
                /** @var \App\Models\User|null $authUser */
                $authUser = \Illuminate\Support\Facades\Auth::user();
            @endphp
            @if($authUser && $authUser->isPensiunStaff())
                <a href="{{ route('pensiun.approval.index') }}" class="btn btn-pn-gold btn-sm shadow-sm">
                    <i class="bi bi-shield-fill-check me-1"></i> Antrean &amp; Tracking
                </a>
            @endif
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="card card-custom border-start border-4 border-success h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">Total Pengajuan Pensiun</div>
                    <div class="fs-3 fw-bold" style="color: var(--pn-primary);">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card card-custom border-start border-4 border-warning h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">Draft / Perlu Perbaikan</div>
                    <div class="fs-3 fw-bold text-warning">{{ $stats['draft_revisi'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card card-custom border-start border-4 border-primary h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">Verifikasi &amp; Persetujuan PN</div>
                    <div class="fs-3 fw-bold text-primary">{{ $stats['proses_internal'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card card-custom border-start border-4 border-info h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">PT DIY / Badilum / SK Terbit</div>
                    <div class="fs-3 fw-bold text-info">{{ $stats['eksternal_selesai'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card card-custom mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('pensiun.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Jenis Pensiun</label>
                    <select name="jenis_pensiun" class="form-select form-select-sm">
                        <option value="">-- Semua Jenis --</option>
                        @foreach($jenisOptions as $key => $label)
                            <option value="{{ $key }}" {{ request('jenis_pensiun') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kategori Jabatan</label>
                    <select name="kategori_jabatan" class="form-select form-select-sm">
                        <option value="">-- Semua Kategori --</option>
                        @foreach($kategoriOptions as $key => $label)
                            <option value="{{ $key }}" {{ request('kategori_jabatan') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Status Pengajuan</label>
                    <select name="status_pengajuan" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        @foreach($statusOptions as $key => $label)
                            <option value="{{ $key }}" {{ request('status_pengajuan') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-success w-100"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="{{ route('pensiun.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card card-custom">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="tabelPensiun" class="table table-hover align-middle w-100" style="font-size: 0.86rem;">
                    <thead class="table-light">
                        <tr>
                            <th>No. Registrasi</th>
                            <th>Pegawai &amp; Kategori</th>
                            <th>Jenis Pensiun &amp; BUP</th>
                            <th>TMT Pensiun / MK</th>
                            <th>Kelengkapan Berkas</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pengajuanList as $item)
                            @php
                                $wajibDocs = $item->dokumen->where('is_wajib', true);
                                $uploadedWajib = $wajibDocs->filter(fn($d) => !empty($d->file_path))->count();
                                $validWajib = $wajibDocs->where('status_verifikasi', 'VALID')->count();
                            @endphp
                            <tr>
                                <td>
                                    <span class="fw-bold font-monospace text-dark">{{ $item->nomor_registrasi }}</span>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $item->created_at->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $item->pegawai->nama_lengkap ?? '-' }}</div>
                                    <div class="small text-muted">NIP. {{ $item->pegawai->nip_formatted ?? '-' }}</div>
                                    <span class="badge badge-pn mt-1" style="font-size: 0.7rem;">{{ $item->kategori_jabatan_snapshot }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $item->jenis_label }}</div>
                                    <div class="small text-muted">BUP: {{ $item->bup_usia }} Th &bull; Keluarga: {{ $item->keluarga->count() }} orang</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-danger">{{ $item->tmt_pensiun?->format('d-m-Y') }}</div>
                                    <div class="small text-muted">MK: {{ $item->masa_kerja_tahun }} Th {{ $item->masa_kerja_bulan }} Bln</div>
                                </td>
                                <td>
                                    <div class="small">Unggah: <strong>{{ $uploadedWajib }}/{{ $wajibDocs->count() }}</strong> wajib</div>
                                    <div class="small text-success">Valid: <strong>{{ $validWajib }}/{{ $wajibDocs->count() }}</strong></div>
                                </td>
                                <td>
                                    <span class="badge {{ $item->status_badge_class }} px-2 py-1">{{ $item->status_label }}</span>
                                    @if($item->nomor_tracking_siasn)
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">SIASN: {{ $item->nomor_tracking_siasn }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('pensiun.show', $item) }}" class="btn btn-outline-success">
                                            <i class="bi bi-eye-fill"></i> Detail
                                        </a>
                                        @can('verify', $item)
                                            <a href="{{ route('pensiun.review', $item) }}" class="btn btn-outline-primary">
                                                <i class="bi bi-layout-split"></i> Review
                                            </a>
                                        @endcan
                                    </div>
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
    $(document).ready(function () {
        $('#tabelPensiun').DataTable({
            language: {
                search: "Cari Pensiun:",
                lengthMenu: "Tampilkan _MENU_ baris",
                zeroRecords: "Belum ada pengajuan pensiun yang sesuai filter.",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ pengajuan",
                paginate: { first: "Awal", last: "Akhir", next: "&raquo;", previous: "&laquo;" }
            },
            pageLength: 10,
            order: [[0, 'desc']],
            columnDefs: [{ orderable: false, targets: [6] }]
        });
    });
</script>
@endpush
