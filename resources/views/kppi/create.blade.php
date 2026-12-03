@extends('layouts.app')

@section('title', 'Ajukan & Uji Kelayakan KPPI')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                <i class="bi bi-clipboard2-check-fill me-2 text-success"></i>Pemeriksaan Kelayakan &amp; Pengajuan KPPI
            </h4>
            <p class="text-secondary mb-0 small">
                Validasi otomatis berbasis Perka BKN 33/2011, Perban BKN 4/2025, PP 41/2002, SE BKN 10/2024, PermenPANRB 1/2023, dan Surat Badilum 1550/2025.
            </p>
        </div>
        <a href="{{ route('kppi.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>

    <form action="{{ route('kppi.store') }}" method="POST" id="formPengajuanKppi">
        @csrf
        <div class="row g-3">
            <!-- Panel Kiri: Input Data Pegawai & Ijazah -->
            <div class="col-lg-7">
                <div class="card card-custom mb-3">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-person-vcard-fill me-2 text-success"></i> 1. Data Pegawai &amp; Parameter Kelayakan
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-3">
                            <label for="pegawai_id" class="form-label small fw-semibold">Pilih Pegawai <span class="text-danger">*</span></label>
                            <select name="pegawai_id" id="pegawai_id" class="form-select select2-pegawai" required>
                                <option value="">-- Pilih Pegawai PNS Aktif --</option>
                                @foreach($pegawaiList as $p)
                                    <option value="{{ $p->id }}"
                                        data-kategori="{{ $p->kategori_jabatan_efektif }}"
                                        data-skp1="{{ $p->nilai_skp_tahun_1 ?? 'Baik' }}"
                                        data-skp2="{{ $p->nilai_skp_tahun_2 ?? 'Baik' }}"
                                        {{ old('pegawai_id', $selectedPegawai?->id) == $p->id ? 'selected' : '' }}>
                                        {{ $p->nama_lengkap }} &mdash; {{ $p->golongan }} ({{ $p->kategori_jabatan_efektif }} / {{ $p->jabatan }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="jenjang_ijazah_baru" class="form-label small fw-semibold">Jenjang Ijazah Baru <span class="text-danger">*</span></label>
                                <select name="jenjang_ijazah_baru" id="jenjang_ijazah_baru" class="form-select" required>
                                    <option value="">-- Pilih Jenjang --</option>
                                    @foreach($jenjangOptions as $kode => $label)
                                        <option value="{{ $kode }}" {{ old('jenjang_ijazah_baru') == $kode ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="jenis_pembiayaan" class="form-label small fw-semibold">Jenis Pembiayaan Pendidikan <span class="text-danger">*</span></label>
                                <select name="jenis_pembiayaan" id="jenis_pembiayaan" class="form-select" required>
                                    @foreach($pembiayaanOptions as $kode => $label)
                                        <option value="{{ $kode }}" {{ old('jenis_pembiayaan', 'IZIN_BELAJAR') == $kode ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="nilai_skp_tahun_1" class="form-label small fw-semibold">Predikat SKP / e-Kinerja Tahun Ke-1 <span class="text-danger">*</span></label>
                                <select name="nilai_skp_tahun_1" id="nilai_skp_tahun_1" class="form-select" required>
                                    @foreach($skpOptions as $opt)
                                        <option value="{{ $opt }}" {{ old('nilai_skp_tahun_1', 'Baik') == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="nilai_skp_tahun_2" class="form-label small fw-semibold">Predikat SKP / e-Kinerja Tahun Ke-2 <span class="text-danger">*</span></label>
                                <select name="nilai_skp_tahun_2" id="nilai_skp_tahun_2" class="form-select" required>
                                    @foreach($skpOptions as $opt)
                                        <option value="{{ $opt }}" {{ old('nilai_skp_tahun_2', 'Baik') == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-check mb-3 d-none" id="wrapPakMemenuhi">
                            <input class="form-check-input" type="checkbox" value="1" id="pak_memenuhi" name="pak_memenuhi" {{ old('pak_memenuhi') ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="pak_memenuhi">
                                Khusus JFT: Angka Kredit (PAK) kumulatif telah memenuhi syarat golongan tujuan (akan diverifikasi operator melalui PDF PAK).
                            </label>
                        </div>

                        <div class="d-grid">
                            <button type="button" id="btnCheckEligibility" class="btn btn-pn-gold">
                                <i class="bi bi-cpu-fill me-1"></i> Cek Kelayakan Otomatis Sekarang
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Data Ijazah & Periode TMT -->
                <div class="card card-custom">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-journal-bookmark-fill me-2 text-primary"></i> 2. Rincian Ijazah Baru, Uraian Tugas &amp; Periode TMT
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2 mb-3">
                            <div class="col-md-7">
                                <label for="nama_perguruan_tinggi" class="form-label small fw-semibold">Perguruan Tinggi / Sekolah <span class="text-danger">*</span></label>
                                <input type="text" name="nama_perguruan_tinggi" id="nama_perguruan_tinggi" class="form-control" value="{{ old('nama_perguruan_tinggi') }}" placeholder="Contoh: Universitas Gadjah Mada" required>
                            </div>
                            <div class="col-md-5">
                                <label for="akreditasi_prodi" class="form-label small fw-semibold">Akreditasi Prodi <span class="text-danger">*</span></label>
                                <input type="text" name="akreditasi_prodi" id="akreditasi_prodi" class="form-control" value="{{ old('akreditasi_prodi') }}" placeholder="Contoh: Unggul / A / Baik Sekali" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="program_studi" class="form-label small fw-semibold">Program Studi / Jurusan <span class="text-danger">*</span></label>
                            <input type="text" name="program_studi" id="program_studi" class="form-control" value="{{ old('program_studi') }}" placeholder="Contoh: Magister Hukum / Ilmu Komputer" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-7">
                                <label for="nomor_ijazah" class="form-label small fw-semibold">Nomor Ijazah / STTB <span class="text-danger">*</span></label>
                                <input type="text" name="nomor_ijazah" id="nomor_ijazah" class="form-control" value="{{ old('nomor_ijazah') }}" placeholder="Nomor resmi tertera pada ijazah" required>
                            </div>
                            <div class="col-md-5">
                                <label for="tanggal_ijazah" class="form-label small fw-semibold">Tanggal Ijazah <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_ijazah" id="tanggal_ijazah" class="form-control" value="{{ old('tanggal_ijazah') }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="periode_tmt_usulan" class="form-label small fw-semibold">
                                Pilih Periode TMT Usulan (Tanggal 1 - Perban BKN 4/2025) <span class="text-danger">*</span>
                            </label>
                            <select name="periode_tmt_usulan" id="periode_tmt_usulan" class="form-select" required>
                                <option value="">-- Klik "Cek Kelayakan Otomatis" untuk memuat opsi tanggal 1 valid --</option>
                            </select>
                            <small id="tmtReasonText" class="text-muted d-block mt-1"></small>
                        </div>

                        <div class="mb-3">
                            <label for="uraian_tugas_ringkas" class="form-label small fw-semibold">
                                Ringkasan Uraian Tugas (untuk Surat Keterangan Uraian Tugas)
                            </label>
                            <textarea name="uraian_tugas_ringkas" id="uraian_tugas_ringkas" rows="4" class="form-control" placeholder="Tuliskan satu poin uraian tugas per baris yang menunjukkan relevansi ijazah baru dengan tugas jabatan...">{{ old('uraian_tugas_ringkas') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2 border-top pt-3">
                            <a href="{{ route('kppi.index') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" id="btnSubmitPengajuan" class="btn btn-pn-primary px-4" disabled>
                                <i class="bi bi-check-circle-fill me-1"></i> Simpan Draft &amp; Lanjut Unggah Berkas
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Hasil Evaluasi Kelayakan Real-Time -->
            <div class="col-lg-5">
                <div class="card card-custom mb-3" id="eligibilityCard">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-shield-check me-2 text-success"></i> Hasil Evaluasi Rule Engine KPPI
                    </div>
                    <div class="card-body p-3" id="eligibilityResultBody">
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-calculator fs-1 d-block mb-2 text-secondary"></i>
                            <div class="small">Pilih pegawai, jenjang ijazah baru, dan jenis pembiayaan lalu klik <strong>Cek Kelayakan Otomatis</strong> untuk melihat hasil evaluasi dan checklist dokumen dinamis.</div>
                        </div>
                    </div>
                </div>

                <!-- Referensi Ringkas Matriks Aktif -->
                <div class="card card-custom">
                    <div class="card-header card-header-custom small fw-bold">
                        <i class="bi bi-book-half me-2 text-warning"></i> Matriks Acuan Aktif (Perka BKN 33/2011 &amp; Badilum)
                    </div>
                    <div class="card-body p-2">
                        <div class="table-responsive" style="max-height: 260px;">
                            <table class="table table-sm table-bordered mb-0" style="font-size: 0.76rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>Jenjang</th>
                                        <th>Kategori</th>
                                        <th>Asal &rarr; Tujuan</th>
                                        <th>UPKP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($aturanAktif as $at)
                                        <tr>
                                            <td>{{ $jenjangOptions[$at->jenjang_pendidikan] ?? $at->jenjang_pendidikan }}</td>
                                            <td>{{ $at->kategori_jabatan ?? 'Universal' }} @if($at->jenis_pembiayaan)<br><span class="text-muted">({{ $at->jenis_pembiayaan }})</span>@endif</td>
                                            <td class="text-nowrap">{{ $at->min_golongan_asal }} &rarr; <strong>{{ $at->golongan_tujuan }}</strong></td>
                                            <td>
                                                <span class="badge {{ $at->wajib_upkp ? 'bg-warning text-dark' : 'bg-success' }}">
                                                    {{ $at->wajib_upkp ? 'Wajib' : 'Bebas' }}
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
        $('.select2-pegawai').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });

        function toggleJftFields() {
            const opt = $('#pegawai_id option:selected');
            const kategori = opt.data('kategori');
            if (kategori === 'JFT') {
                $('#wrapPakMemenuhi').removeClass('d-none');
            } else {
                $('#wrapPakMemenuhi').addClass('d-none');
                $('#pak_memenuhi').prop('checked', false);
            }
        }

        $('#pegawai_id').on('change', function () {
            const opt = $(this).find('option:selected');
            if (opt.data('skp1')) $('#nilai_skp_tahun_1').val(opt.data('skp1'));
            if (opt.data('skp2')) $('#nilai_skp_tahun_2').val(opt.data('skp2'));
            toggleJftFields();
        });

        toggleJftFields();

        function escapeHtml(text) {
            return $('<div>').text(text ?? '').html();
        }

        function runEligibilityCheck() {
            const pegawaiId = $('#pegawai_id').val();
            const jenjang = $('#jenjang_ijazah_baru').val();
            const pembiayaan = $('#jenis_pembiayaan').val();

            if (!pegawaiId || !jenjang) {
                Swal.fire('Lengkapi Pilihan', 'Silakan pilih Pegawai dan Jenjang Ijazah Baru terlebih dahulu.', 'info');
                return;
            }

            $('#btnCheckEligibility').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengevaluasi...');

            $.ajax({
                url: "{{ route('kppi.check-eligibility') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    pegawai_id: pegawaiId,
                    jenjang_ijazah_baru: jenjang,
                    jenis_pembiayaan: pembiayaan,
                    nilai_skp_tahun_1: $('#nilai_skp_tahun_1').val(),
                    nilai_skp_tahun_2: $('#nilai_skp_tahun_2').val(),
                    pak_memenuhi: $('#pak_memenuhi').is(':checked') ? 1 : 0
                },
                success: function (res) {
                    const d = res.data;

                    // Isi dropdown TMT tanggal 1
                    const $tmtSelect = $('#periode_tmt_usulan');
                    $tmtSelect.empty();
                    if (d.tmt_options && d.tmt_options.length) {
                        d.tmt_options.forEach(function (opt) {
                            $tmtSelect.append(`<option value="${escapeHtml(opt.value)}">${escapeHtml(opt.label)}</option>`);
                        });
                    } else {
                        $tmtSelect.append('<option value="">-- Tidak ada periode TMT valid --</option>');
                    }
                    $('#tmtReasonText').text(d.tmt_reason || '');

                    let html = '';

                    if (d.eligible) {
                        html += `
                            <div class="alert alert-success py-2 mb-3">
                                <div class="fw-bold"><i class="bi bi-check-circle-fill me-1"></i> MEMENUHI SYARAT KPPI</div>
                                <div class="small mt-1">
                                    Golongan <strong>${escapeHtml(d.pegawai.golongan)}</strong> &rarr;
                                    <strong>${escapeHtml(d.target_golongan)} (${escapeHtml(d.target_pangkat)})</strong><br>
                                    Kategori: <strong>${escapeHtml(d.pegawai.kategori_jabatan)}</strong> &bull;
                                    STL UPKP: <strong>${d.wajib_upkp ? 'Wajib' : 'Dikecualikan'}</strong>
                                </div>
                            </div>`;
                        $('#btnSubmitPengajuan').prop('disabled', false);
                    } else {
                        html += `
                            <div class="alert alert-danger py-2 mb-3">
                                <div class="fw-bold"><i class="bi bi-x-octagon-fill me-1"></i> TIDAK MEMENUHI SYARAT (AUTO-REJECT)</div>
                                <ul class="small mb-0 mt-1 ps-3">
                                    ${d.errors.map(e => `<li>${escapeHtml(e)}</li>`).join('')}
                                </ul>
                            </div>`;
                        if (d.redirect_pencantuman_gelar) {
                            html += `
                                <div class="alert alert-info py-2 mb-3 small">
                                    <i class="bi bi-info-circle-fill me-1"></i>
                                    <strong>Rekomendasi:</strong> Golongan pegawai sudah mencapai/melampaui target ijazah baru. Ajukan <strong>Pencantuman Gelar</strong> melalui Subbag Kepegawaian.
                                </div>`;
                        }
                        $('#btnSubmitPengajuan').prop('disabled', true);
                    }

                    if (d.warnings && d.warnings.length) {
                        html += `
                            <div class="alert alert-warning py-2 mb-3 small">
                                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Catatan Regulasi &amp; Perhatian:</div>
                                <ul class="mb-0 ps-3">
                                    ${d.warnings.map(w => `<li>${escapeHtml(w)}</li>`).join('')}
                                </ul>
                            </div>`;
                    }

                    if (d.checklist_dokumen && d.checklist_dokumen.length) {
                        html += `<div class="fw-bold small mb-1 text-dark"><i class="bi bi-list-check me-1 text-success"></i> Checklist Dokumen PDF Dinamis (${d.checklist_dokumen.length} item):</div>`;
                        html += `<ul class="list-group list-group-flush small mb-3">`;
                        d.checklist_dokumen.forEach(function (doc) {
                            const badge = doc.is_wajib
                                ? '<span class="badge bg-danger">Wajib</span>'
                                : '<span class="badge bg-secondary">Opsional</span>';
                            html += `<li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-start">
                                <span class="me-2">${escapeHtml(doc.nama_dokumen)}</span>${badge}
                            </li>`;
                        });
                        html += `</ul>`;
                    }

                    if (d.dasar_hukum && d.dasar_hukum.length) {
                        html += `<div class="border-top pt-2 small text-muted">
                            <div class="fw-semibold mb-1">Dasar Hukum Evaluasi:</div>
                            <ul class="mb-0 ps-3" style="font-size: 0.74rem;">
                                ${d.dasar_hukum.map(h => `<li>${escapeHtml(h)}</li>`).join('')}
                            </ul>
                        </div>`;
                    }

                    $('#eligibilityResultBody').html(html);
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Gagal menjalankan pengecekan kelayakan.';
                    Swal.fire('Gagal', msg, 'error');
                },
                complete: function () {
                    $('#btnCheckEligibility').prop('disabled', false).html('<i class="bi bi-cpu-fill me-1"></i> Cek Kelayakan Otomatis Sekarang');
                }
            });
        }

        $('#btnCheckEligibility').on('click', runEligibilityCheck);
    });
</script>
@endpush
