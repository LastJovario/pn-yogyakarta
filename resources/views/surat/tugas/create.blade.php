@extends('layouts.app')

@section('title', 'Pembuatan Surat Tugas Kedinasan')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Generator Surat Tugas Kedinasan</h4>
            <p class="text-secondary mb-0 small">
                Pembuatan Surat Tugas resmi Pengadilan Negeri Yogyakarta sesuai format baku (Konsiderans Menimbang, Dasar Hukum, Tabel Penugasan, Untuk, Moda & Pada).
            </p>
        </div>
        <a href="{{ route('arsip.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-archive me-1"></i> Buka Arsip Surat
        </a>
    </div>

    <form id="formSuratTugas" method="POST" action="{{ route('surat.tugas.pdf') }}">
        @csrf
        <div class="row g-3">
            <!-- 1. Pegawai yang Ditugaskan -->
            <div class="col-12">
                <div class="card card-custom border-start border-4" style="border-left-color: var(--pn-primary) !important;">
                    <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                        <div><i class="bi bi-people-fill me-2 text-primary"></i> 1. Pegawai yang Ditugaskan (Kepada)</div>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">Bisa Pilih Lebih Dari 1 Pegawai</span>
                    </div>
                    <div class="card-body p-3">
                        <label for="pegawai_ids" class="form-label small fw-semibold">Pilih Pegawai (Cari Nama atau NIP) <span class="text-danger">*</span></label>
                        <select class="form-select select2-multiple" id="pegawai_ids" name="pegawai_ids[]" multiple="multiple" required>
                            @foreach($pegawaiList as $p)
                                <option value="{{ $p->id }}" {{ $loop->first ? 'selected' : '' }}>
                                    {{ $p->nama_lengkap }} (NIP. {{ $p->nip_formatted }}) - {{ $p->jabatan }} [Gol. {{ $p->golongan ?? '-' }}]
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted" style="font-size: 0.72rem;">Pegawai yang dipilih akan otomatis disusun ke dalam tabel Surat Tugas (No, Nama & NIP, Jabatan & Satuan Kerja, Golongan).</small>
                    </div>
                </div>
            </div>

            <!-- 2. Konsiderans: Menimbang & Dasar Hukum -->
            <div class="col-lg-6">
                <div class="card card-custom h-100">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-journal-text me-2 text-secondary"></i> 2. Konsiderans Surat (Menimbang & Dasar Hukum)
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-3">
                            <label for="menimbang_a" class="form-label small fw-semibold">Menimbang Poin (a) <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm" id="menimbang_a" name="menimbang_a" rows="3" required placeholder="bahwa dalam rangka menindaklanjuti...">{{ old('menimbang_a', $sampleData['menimbang_a']) }}</textarea>
                            <small class="text-muted" style="font-size: 0.72rem;">Uraian latar belakang penugasan atau surat undangan rujukan.</small>
                        </div>

                        <div class="mb-3">
                            <label for="menimbang_b" class="form-label small fw-semibold">Menimbang Poin (b) <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm" id="menimbang_b" name="menimbang_b" rows="2" required>{{ old('menimbang_b', $sampleData['menimbang_b']) }}</textarea>
                            <small class="text-muted" style="font-size: 0.72rem;">Klausul kecakapan pegawai yang ditugaskan.</small>
                        </div>

                        <div class="mb-2">
                            <label for="dasar_hukum" class="form-label small fw-semibold">Dasar Hukum <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm" id="dasar_hukum" name="dasar_hukum" rows="3" required placeholder="Surat dari Kepala Dinas / SK Ketua Pengadilan...">{{ old('dasar_hukum', $sampleData['dasar_hukum']) }}</textarea>
                            <small class="text-muted" style="font-size: 0.72rem;">Surat rujukan, DIPA, atau peraturan yang mendasari penugasan.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Rincian Penugasan (Untuk, Moda & Pada) -->
            <div class="col-lg-6">
                <div class="card card-custom h-100 border-start border-4" style="border-left-color: var(--pn-gold) !important;">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-pin-map-fill me-2 text-warning"></i> 3. Isi Penugasan (Untuk, Moda & Pada)
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-3">
                            <label for="maksud_tugas" class="form-label small fw-semibold">Maksud Penugasan (Untuk) <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm fw-semibold" id="maksud_tugas" name="maksud_tugas" rows="3" required placeholder="Contoh: Mewakili Ketua Pengadilan Negeri Yogyakarta untuk hadir pada acara...">{{ old('maksud_tugas', $sampleData['maksud_tugas']) }}</textarea>
                        </div>

                        <!-- Moda Pelaksanaan Tugas -->
                        <div class="p-2 mb-3 bg-light rounded border border-warning">
                            <label for="moda_pelaksanaan_tugas" class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-diagram-3-fill me-1 text-warning"></i> Moda Pelaksanaan Tugas <span class="text-danger">*</span>
                            </label>
                            <select class="form-select form-select-sm fw-semibold" id="moda_pelaksanaan_tugas" name="moda_pelaksanaan_tugas" required>
                                <option value="offline" @selected(old('moda_pelaksanaan_tugas', $sampleData['moda_pelaksanaan_tugas']) === 'offline')>Offline Saja</option>
                                <option value="online" @selected(old('moda_pelaksanaan_tugas', $sampleData['moda_pelaksanaan_tugas']) === 'online')>Online Saja</option>
                                <option value="hybrid" @selected(old('moda_pelaksanaan_tugas', $sampleData['moda_pelaksanaan_tugas']) === 'hybrid')>Offline + Online (Hybrid)</option>
                            </select>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Jika memilih <strong>Hybrid</strong>, form input hari, waktu, dan tempat pelaksanaan akan otomatis dibagi menjadi 2 (Offline & Online).</small>
                        </div>

                        <!-- SET 1 (Pelaksanaan Offline / Utuh) -->
                        <div class="border rounded p-2 mb-3 bg-white">
                            <div id="title_set_1" class="fw-bold small text-primary mb-2">
                                <i class="bi bi-geo-alt-fill me-1"></i> Pelaksanaan Offline (Luring)
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <label for="tanggal_mulai" class="form-label small fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control form-control-sm" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', date('Y-m-d')) }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="tanggal_selesai" class="form-label small fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control form-control-sm" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', date('Y-m-d')) }}" required>
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-sm-7">
                                    <label for="hari_tanggal" class="form-label small fw-semibold">Tampilan Hari/Tanggal <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" id="hari_tanggal" name="hari_tanggal" value="{{ old('hari_tanggal', $sampleData['hari_tanggal']) }}" required>
                                </div>
                                <div class="col-sm-5">
                                    <label for="waktu" class="form-label small fw-semibold">Waktu Pelaksanaan <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" id="waktu" name="waktu" value="{{ old('waktu', $sampleData['waktu']) }}" placeholder="13.00 s.d 15.00 WIB" required>
                                </div>
                            </div>

                            <div class="mb-1">
                                <label for="tempat" class="form-label small fw-semibold">Tempat / Lokasi <span class="text-danger">*</span></label>
                                <textarea class="form-control form-control-sm" id="tempat" name="tempat" rows="2" required placeholder="Nama Ruangan dan Gedung/Instansi Pelaksanaan">{{ old('tempat', $sampleData['tempat']) }}</textarea>
                                <input type="hidden" id="lokasi" name="lokasi" value="{{ old('lokasi', 'Yogyakarta') }}">
                            </div>
                        </div>

                        <!-- SET 2 (Pelaksanaan Online / Hybrid) -->
                        <div id="container_set_2" class="border rounded p-2 mb-2 bg-light border-success" style="display: none;">
                            <div class="fw-bold small text-success mb-2">
                                <i class="bi bi-laptop me-1"></i> Pelaksanaan Online (Daring)
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <label for="tanggal_mulai_2" class="form-label small fw-semibold">Tanggal Mulai (Online)</label>
                                    <input type="date" class="form-control form-control-sm" id="tanggal_mulai_2" name="tanggal_mulai_2" value="{{ old('tanggal_mulai_2') }}">
                                </div>
                                <div class="col-sm-6">
                                    <label for="tanggal_selesai_2" class="form-label small fw-semibold">Tanggal Selesai (Online)</label>
                                    <input type="date" class="form-control form-control-sm" id="tanggal_selesai_2" name="tanggal_selesai_2" value="{{ old('tanggal_selesai_2') }}">
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-sm-7">
                                    <label for="hari_tanggal_2" class="form-label small fw-semibold">Tampilan Hari/Tanggal (Online)</label>
                                    <input type="text" class="form-control form-control-sm" id="hari_tanggal_2" name="hari_tanggal_2" value="{{ old('hari_tanggal_2', $sampleData['hari_tanggal_2']) }}">
                                </div>
                                <div class="col-sm-5">
                                    <label for="waktu_2" class="form-label small fw-semibold">Waktu (Online)</label>
                                    <input type="text" class="form-control form-control-sm" id="waktu_2" name="waktu_2" value="{{ old('waktu_2', $sampleData['waktu_2']) }}" placeholder="13.00 s.d 15.00 WIB">
                                </div>
                            </div>

                            <div class="mb-1">
                                <label for="tempat_2" class="form-label small fw-semibold">Tempat / Platform Virtual</label>
                                <textarea class="form-control form-control-sm" id="tempat_2" name="tempat_2" rows="3" placeholder="Zoom Meeting&#10;ID: 234 423 1234&#10;Passcode: DESK281">{{ old('tempat_2', $sampleData['tempat_2']) }}</textarea>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- 4. Format Administrasi Surat & Pejabat Penandatangan -->
            <div class="col-12">
                <div class="card card-custom">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-pen-fill me-2 text-primary"></i> 4. Administrasi Persuratan & Pejabat Penandatangan
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label for="nomor_surat" class="form-label small fw-semibold">Nomor Surat Tugas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm font-monospace fw-bold" id="nomor_surat" name="nomor_surat" value="{{ old('nomor_surat', $defaultNomorSurat) }}" required>
                                <small class="text-muted" style="font-size: 0.72rem;">Format standar PN Yogyakarta: [Nomor]/KPN.W13.U1/ST.KP7.1/[Romawi Bulan]/[Tahun]</small>
                            </div>
                            <div class="col-md-3">
                                <label for="tanggal_surat" class="form-label small fw-semibold">Tanggal Surat Diterbitkan <span class="text-danger">*</span></label>
                                <input type="date" class="form-control form-control-sm" id="tanggal_surat" name="tanggal_surat" value="{{ old('tanggal_surat', date('Y-m-d')) }}" required>
                            </div>

                            <!-- Pilihan Jabatan Pejabat Penandatangan -->
                            <div class="col-md-4">
                                <label for="pejabat_tipe" class="form-label small fw-semibold">Format Penandatangan <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="pejabat_tipe" name="pejabat_tipe">
                                    <option value="ketua" selected>Ketua Pengadilan Negeri</option>
                                    <option value="wakil">Wakil Ketua Pengadilan Negeri</option>
                                    <option value="panitera">Panitera</option>
                                    <option value="sekretaris">Sekretaris</option>
                                    <option value="custom">Pejabat Lainnya (Kustom)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="jabatan_pejabat" class="form-label small fw-semibold">Kop Jabatan TTD <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="jabatan_pejabat" name="jabatan_pejabat" value="{{ old('jabatan_pejabat', 'Ketua') }}" required>
                                <small class="text-muted" style="font-size: 0.72rem;">Contoh: Ketua, / Plh. Ketua,</small>
                            </div>
                            <div class="col-md-5">
                                <label for="nama_pejabat" class="form-label small fw-semibold">Nama Lengkap Pejabat <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm fw-bold" id="nama_pejabat" name="nama_pejabat" value="{{ old('nama_pejabat', $ketua->nama_lengkap ?? 'Syafrizal') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label for="nip_pejabat" class="form-label small fw-semibold">NIP Pejabat (Isi '-' bila non-PNS/tidak dicantumkan)</label>
                                <input type="text" class="form-control form-control-sm" id="nip_pejabat" name="nip_pejabat" value="{{ old('nip_pejabat', '-') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi Ekspor -->
            <div class="col-12 text-end mb-4">
                <hr class="my-3">
                <button type="submit" id="btnStDocx" formaction="{{ route('surat.tugas.docx') }}" formtarget="_self" class="btn btn-outline-primary px-3 me-2">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Format Word (DOCX)
                </button>
                <button type="submit" id="btnStPdf" formaction="{{ route('surat.tugas.pdf') }}" formtarget="_self" class="btn btn-pn-primary px-4 shadow-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Terbitkan & Unduh PDF
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const pejabatPreset = {
        ketua: {
            jabatan: "Ketua",
            nama: "{{ $ketua->nama_lengkap ?? 'Syafrizal' }}",
            nip: "{{ $ketua->nip_formatted ?? '-' }}"
        },
        wakil: {
            jabatan: "Wakil Ketua",
            nama: "{{ $wakil->nama_lengkap ?? 'Dr. H. Bambang Pramono, S.H., M.Hum.' }}",
            nip: "{{ $wakil->nip_formatted ?? '-' }}"
        },
        panitera: {
            jabatan: "Panitera",
            nama: "{{ $panitera->nama_lengkap ?? 'Drs. H. Mulyadi, S.H., M.H.' }}",
            nip: "{{ $panitera->nip_formatted ?? '-' }}"
        },
        sekretaris: {
            jabatan: "Sekretaris",
            nama: "{{ $sekretaris->nama_lengkap ?? 'Agus Sudaryanto, S.E., M.Si.' }}",
            nip: "{{ $sekretaris->nip_formatted ?? '-' }}"
        }
    };

    const namaHariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const namaBulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function formatTanggalToHariTanggal(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        const hari = namaHariIndo[d.getDay()];
        const tgl = d.getDate();
        const bln = namaBulanIndo[d.getMonth() + 1];
        const thn = d.getFullYear();
        return `${hari}, ${tgl} ${bln} ${thn}`;
    }

    $(document).ready(function() {
        // Multi-select select2
        $('.select2-multiple').select2({
            theme: 'bootstrap-5',
            placeholder: '-- Pilih satu atau lebih pegawai --',
            width: '100%',
            allowClear: true
        });

        // Sinkronkan tempat dengan lokasi tersembunyi
        $('#tempat').on('input', function() {
            $('#lokasi').val($(this).val().replace(/\n/g, ', '));
        });

        // Toggle field berdasarkan Moda Pelaksanaan Tugas
        function toggleModaFields() {
            const moda = $('#moda_pelaksanaan_tugas').val();
            if (moda === 'hybrid') {
                $('#container_set_2').slideDown(200);
                $('#title_set_1').html('<i class="bi bi-geo-alt-fill me-1 text-primary"></i> Pelaksanaan Offline (Luring)');
            } else if (moda === 'online') {
                $('#container_set_2').slideUp(200);
                $('#title_set_1').html('<i class="bi bi-laptop me-1 text-primary"></i> Pelaksanaan Online (Daring)');
            } else {
                $('#container_set_2').slideUp(200);
                $('#title_set_1').html('<i class="bi bi-geo-alt-fill me-1 text-primary"></i> Pelaksanaan Offline (Luring)');
            }
        }

        $('#moda_pelaksanaan_tugas').on('change', toggleModaFields);
        toggleModaFields();

        // Auto update tampilan Hari/Tanggal Set 1
        $('#tanggal_mulai, #tanggal_selesai').on('change', function() {
            const tglMulai = $('#tanggal_mulai').val();
            const tglSelesai = $('#tanggal_selesai').val();
            if (tglMulai) {
                if (tglSelesai && tglMulai !== tglSelesai) {
                    $('#hari_tanggal').val(`${formatTanggalToHariTanggal(tglMulai)} s.d ${formatTanggalToHariTanggal(tglSelesai)}`);
                } else {
                    $('#hari_tanggal').val(formatTanggalToHariTanggal(tglMulai));
                }
            }
        });

        // Auto update tampilan Hari/Tanggal Set 2
        $('#tanggal_mulai_2, #tanggal_selesai_2').on('change', function() {
            const tglMulai = $('#tanggal_mulai_2').val();
            const tglSelesai = $('#tanggal_selesai_2').val();
            if (tglMulai) {
                if (tglSelesai && tglMulai !== tglSelesai) {
                    $('#hari_tanggal_2').val(`${formatTanggalToHariTanggal(tglMulai)} s.d ${formatTanggalToHariTanggal(tglSelesai)}`);
                } else {
                    $('#hari_tanggal_2').val(formatTanggalToHariTanggal(tglMulai));
                }
            }
        });

        // Pergantian preset pejabat penandatangan
        $('#pejabat_tipe').on('change', function() {
            const tipe = $(this).val();
            if (pejabatPreset[tipe]) {
                $('#jabatan_pejabat').val(pejabatPreset[tipe].jabatan);
                $('#nama_pejabat').val(pejabatPreset[tipe].nama);
                $('#nip_pejabat').val(pejabatPreset[tipe].nip);
            }
        });

        // Ekspor DOCX/PDF ditangani langsung via atribut HTML5 formaction agar validasi berjalan & bebas race condition
    });
</script>
@endpush
