@extends('layouts.app')

@section('title', 'Tabel Acuan Gaji PNS PP No. 5 Tahun 2024')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Acuan Gaji Pokok PNS (PP No. 5 Tahun 2024)</h4>
            <p class="text-secondary mb-0 small">
                Tabel master referensi tarif gaji pokok PNS Republik Indonesia sesuai Peraturan Pemerintah Nomor 5 Tahun 2024.
            </p>
        </div>
        <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2">
            <i class="bi bi-shield-check me-1"></i> Standar Resmi Mahkamah Agung
        </span>
    </div>

    <!-- Simulator Lookup Card -->
    <div class="card card-custom mb-3 border-start border-4" style="border-left-color: var(--pn-gold) !important;">
        <div class="card-body p-3">
            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-calculator me-1 text-warning"></i> Kalkulator Cepat Gaji PNS</h6>
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Pilih Golongan Ruang</label>
                    <select id="simGolongan" class="form-select form-select-sm">
                        <option value="">-- Pilih Golongan --</option>
                        @foreach($daftarGolongan as $gol)
                            <option value="{{ $gol }}">Golongan {{ $gol }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Masa Kerja Golongan (Tahun)</label>
                    <input type="number" id="simMkg" class="form-control form-control-sm" placeholder="Contoh: 4" min="0" max="33" value="0">
                </div>
                <div class="col-md-4">
                    <button type="button" id="btnHitungSim" class="btn btn-sm btn-pn-primary w-100">
                        <i class="bi bi-search me-1"></i> Cek Nilai Gaji Pokok
                    </button>
                </div>
            </div>
            <div id="simHasil" class="mt-3 p-2 bg-light rounded border d-none">
                <span class="small text-muted">Hasil Lookup:</span>
                <span id="simHasilText" class="fw-bold text-success fs-6 ms-2"></span>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card card-custom mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('gaji.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary mb-1">Filter Berdasarkan Golongan</label>
                    <select name="golongan" class="form-select form-select-sm">
                        <option value="">-- Tampilkan Semua Golongan --</option>
                        @foreach($daftarGolongan as $gol)
                            <option value="{{ $gol }}" {{ request('golongan') == $gol ? 'selected' : '' }}>Golongan {{ $gol }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Filter MKG (Tahun)</label>
                    <input type="number" name="mkg" class="form-control form-control-sm" value="{{ request('mkg') }}" placeholder="Masa Kerja (0 - 33)">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-success w-100">
                        <i class="bi bi-funnel"></i> Terapkan Filter
                    </button>
                    <a href="{{ route('gaji.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Master Gaji -->
    <div class="card card-custom">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="tabelGaji" class="table table-hover table-striped align-middle w-100" style="font-size: 0.88rem;">
                    <thead class="table-light">
                        <tr>
                            <th width="8%">No</th>
                            <th width="20%">Golongan Ruang</th>
                            <th width="24%">Masa Kerja Golongan (MKG)</th>
                            <th width="28%">Gaji Pokok (Rupiah)</th>
                            <th width="20%">Dasar Regulasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($gajiList as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <span class="badge bg-success bg-opacity-10 text-success fw-bold border border-success border-opacity-25 px-3 py-1">
                                    {{ $item->golongan }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $item->mkg }} Tahun</span>
                            </td>
                            <td>
                                <div class="fw-bold text-success fs-6">{{ $item->gaji_formatted }}</div>
                            </td>
                            <td>
                                <small class="text-secondary">{{ $item->dasar_hukum }}</small>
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
        $('#tabelGaji').DataTable({
            language: {
                search: "Cari Data Gaji:",
                lengthMenu: "Tampilkan _MENU_ baris",
                zeroRecords: "Data gaji tidak ditemukan",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data acuan",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(disaring dari _MAX_ data)",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "&raquo;",
                    previous: "&laquo;"
                }
            },
            pageLength: 20,
            responsive: true
        });

        $('#btnHitungSim').on('click', function() {
            const gol = $('#simGolongan').val();
            const mkg = $('#simMkg').val();

            if (!gol) {
                Swal.fire('Perhatian', 'Silakan pilih Golongan terlebih dahulu.', 'warning');
                return;
            }

            $.ajax({
                url: "{{ route('gaji.simulasi') }}",
                type: "GET",
                data: { golongan: gol, mkg: mkg },
                success: function(res) {
                    if (res.status === 'success') {
                        $('#simHasil').removeClass('d-none');
                        $('#simHasilText').text(`Golongan ${res.data.golongan}, MKG ${res.data.mkg} Tahun = ${res.data.gaji_pokok_formatted} (${res.data.dasar_hukum})`);
                    }
                },
                error: function() {
                    Swal.fire('Gagal', 'Data gaji untuk kombinasi tersebut tidak ditemukan.', 'error');
                }
            });
        });
    });
</script>
@endpush

