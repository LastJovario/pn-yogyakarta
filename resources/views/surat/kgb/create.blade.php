@extends('layouts.app')

@section('title', 'Pembuatan Surat Kenaikan Gaji Berkala (KGB)')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Generator Surat Kenaikan Gaji Berkala (KGB)</h4>
            <p class="text-secondary mb-0 small">
                Otomasi pembuatan Surat Pemberitahuan KGB dengan kalkulasi otomatis Gaji Baru & MKG berdasarkan PP No. 5 Tahun 2024.
            </p>
        </div>
        <a href="{{ route('arsip.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-archive me-1"></i> Buka Arsip Surat
        </a>
    </div>

    <form id="formKgb" method="POST" action="{{ route('surat.kgb.pdf') }}">
        @csrf
        <div class="row g-3">
            <!-- 1. Pemilihan Pegawai & Preview Kalkulasi -->
            <div class="col-12">
                <div class="card card-custom border-start border-4" style="border-left-color: var(--pn-primary) !important;">
                    <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                        <div><i class="bi bi-person-check-fill me-2 text-success"></i> 1. Pilih Pegawai Penerima KGB</div>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success">Autocomplete & Auto-Calculated</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-7">
                                <label for="selectPegawai" class="form-label small fw-semibold">Pilih Pegawai (Cari Nama atau NIP) <span class="text-danger">*</span></label>
                                <select class="form-select select2-pegawai" id="selectPegawai" name="pegawai_id" required>
                                    <option value="">-- Ketik NIP atau Nama Pegawai --</option>
                                    @foreach($pegawaiList as $p)
                                        <option value="{{ $p->id }}" {{ (isset($selectedPegawai) && $selectedPegawai->id == $p->id) ? 'selected' : '' }}>
                                            {{ $p->nama_lengkap }} (NIP. {{ $p->nip_formatted }}) - Gol. {{ $p->golongan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <div id="kalkulasiBanner" class="p-2 rounded bg-light border text-center d-none">
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">ESTIMASI KENAIKAN GAJI BERKALA</small>
                                    <div class="d-flex justify-content-around align-items-center mt-1">
                                        <div>
                                            <small class="text-secondary d-block" style="font-size: 0.72rem;">Gaji Lama</small>
                                            <span id="labelGajiLama" class="fw-bold text-muted small">-</span>
                                        </div>
                                        <i class="bi bi-arrow-right-circle-fill text-success fs-5"></i>
                                        <div>
                                            <small class="text-success d-block fw-semibold" style="font-size: 0.72rem;">Gaji Baru (PP 5/2024)</small>
                                            <span id="labelGajiBaru" class="fw-bold text-success fs-6">-</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Data Gaji Pokok & Masa Kerja (Lama vs Baru) -->
            <div class="col-lg-6">
                <div class="card card-custom h-100">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-clock-history me-2 text-secondary"></i> 2. Rincian Dasar SK Terakhir (Lama)
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Pangkat / Golongan</label>
                                <input type="text" class="form-control form-control-sm bg-light" id="infoPangkatGol" readonly placeholder="-">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Jabatan</label>
                                <input type="text" class="form-control form-control-sm bg-light" id="infoJabatan" readonly placeholder="-">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="gaji_pokok_lama" class="form-label small fw-semibold">Gaji Pokok Lama (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="100" class="form-control form-control-sm" id="gaji_pokok_lama" name="gaji_pokok_lama" value="{{ old('gaji_pokok_lama', $selectedPegawai->gaji_pokok_terakhir ?? '') }}" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="mkg_lama_tahun" class="form-label small fw-semibold">Masa Kerja Golongan (Th) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-sm" id="mkg_lama_tahun" name="mkg_lama_tahun" value="{{ old('mkg_lama_tahun', $selectedPegawai->mkg_tahun_terakhir ?? 0) }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="mkg_lama_bulan" class="form-label small fw-semibold">Masa Kerja Golongan (Bln) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-sm" id="mkg_lama_bulan" name="mkg_lama_bulan" value="{{ old('mkg_lama_bulan', $selectedPegawai->mkg_bulan_terakhir ?? 0) }}" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="tmt_kgb_lama" class="form-label small fw-semibold">TMT KGB Lama</label>
                                <input type="date" class="form-control form-control-sm" id="tmt_kgb_lama" name="tmt_kgb_lama" value="{{ old('tmt_kgb_lama', $selectedPegawai?->tmt_kgb_terakhir?->format('Y-m-d') ?? '') }}">
                            </div>
                            <div class="col-sm-6">
                                <label for="tanggal_sk_lama" class="form-label small fw-semibold">Tanggal SK Terakhir</label>
                                <input type="date" class="form-control form-control-sm" id="tanggal_sk_lama" name="tanggal_sk_lama" value="{{ old('tanggal_sk_lama', $selectedPegawai?->tanggal_sk_terakhir?->format('Y-m-d') ?? '') }}">
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="nomor_sk_lama" class="form-label small fw-semibold">Nomor SK Terakhir</label>
                                <input type="text" class="form-control form-control-sm" id="nomor_sk_lama" name="nomor_sk_lama" value="{{ old('nomor_sk_lama', $selectedPegawai->nomor_sk_terakhir ?? '') }}" placeholder="W12-U1/.../KP.04.2/...">
                            </div>
                            <div class="col-sm-6">
                                <label for="pejabat_sk_lama" class="form-label small fw-semibold">Pejabat SK Terakhir</label>
                                <input type="text" class="form-control form-control-sm" id="pejabat_sk_lama" name="pejabat_sk_lama" value="{{ old('pejabat_sk_lama', $selectedPegawai->pejabat_sk_terakhir ?? 'Ketua Pengadilan Negeri Yogyakarta') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Rincian KGB Baru yang Diberikan -->
            <div class="col-lg-6">
                <div class="card card-custom h-100 border-start border-4" style="border-left-color: var(--pn-gold) !important;">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-stars me-2 text-warning"></i> 3. Hak Kenaikan Gaji Berkala Baru (PP 5/2024)
                    </div>
                    <div class="card-body p-3">
                        <div class="alert alert-success py-2 px-3 small mb-3">
                            <i class="bi bi-check-circle-fill me-1"></i> Masa kerja otomatis ditambah <strong>2 Tahun</strong> dan besaran gaji dihitung dari acuan resmi PP No. 5 Tahun 2024.
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="mkg_baru_tahun" class="form-label small fw-semibold">Masa Kerja Baru (Tahun) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-sm fw-bold" id="mkg_baru_tahun" name="mkg_baru_tahun" value="{{ old('mkg_baru_tahun') }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="mkg_baru_bulan" class="form-label small fw-semibold">Masa Kerja Baru (Bulan) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-sm" id="mkg_baru_bulan" name="mkg_baru_bulan" value="{{ old('mkg_baru_bulan', 0) }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="gaji_pokok_baru" class="form-label small fw-semibold">Gaji Pokok Baru (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-success text-white fw-bold">Rp</span>
                                <input type="number" step="100" class="form-control form-control-sm fw-bold text-success" id="gaji_pokok_baru" name="gaji_pokok_baru" value="{{ old('gaji_pokok_baru') }}" required>
                                <button type="button" id="btnRecalculateGaji" class="btn btn-outline-success" title="Hitung ulang gaji sesuai MKG baru">
                                    <i class="bi bi-arrow-repeat"></i> Hitung Ulang
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="tmt_kgb_baru" class="form-label small fw-semibold">Terhitung Mulai Tanggal (TMT Baru) <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm fw-bold" id="tmt_kgb_baru" name="tmt_kgb_baru" value="{{ old('tmt_kgb_baru') }}" required>
                            <small class="text-muted" style="font-size: 0.72rem;">Otomatis 2 tahun setelah TMT KGB lama.</small>
                        </div>

                        <div class="p-2 bg-light rounded border small">
                            <span class="text-muted d-block">Dasar Hukum:</span>
                            <span class="fw-semibold text-dark">Peraturan Pemerintah Republik Indonesia Nomor 5 Tahun 2024</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Format Administrasi Surat & Penandatangan -->
            <div class="col-12">
                <div class="card card-custom">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-pen-fill me-2 text-primary"></i> 4. Administrasi Persuratan & Pejabat Penandatangan
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label for="nomor_surat" class="form-label small fw-semibold">Nomor Surat Resmi <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm font-monospace" id="nomor_surat" name="nomor_surat" value="{{ old('nomor_surat', $defaultNomorSurat) }}" required>
                                <small class="text-muted" style="font-size: 0.72rem;">Format standar PN Yogyakarta: W12-U1/[Nomor]/KP.04.2/[Bulan Romawi]/[Tahun]</small>
                            </div>
                            <div class="col-md-3">
                                <label for="tanggal_surat" class="form-label small fw-semibold">Tanggal Surat <span class="text-danger">*</span></label>
                                <input type="date" class="form-control form-control-sm" id="tanggal_surat" name="tanggal_surat" value="{{ old('tanggal_surat', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label for="lampiran" class="form-label small fw-semibold">Lampiran</label>
                                <input type="text" class="form-control form-control-sm" id="lampiran" name="lampiran" value="{{ old('lampiran', '-') }}">
                            </div>

                            <!-- Penandatangan -->
                            <div class="col-md-4">
                                <label for="pejabat_tipe" class="form-label small fw-semibold">Format Penandatangan <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="pejabat_tipe" name="pejabat_tipe" required>
                                    <option value="ketua" selected>Ketua Pengadilan Negeri</option>
                                    <option value="sekretaris">a.n. Ketua - Sekretaris</option>
                                    <option value="custom">Pejabat Lainnya (Kustom)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="nama_pejabat" class="form-label small fw-semibold">Nama Pejabat <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="nama_pejabat" name="nama_pejabat" value="{{ old('nama_pejabat', $ketua->nama_lengkap ?? 'Dr. H. Bambang Pramono, S.H., M.Hum.') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label for="nip_pejabat" class="form-label small fw-semibold">NIP Pejabat <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="nip_pejabat" name="nip_pejabat" value="{{ old('nip_pejabat', $ketua->nip_formatted ?? '19680512 199303 1 002') }}" required>
                            </div>
                            <input type="hidden" id="jabatan_pejabat" name="jabatan_pejabat" value="Ketua Pengadilan Negeri Yogyakarta">

                            <!-- Tembusan -->
                            <div class="col-12">
                                <label for="tembusan" class="form-label small fw-semibold">Tembusan Surat (Daftar Penerima Tembusan)</label>
                                <textarea class="form-control form-control-sm" id="tembusan" name="tembusan" rows="4">{{ old('tembusan', "1. Sekretaris Mahkamah Agung RI di Jakarta\n2. Direktur Jenderal Badan Peradilan Umum MA-RI di Jakarta\n3. Kepala Kantor Regional I BKN di Yogyakarta\n4. Kepala Kantor Pelayanan Perbendaharaan Negara (KPPN) Yogyakarta\n5. Bendahara Pengeluaran PN Yogyakarta\n6. Pegawai yang bersangkutan\n7. Pertinggal/Arsip") }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi Ekspor -->
            <div class="col-12 text-end mb-4">
                <hr class="my-3">
                <button type="submit" id="btnDocx" formaction="{{ route('surat.kgb.docx') }}" formtarget="_self" class="btn btn-outline-primary px-3 me-2">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh DOCX (Word)
                </button>
                <button type="submit" id="btnPdf" formaction="{{ route('surat.kgb.pdf') }}" formtarget="_self" class="btn btn-pn-primary px-4 shadow-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Terbitkan & Unduh PDF
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    let currentPegawaiGolongan = '';

    const pegawaiDetailUrlTemplate = "{{ route('pegawai.api.detail', ['id' => '__PEGAWAI_ID__']) }}";

    const ketuaData = {
        nama: "{{ $ketua->nama_lengkap ?? 'Dr. H. Bambang Pramono, S.H., M.Hum.' }}",
        nip: "{{ $ketua->nip_formatted ?? '19680512 199303 1 002' }}",
        jabatan: "Ketua Pengadilan Negeri Yogyakarta"
    };

    const sekretarisData = {
        nama: "{{ $sekretaris->nama_lengkap ?? 'Agus Sudaryanto, S.E., M.Si.' }}",
        nip: "{{ $sekretaris->nip_formatted ?? '19760714 200112 1 002' }}",
        jabatan: "Sekretaris"
    };

    $(document).ready(function() {
        // Inisialisasi Select2 untuk pencarian pegawai
        $('.select2-pegawai').select2({
            theme: 'bootstrap-5',
            placeholder: '-- Ketik NIP atau Nama Pegawai --',
            allowClear: true,
            width: '100%'
        });

        // Event saat pegawai dipilih
        $('#selectPegawai').on('change', function() {
            const pegawaiId = $(this).val();
            if (!pegawaiId) {
                $('#kalkulasiBanner').addClass('d-none');
                return;
            }

            // Panggil API Detail untuk data otomatis dan kalkulasi
            $.ajax({
                url: pegawaiDetailUrlTemplate.replace('__PEGAWAI_ID__', encodeURIComponent(pegawaiId)),
                type: 'GET',
                beforeSend: function() {
                    Swal.showLoading();
                },
                success: function(res) {
                    Swal.close();
                    if (res.status === 'success') {
                        const p = res.pegawai;
                        const kgb = res.kalkulasi_kgb;

                        currentPegawaiGolongan = p.golongan;

                        // Set info lama
                        $('#infoPangkatGol').val(`${p.pangkat} (${p.golongan})`);
                        $('#infoJabatan').val(p.jabatan);
                        $('#gaji_pokok_lama').val(p.gaji_pokok_terakhir);
                        $('#mkg_lama_tahun').val(p.mkg_tahun_terakhir);
                        $('#mkg_lama_bulan').val(p.mkg_bulan_terakhir);
                        if (p.tmt_kgb_terakhir) {
                            $('#tmt_kgb_lama').val(p.tmt_kgb_terakhir.substring(0, 10));
                        }
                        if (p.tanggal_sk_terakhir) {
                            $('#tanggal_sk_lama').val(p.tanggal_sk_terakhir.substring(0, 10));
                        }
                        $('#nomor_sk_lama').val(p.nomor_sk_terakhir || '');
                        $('#pejabat_sk_lama').val(p.pejabat_sk_terakhir || 'Ketua Pengadilan Negeri Yogyakarta');

                        // Set kalkulasi baru
                        $('#mkg_baru_tahun').val(kgb.mkg_baru_tahun);
                        $('#mkg_baru_bulan').val(kgb.mkg_baru_bulan);
                        $('#gaji_pokok_baru').val(kgb.gaji_pokok_baru);
                        if (kgb.tmt_kgb_baru) {
                            $('#tmt_kgb_baru').val(kgb.tmt_kgb_baru);
                        }

                        // Tampilkan banner perbandingan
                        $('#kalkulasiBanner').removeClass('d-none');
                        $('#labelGajiLama').text('Rp ' + Number(p.gaji_pokok_terakhir).toLocaleString('id-ID'));
                        $('#labelGajiBaru').text(kgb.gaji_pokok_baru_formatted);
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Gagal memuat detail data pegawai.', 'error');
                }
            });
        });

        // Trigger change jika sudah terpilih dari query param
        if ($('#selectPegawai').val()) {
            $('#selectPegawai').trigger('change');
        }

        // Pergantian tipe penandatangan
        $('#pejabat_tipe').on('change', function() {
            const tipe = $(this).val();
            if (tipe === 'ketua') {
                $('#nama_pejabat').val(ketuaData.nama);
                $('#nip_pejabat').val(ketuaData.nip);
                $('#jabatan_pejabat').val(ketuaData.jabatan);
            } else if (tipe === 'sekretaris') {
                $('#nama_pejabat').val(sekretarisData.nama);
                $('#nip_pejabat').val(sekretarisData.nip);
                $('#jabatan_pejabat').val(sekretarisData.jabatan);
            }
        });

        // Hitung ulang gaji baru bila MKG Baru diubah manual
        $('#btnRecalculateGaji').on('click', function() {
            const mkg = $('#mkg_baru_tahun').val();
            if (!currentPegawaiGolongan) {
                Swal.fire('Pemberitahuan', 'Silakan pilih pegawai terlebih dahulu.', 'info');
                return;
            }

            $.ajax({
                url: "{{ route('gaji.simulasi') }}",
                type: "GET",
                data: { golongan: currentPegawaiGolongan, mkg: mkg },
                success: function(res) {
                    if (res.status === 'success') {
                        $('#gaji_pokok_baru').val(res.data.gaji_pokok);
                        $('#labelGajiBaru').text(res.data.gaji_pokok_formatted);
                        Swal.fire({
                            icon: 'success',
                            title: 'Gaji Baru Disesuaikan',
                            text: `${res.data.gaji_pokok_formatted} (${res.data.dasar_hukum})`,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                }
            });
        });

        // Ekspor DOCX/PDF ditangani langsung via atribut HTML5 formaction agar validasi berjalan & bebas race condition
    });
</script>
@endpush
