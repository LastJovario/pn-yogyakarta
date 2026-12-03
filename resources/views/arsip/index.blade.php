@extends('layouts.app')

@section('title', 'Arsip & Riwayat Surat')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Arsip Dokumen Surat Kedinasan</h4>
            <p class="text-secondary mb-0 small">
                Penyimpanan digital riwayat surat resmi (KGB, Surat Tugas, Kenaikan Pangkat) yang telah diterbitkan.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('surat.kgb.create') }}" class="btn btn-pn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Buat KGB Baru
            </a>
            <a href="{{ route('surat.tugas.create') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-briefcase me-1"></i> Surat Tugas Baru
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card card-custom mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('arsip.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Filter Jenis Surat</label>
                    <select name="jenis_surat" class="form-select form-select-sm">
                        <option value="">-- Semua Jenis Surat --</option>
                        <option value="KGB" {{ request('jenis_surat') == 'KGB' ? 'selected' : '' }}>Kenaikan Gaji Berkala (KGB)</option>
                        <option value="SURAT_TUGAS" {{ request('jenis_surat') == 'SURAT_TUGAS' ? 'selected' : '' }}>Surat Tugas</option>
                        <option value="KENAIKAN_PANGKAT" {{ request('jenis_surat') == 'KENAIKAN_PANGKAT' ? 'selected' : '' }}>Usulan Kenaikan Pangkat (KPPI)</option>
                        <option value="PENSIUN" {{ request('jenis_surat') == 'PENSIUN' ? 'selected' : '' }}>Berkas Pensiun PNS</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Filter Tahun</label>
                    <select name="tahun" class="form-select form-select-sm">
                        <option value="">-- Semua Tahun --</option>
                        @foreach($daftarTahun as $th)
                            <option value="{{ $th }}" {{ request('tahun') == $th ? 'selected' : '' }}>Tahun {{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-success w-100">
                        <i class="bi bi-funnel"></i> Terapkan
                    </button>
                    <a href="{{ route('arsip.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Arsip -->
    <div class="card card-custom">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="tabelArsip" class="table table-hover align-middle w-100" style="font-size: 0.88rem;">
                    <thead class="table-light">
                        <tr>
                            <th width="4%">No</th>
                            <th width="14%">Jenis Surat</th>
                            <th width="22%">Nomor Surat</th>
                            <th width="24%">Pegawai / Perihal</th>
                            <th width="12%">Tanggal Surat</th>
                            <th width="12%">Diterbitkan Oleh</th>
                            <th width="12%" class="text-center">Unduh / Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($arsipList as $index => $arsip)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <span class="badge {{ $arsip->badge_class }} px-2 py-1">
                                    {{ $arsip->jenis_surat_label }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold font-monospace text-dark">{{ $arsip->nomor_surat }}</span>
                            </td>
                            <td>
                                @if($arsip->pegawai)
                                    <a href="{{ route('pegawai.show', $arsip->pegawai->id) }}" class="fw-semibold text-decoration-none text-success">
                                        {{ $arsip->nama_pegawai_terkait }}
                                    </a>
                                @else
                                    <div class="fw-semibold text-dark">{{ $arsip->nama_pegawai_terkait }}</div>
                                @endif
                                <div class="text-muted small text-truncate" style="max-width: 260px;" title="{{ $arsip->perihal }}">
                                    {{ $arsip->perihal }}
                                </div>
                            </td>
                            <td>
                                {{ $arsip->tanggal_surat ? $arsip->tanggal_surat->format('d/m/Y') : '-' }}
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $arsip->created_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <small class="text-secondary">{{ $arsip->user->name ?? 'Sistem' }}</small>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    @if($arsip->file_path_pdf)
                                        <a href="{{ route('arsip.download.pdf', $arsip->id) }}" class="btn btn-outline-danger" title="Unduh Berkas PDF">
                                            <i class="bi bi-file-earmark-pdf-fill"></i> PDF
                                        </a>
                                    @endif
                                    @if($arsip->file_path_docx)
                                        <a href="{{ route('arsip.download.docx', $arsip->id) }}" class="btn btn-outline-primary" title="Unduh Berkas Word (DOCX)">
                                            <i class="bi bi-file-earmark-word-fill"></i> DOCX
                                        </a>
                                    @endif
                                    <button type="button" class="btn btn-outline-danger" title="Hapus Catatan Arsip" onclick="confirmDelete('delete-arsip-{{ $arsip->id }}', 'Surat No. {{ addslashes($arsip->nomor_surat) }}')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <form id="delete-arsip-{{ $arsip->id }}" action="{{ route('arsip.destroy', $arsip->id) }}" method="POST" class="d-none">
                                    @csrf
                                    @method('DELETE')
                                </form>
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
        $('#tabelArsip').DataTable({
            language: {
                search: "Cari Arsip:",
                lengthMenu: "Tampilkan _MENU_ baris",
                zeroRecords: "Arsip surat tidak ditemukan",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ berkas",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 berkas",
                infoFiltered: "(disaring dari _MAX_ total berkas)",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "&raquo;",
                    previous: "&laquo;"
                }
            },
            pageLength: 10,
            responsive: true,
            columnDefs: [
                { orderable: false, targets: [6] }
            ]
        });
    });
</script>
@endpush

