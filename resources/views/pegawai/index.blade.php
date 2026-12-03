@extends('layouts.app')

@section('title', 'Administrasi Pegawai')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Administrasi Pegawai</h4>
            <p class="text-secondary mb-0 small">
                Kelola master data pegawai PNS Pengadilan Negeri Yogyakarta Kelas I A Khusus.
            </p>
        </div>
        <a href="{{ route('pegawai.create') }}" class="btn btn-pn-primary shadow-sm">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Pegawai
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card card-custom mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('pegawai.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Filter Golongan</label>
                    <select name="golongan" class="form-select form-select-sm">
                        <option value="">-- Semua Golongan --</option>
                        @foreach($daftarGolongan as $gol)
                            <option value="{{ $gol }}" {{ request('golongan') == $gol ? 'selected' : '' }}>Golongan {{ $gol }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Filter Unit Kerja</label>
                    <select name="unit_kerja" class="form-select form-select-sm">
                        <option value="">-- Semua Unit Kerja --</option>
                        @foreach($daftarUnitKerja as $unit)
                            <option value="{{ $unit }}" {{ request('unit_kerja') == $unit ? 'selected' : '' }}>{{ $unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Status Keaktifan</label>
                    <select name="status_aktif" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        <option value="1" {{ request('status_aktif') === '1' ? 'selected' : '' }}>Aktif Saja</option>
                        <option value="0" {{ request('status_aktif') === '0' ? 'selected' : '' }}>Non-Aktif</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-success w-100">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    <a href="{{ route('pegawai.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Pegawai -->
    <div class="card card-custom">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="tabelPegawai" class="table table-hover align-middle w-100" style="font-size: 0.88rem;">
                    <thead class="table-light">
                        <tr>
                            <th width="4%">No</th>
                            <th width="22%">NIP & Nama Pegawai</th>
                            <th width="14%">Pangkat / Gol.</th>
                            <th width="20%">Jabatan</th>
                            <th width="18%">Unit Kerja</th>
                            <th width="10%">Gaji Pokok</th>
                            <th width="12%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pegawaiList as $index => $pegawai)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <a href="{{ route('pegawai.show', $pegawai->id) }}" class="fw-bold text-decoration-none" style="color: var(--pn-primary);">
                                    {{ $pegawai->nama_lengkap }}
                                </a>
                                <div class="text-muted small">NIP. {{ $pegawai->nip_formatted }}</div>
                            </td>
                            <td>
                                <span class="badge bg-success bg-opacity-10 text-success fw-bold border border-success border-opacity-25 px-2">
                                    {{ $pegawai->golongan }}
                                </span>
                                <div class="small text-secondary">{{ $pegawai->pangkat }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $pegawai->jabatan }}</div>
                                <small class="text-muted">MKG: {{ $pegawai->mkg_tahun_terakhir }} Th {{ $pegawai->mkg_bulan_terakhir }} Bln</small>
                            </td>
                            <td>
                                <div class="text-secondary small">{{ $pegawai->unit_kerja }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $pegawai->gaji_pokok_formatted }}</div>
                                @if($pegawai->tmt_kgb_terakhir)
                                    <small class="text-muted" style="font-size: 0.72rem;">TMT: {{ $pegawai->tmt_kgb_terakhir->format('d/m/Y') }}</small>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route('surat.kgb.create', ['pegawai_id' => $pegawai->id]) }}" class="btn btn-outline-success" title="Buat KGB">
                                        <i class="bi bi-file-earmark-ruled"></i>
                                    </a>
                                    <a href="{{ route('pegawai.show', $pegawai->id) }}" class="btn btn-outline-info" title="Lihat Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('pegawai.edit', $pegawai->id) }}" class="btn btn-outline-primary" title="Edit Data">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger" title="Hapus Data" onclick="confirmDelete('delete-form-{{ $pegawai->id }}', '{{ addslashes($pegawai->nama_lengkap) }}')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <form id="delete-form-{{ $pegawai->id }}" action="{{ route('pegawai.destroy', $pegawai->id) }}" method="POST" class="d-none">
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
        $('#tabelPegawai').DataTable({
            language: {
                search: "Cari Pegawai:",
                lengthMenu: "Tampilkan _MENU_ data per halaman",
                zeroRecords: "Data pegawai tidak ditemukan",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ pegawai",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 pegawai",
                infoFiltered: "(disaring dari total _MAX_ pegawai)",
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

