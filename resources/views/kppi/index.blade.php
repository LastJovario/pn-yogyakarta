@extends('layouts.app')

@section('title', 'Monitoring & Pengajuan KPPI')

@section('content')
<div class="container-fluid p-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                <i class="bi bi-mortarboard-fill me-2 text-success"></i>Kenaikan Pangkat Penyesuaian Ijazah (KPPI)
            </h4>
            <p class="text-secondary mb-0 small">
                Layanan pengajuan, verifikasi berjenjang, dan pelacakan usul KPPI Pengadilan Negeri Yogyakarta (Perka BKN 33/2011 &amp; Perban BKN 4/2025).
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('kppi.create') }}" class="btn btn-pn-primary btn-sm shadow-sm">
                <i class="bi bi-plus-circle-fill me-1"></i> Cek Kelayakan &amp; Ajukan KPPI
            </a>
            @php
                /** @var \App\Models\User|null $authUser */
                $authUser = \Illuminate\Support\Facades\Auth::user();
            @endphp
            @if($authUser && $authUser->isKppiStaff())
                <a href="{{ route('kppi.approval.index') }}" class="btn btn-pn-gold btn-sm shadow-sm">
                    <i class="bi bi-patch-check-fill me-1"></i> Antrean &amp; Tracking
                </a>
                <a href="{{ route('kppi.monitoring.pdf', request()->query()) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
                </a>
                <a href="{{ route('kppi.monitoring.docx', request()->query()) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word
                </a>
                <a href="{{ route('kppi.monitoring.csv', request()->query()) }}" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Export Excel (CSV)
                </a>
            @endif
        </div>
    </div>

    <!-- Kartu Ringkasan KPI -->
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="card card-custom border-start border-4 border-success h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">Total Pengajuan KPPI</div>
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
                    <div class="small text-muted fw-semibold">PT Yogyakarta / MA / SK Terbit</div>
                    <div class="fs-3 fw-bold text-info">{{ $stats['eksternal_selesai'] }}</div>
                </div>
            </div>
        </div>
    </div>

    @if($myPegawai)
    <!-- Kartu Kelayakan Instan untuk Pegawai yang Terhubung -->
    <div class="card card-custom mb-3 border-success">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge badge-pn mb-1">Profil Kepegawaian Anda</span>
                <h6 class="fw-bold mb-1">{{ $myPegawai->nama_lengkap }} ({{ $myPegawai->golongan }} &mdash; {{ $myPegawai->kategori_jabatan_efektif }})</h6>
                <div class="small text-secondary">
                    Periode TMT terdekat (Perban BKN 4/2025 + buffer 14 hari):
                    <strong class="text-success">{{ $myTmtPreview['earliest_tmt_label'] ?? '-' }}</strong>
                    &bull; TMT Pangkat Terakhir: {{ $myPegawai->tmt_pangkat_terakhir?->format('d-m-Y') ?? 'Belum diisi' }}
                </div>
            </div>
            <a href="{{ route('kppi.create', ['pegawai_id' => $myPegawai->id]) }}" class="btn btn-sm btn-pn-primary">
                <i class="bi bi-search me-1"></i> Uji Kelayakan Ijazah Baru
            </a>
        </div>
    </div>
    @endif

    <!-- Filter 12 Periode Bulanan & Kategori Jabatan -->
    <div class="card card-custom mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('kppi.index') }}" class="row g-2 align-items-end">
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Periode Bulan TMT</label>
                    <select name="bulan_tmt" class="form-select form-select-sm">
                        <option value="">-- 12 Bulan --</option>
                        @foreach($bulanOptions as $num => $namaBulan)
                            <option value="{{ $num }}" {{ request('bulan_tmt') == $num ? 'selected' : '' }}>
                                1 {{ $namaBulan }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Tahun TMT</label>
                    <input type="number" name="tahun_tmt" class="form-control form-control-sm" value="{{ request('tahun_tmt') }}" placeholder="Contoh: {{ date('Y') }}" min="2024" max="2040">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Kategori Jabatan</label>
                    <select name="kategori_jabatan" class="form-select form-select-sm">
                        <option value="">-- Semua Kategori --</option>
                        @foreach($kategoriOptions as $key => $label)
                            <option value="{{ $key }}" {{ request('kategori_jabatan') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-secondary mb-1">Status Pengajuan</label>
                    <select name="status_pengajuan" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        @foreach($statusOptions as $key => $label)
                            <option value="{{ $key }}" {{ request('status_pengajuan') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-success w-100">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    <a href="{{ route('kppi.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Pengajuan -->
    <div class="card card-custom">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="tabelKppi" class="table table-hover align-middle w-100" style="font-size: 0.87rem;">
                    <thead class="table-light">
                        <tr>
                            <th>No. Registrasi</th>
                            <th>Pegawai &amp; Kategori</th>
                            <th>Usulan Pangkat / Ijazah</th>
                            <th>Periode TMT</th>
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
                                    <div>
                                        <span class="badge bg-secondary">{{ $item->golongan_asal }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-success"></i>
                                        <span class="badge bg-success">{{ $item->golongan_tujuan }}</span>
                                    </div>
                                    <div class="small fw-semibold mt-1">{{ $item->jenjang_label }} &mdash; {{ $item->program_studi }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        {{ $item->wajib_upkp ? 'Wajib STL UPKP' : 'Bebas STL UPKP' }}
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $item->periode_tmt_usulan?->format('d-m-Y') }}</span>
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
                                        <a href="{{ route('kppi.show', $item) }}" class="btn btn-outline-success" title="Detail &amp; Upload Berkas">
                                            <i class="bi bi-eye-fill"></i> Detail
                                        </a>
                                        @can('verify', $item)
                                            <a href="{{ route('kppi.review', $item) }}" class="btn btn-outline-primary" title="Split-Screen Verifikasi Operator">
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
        $('#tabelKppi').DataTable({
            language: {
                search: "Cari Pengajuan:",
                lengthMenu: "Tampilkan _MENU_ baris",
                zeroRecords: "Belum ada pengajuan KPPI yang sesuai filter.",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ pengajuan",
                infoEmpty: "Menampilkan 0 pengajuan",
                paginate: { first: "Awal", last: "Akhir", next: "&raquo;", previous: "&laquo;" }
            },
            pageLength: 10,
            order: [[0, 'desc']],
            columnDefs: [{ orderable: false, targets: [6] }]
        });
    });
</script>
@endpush
