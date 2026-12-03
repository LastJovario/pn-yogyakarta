@extends('layouts.app')

@section('title', 'Inisiasi & Pengajuan Pensiun PNS')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                <i class="bi bi-file-earmark-plus-fill me-2 text-success"></i>Inisiasi &amp; Uji Kelayakan Pensiun PNS
            </h4>
            <p class="text-secondary mb-0 small">
                Kalkulasi BUP berbasis tabel referensi, TMT pensiun (tanggal 1 bulan berikutnya — Perban BKN 3/2020), DPCP susunan keluarga, dan checklist dokumen dinamis.
            </p>
        </div>
        <a href="{{ route('pensiun.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <form action="{{ route('pensiun.store') }}" method="POST" id="formPengajuanPensiun">
        @csrf
        <div class="row g-3">
            <!-- Panel Kiri -->
            <div class="col-lg-7">
                <div class="card card-custom mb-3">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-person-badge-fill me-2 text-success"></i> 1. Data Pegawai &amp; Jenis Pensiun
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-3">
                            <label for="pegawai_id" class="form-label small fw-semibold">Pilih Pegawai <span class="text-danger">*</span></label>
                            <select name="pegawai_id" id="pegawai_id" class="form-select select2-pegawai" required>
                                <option value="">-- Pilih Pegawai PNS --</option>
                                @foreach($pegawaiList as $p)
                                    <option value="{{ $p->id }}" {{ old('pegawai_id', $selectedPegawai?->id) == $p->id ? 'selected' : '' }}>
                                        {{ $p->nama_lengkap }} &mdash; {{ $p->golongan }} ({{ $p->kategori_jabatan_efektif }} / {{ $p->jabatan }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-7">
                                <label for="jenis_pensiun" class="form-label small fw-semibold">Jenis Pensiun <span class="text-danger">*</span></label>
                                <select name="jenis_pensiun" id="jenis_pensiun" class="form-select" required>
                                    @foreach($jenisOptions as $kode => $label)
                                        <option value="{{ $kode }}" {{ old('jenis_pensiun', 'BUP') == $kode ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5" id="wrapTmtManual">
                                <label for="tmt_pensiun" class="form-label small fw-semibold">TMT Pensiun (Tanggal 1)</label>
                                <input type="date" name="tmt_pensiun" id="tmt_pensiun" class="form-control" value="{{ old('tmt_pensiun') }}">
                                <small class="text-muted" style="font-size: 0.72rem;">Untuk BUP dihitung otomatis dari tanggal lahir + BUP.</small>
                            </div>
                        </div>

                        <div class="mb-3 d-none" id="wrapAlasanAps">
                            <label for="alasan_pengajuan" class="form-label small fw-semibold">Alasan Permintaan Berhenti Sendiri (APS) <span class="text-danger">*</span></label>
                            <textarea name="alasan_pengajuan" id="alasan_pengajuan" rows="2" class="form-control" placeholder="Uraikan alasan pengajuan pensiun APS...">{{ old('alasan_pengajuan') }}</textarea>
                        </div>

                        <div class="d-grid">
                            <button type="button" id="btnCheckEligibility" class="btn btn-pn-gold">
                                <i class="bi bi-cpu-fill me-1"></i> Cek Kelayakan, BUP, TMT &amp; Checklist Otomatis
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Data DPCP: Alamat, Rekening Taspen, Susunan Keluarga Dinamis -->
                <div class="card card-custom">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-people-fill me-2 text-primary"></i> 2. Data DPCP: Alamat Pensiun, Rekening Taspen &amp; Susunan Keluarga
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="nomor_rekening_taspen" class="form-label small fw-semibold">Nomor Rekening Taspen / Bank <span class="text-danger">*</span></label>
                                <input type="text" name="nomor_rekening_taspen" id="nomor_rekening_taspen" class="form-control" value="{{ old('nomor_rekening_taspen', $selectedPegawai?->nomor_rekening_taspen) }}" placeholder="Nomor rekening pembayaran pensiun" required>
                            </div>
                            <div class="col-md-6">
                                <label for="nama_bank_taspen" class="form-label small fw-semibold">Nama Bank Mitra Bayar</label>
                                <input type="text" name="nama_bank_taspen" id="nama_bank_taspen" class="form-control" value="{{ old('nama_bank_taspen') }}" placeholder="Contoh: Bank Mandiri Taspen / BRI / BNI">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="alamat_setelah_pensiun" class="form-label small fw-semibold">Alamat Tempat Tinggal Setelah Pensiun <span class="text-danger">*</span></label>
                            <textarea name="alamat_setelah_pensiun" id="alamat_setelah_pensiun" rows="2" class="form-control" placeholder="Alamat domisili lengkap beserta kode pos..." required>{{ old('alamat_setelah_pensiun', $selectedPegawai?->alamat_pensiun) }}</textarea>
                        </div>

                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark"><i class="bi bi-person-hearts me-1 text-danger"></i> Susunan Keluarga (Istri/Suami &amp; Anak Tertanggung)</span>
                                <button type="button" id="btnAddKeluarga" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-plus-lg"></i> Tambah Anggota
                                </button>
                            </div>
                            <div id="keluargaContainer"></div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">
                                Jika terdapat anak berusia 21–25 tahun (masih sekolah/kuliah &amp; belum menikah), sistem akan otomatis menambahkan syarat Surat Keterangan Masih Kuliah pada checklist dokumen.
                            </small>
                        </div>

                        <div class="d-flex justify-content-end gap-2 border-top pt-3 mt-3">
                            <a href="{{ route('pensiun.index') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" id="btnSubmitPensiun" class="btn btn-pn-primary px-4" disabled>
                                <i class="bi bi-check-circle-fill me-1"></i> Simpan Draft &amp; Lanjut Unggah Berkas
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Evaluasi & Referensi BUP -->
            <div class="col-lg-5">
                <div class="card card-custom mb-3">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-shield-check me-2 text-success"></i> Hasil Evaluasi Pensiun Rule Engine
                    </div>
                    <div class="card-body p-3" id="eligibilityResultBody">
                        <div class="text-center text-muted py-4 small">
                            <i class="bi bi-calculator fs-1 d-block mb-2 text-secondary"></i>
                            Pilih pegawai dan jenis pensiun lalu klik <strong>Cek Kelayakan Otomatis</strong> untuk melihat hasil evaluasi BUP, TMT, Masa Kerja CPNS, Radar H-12/H-6, dan Checklist Dokumen.
                        </div>
                    </div>
                </div>

                <div class="card card-custom">
                    <div class="card-header card-header-custom small fw-bold">
                        <i class="bi bi-book-half me-2 text-warning"></i> Tabel Referensi BUP Aktif (`ref_bup_pensiun`)
                    </div>
                    <div class="card-body p-2">
                        <div class="table-responsive" style="max-height: 280px;">
                            <table class="table table-sm table-bordered mb-0" style="font-size: 0.74rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kode / Kategori</th>
                                        <th>BUP</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($aturanBup as $at)
                                        <tr>
                                            <td>
                                                <strong>{{ $at->kode_aturan }}</strong>
                                                <div class="text-muted">{{ $at->dasar_hukum }}</div>
                                            </td>
                                            <td class="text-nowrap fw-bold">{{ $at->usia_bup }} Th</td>
                                            <td>
                                                <span class="badge {{ $at->status_aturan === 'AKTIF' ? 'bg-success' : 'bg-danger' }}">
                                                    {{ $at->status_aturan }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('.select2-pegawai').select2({ theme: 'bootstrap-5', width: '100%' });

        let keluargaIdx = 0;

        function toggleJenisFields() {
            const jenis = $('#jenis_pensiun').val();
            if (jenis === 'APS') {
                $('#wrapAlasanAps').removeClass('d-none');
                $('#alasan_pengajuan').prop('required', true);
            } else {
                $('#wrapAlasanAps').addClass('d-none');
                $('#alasan_pengajuan').prop('required', false);
            }
        }

        $('#jenis_pensiun').on('change', toggleJenisFields);
        toggleJenisFields();

        $('#btnAddKeluarga').on('click', function () {
            const idx = keluargaIdx++;
            const rowHtml = `
                <div class="border rounded p-2 mb-2 bg-light keluarga-row">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small mb-0">Hubungan</label>
                            <select name="keluarga[${idx}][hubungan]" class="form-select form-select-sm" required>
                                <option value="ISTRI">Istri</option>
                                <option value="SUAMI">Suami</option>
                                <option value="ANAK">Anak</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-0">Nama Lengkap</label>
                            <input type="text" name="keluarga[${idx}][nama]" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-0">Tgl Lahir</label>
                            <input type="date" name="keluarga[${idx}][tanggal_lahir]" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-keluarga"><i class="bi bi-trash"></i></button>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-0">Tgl Nikah (opsional)</label>
                            <input type="date" name="keluarga[${idx}][tanggal_nikah]" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-0">Pekerjaan / Sekolah / Kuliah</label>
                            <input type="text" name="keluarga[${idx}][pekerjaan_sekolah]" class="form-control form-control-sm" placeholder="Mahasiswa / Pelajar / Wiraswasta">
                        </div>
                        <div class="col-md-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="keluarga[${idx}][status_tunjangan]" value="1" checked>
                                <label class="form-check-label small">Tertanggung</label>
                            </div>
                        </div>
                    </div>
                </div>`;
            $('#keluargaContainer').append(rowHtml);
        });

        $(document).on('click', '.btn-remove-keluarga', function () {
            $(this).closest('.keluarga-row').remove();
        });

        function escapeHtml(text) {
            return $('<div>').text(text ?? '').html();
        }

        function collectKeluargaPayload() {
            const list = [];
            $('#keluargaContainer .keluarga-row').each(function () {
                const hub = $(this).find('select[name*="[hubungan]"]').val();
                const nama = $(this).find('input[name*="[nama]"]').val();
                const tgl = $(this).find('input[name*="[tanggal_lahir]"]').val();
                if (hub && tgl) {
                    list.push({ hubungan: hub, nama: nama, tanggal_lahir: tgl });
                }
            });
            return list;
        }

        $('#btnCheckEligibility').on('click', function () {
            const pegawaiId = $('#pegawai_id').val();
            const jenis = $('#jenis_pensiun').val();

            if (!pegawaiId) {
                Swal.fire('Perhatian', 'Silakan pilih pegawai terlebih dahulu.', 'warning');
                return;
            }

            $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengevaluasi...');

            $.ajax({
                url: "{{ route('pensiun.check-eligibility') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    pegawai_id: pegawaiId,
                    jenis_pensiun: jenis,
                    tmt_pensiun: $('#tmt_pensiun').val(),
                    keluarga: collectKeluargaPayload()
                },
                success: function (res) {
                    const d = res.data;
                    if (res.pegawai_defaults) {
                        if (!$('#alamat_setelah_pensiun').val() && res.pegawai_defaults.alamat_pensiun) {
                            $('#alamat_setelah_pensiun').val(res.pegawai_defaults.alamat_pensiun);
                        }
                        if (!$('#nomor_rekening_taspen').val() && res.pegawai_defaults.nomor_rekening_taspen) {
                            $('#nomor_rekening_taspen').val(res.pegawai_defaults.nomor_rekening_taspen);
                        }
                    }

                    if (d.tmt_pensiun && jenis === 'BUP') {
                        $('#tmt_pensiun').val(d.tmt_pensiun);
                    }

                    let html = '';
                    if (d.status_evaluasi === 'ELIGIBLE') {
                        html += `
                            <div class="alert alert-success py-2 mb-3">
                                <div class="fw-bold"><i class="bi bi-check-circle-fill me-1"></i> ELIGIBLE &mdash; MEMENUHI SYARAT</div>
                                <div class="small mt-1">
                                    Tgl Lahir: <strong>${escapeHtml(d.tanggal_lahir_formatted)}</strong> (Usia: ${escapeHtml(d.usia_saat_ini)} Th)<br>
                                    BUP: <strong>${escapeHtml(d.bup_usia)} Tahun</strong> &bull; TMT Pensiun: <strong>${escapeHtml(d.tmt_pensiun_formatted)}</strong><br>
                                    Masa Kerja CPNS: <strong>${escapeHtml(d.masa_kerja?.formatted)}</strong><br>
                                    Radar: <span class="badge ${escapeHtml(d.radar?.badge_class)}">${escapeHtml(d.radar?.label)}</span>
                                </div>
                            </div>`;
                        $('#btnSubmitPensiun').prop('disabled', false);
                    } else if (d.status_evaluasi === 'REVIEW_MANUAL') {
                        html += `
                            <div class="alert alert-warning py-2 mb-3">
                                <div class="fw-bold"><i class="bi bi-exclamation-diamond-fill me-1"></i> REVIEW_MANUAL DIPERLUKAN</div>
                                <div class="small mt-1">Aturan BUP untuk jabatan pegawai ini memerlukan validasi administrator kepegawaian sebelum pengajuan dapat disimpan.</div>
                            </div>`;
                        $('#btnSubmitPensiun').prop('disabled', true);
                    } else {
                        html += `
                            <div class="alert alert-danger py-2 mb-3">
                                <div class="fw-bold"><i class="bi bi-x-octagon-fill me-1"></i> AUTO_REJECT &mdash; TIDAK MEMENUHI SYARAT</div>
                                <ul class="small mb-0 mt-1 ps-3">
                                    ${d.errors.map(e => `<li>${escapeHtml(e)}</li>`).join('')}
                                </ul>
                            </div>`;
                        $('#btnSubmitPensiun').prop('disabled', true);
                    }

                    if (d.warnings && d.warnings.length) {
                        html += `
                            <div class="alert alert-warning py-2 mb-3 small">
                                <div class="fw-bold mb-1">Catatan &amp; Peringatan:</div>
                                <ul class="mb-0 ps-3">${d.warnings.map(w => `<li>${escapeHtml(w)}</li>`).join('')}</ul>
                            </div>`;
                    }

                    if (d.checklist_dokumen && d.checklist_dokumen.length) {
                        html += `<div class="fw-bold small mb-1"><i class="bi bi-list-check me-1 text-success"></i> Checklist Dokumen PDF Dinamis (${d.checklist_dokumen.length} item):</div>`;
                        html += `<ul class="list-group list-group-flush small mb-2" style="max-height: 260px; overflow-y: auto;">`;
                        d.checklist_dokumen.forEach(function (doc) {
                            const badge = doc.is_wajib ? '<span class="badge bg-danger">Wajib</span>' : '<span class="badge bg-secondary">Opsional</span>';
                            html += `<li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-start"><span class="me-2">${escapeHtml(doc.nama_dokumen)}</span>${badge}</li>`;
                        });
                        html += `</ul>`;
                    }

                    html += `<div class="small text-muted border-top pt-2"><strong>Dasar Hukum BUP:</strong> ${escapeHtml(d.dasar_hukum)}</div>`;
                    $('#eligibilityResultBody').html(html);
                },
                error: function (xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan evaluasi.', 'error');
                },
                complete: function () {
                    $('#btnCheckEligibility').prop('disabled', false).html('<i class="bi bi-cpu-fill me-1"></i> Cek Kelayakan, BUP, TMT &amp; Checklist Otomatis');
                }
            });
        });
    });
</script>
@endpush
