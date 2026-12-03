@extends('layouts.app')

@section('title', 'Tambah Pegawai Baru')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Tambah Data Pegawai</h4>
            <p class="text-secondary mb-0 small">
                Pendaftaran pegawai baru Pengadilan Negeri Yogyakarta Kelas I A Khusus.
            </p>
        </div>
        <a href="{{ route('pegawai.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>

    <form action="{{ route('pegawai.store') }}" method="POST">
        @csrf
        <div class="row g-3">
            <!-- Data Identitas Pokok -->
            <div class="col-lg-6">
                <div class="card card-custom h-100">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-person-badge-fill me-2 text-success"></i> Identitas Pokok Pegawai
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-3">
                            <label for="nip" class="form-label small fw-semibold">NIP (18 Digit Numerik) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                                <input type="text" class="form-control @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}" maxlength="18" placeholder="Contoh: 198501152008121002" required>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <small id="nipCounter" class="text-muted">0 / 18 digit</small>
                                @error('nip')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="nama_lengkap" class="form-label small fw-semibold">Nama Lengkap & Gelar <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nama_lengkap') is-invalid @enderror" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Contoh: Dr. H. Bambang Pramono, S.H., M.Hum." required>
                            @error('nama_lengkap')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="tempat_lahir" class="form-label small fw-semibold">Tempat Lahir</label>
                                <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" placeholder="Contoh: Yogyakarta">
                            </div>
                            <div class="col-sm-6">
                                <label for="tanggal_lahir" class="form-label small fw-semibold">Tanggal Lahir</label>
                                <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}">
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="jenis_kelamin" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                    <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="pendidikan_terakhir" class="form-label small fw-semibold">Pendidikan Terakhir</label>
                                <input type="text" class="form-control" id="pendidikan_terakhir" name="pendidikan_terakhir" value="{{ old('pendidikan_terakhir') }}" placeholder="Contoh: S1 Ilmu Hukum">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="status_pegawai" class="form-label small fw-semibold">Status Pegawai <span class="text-danger">*</span></label>
                            <select class="form-select" id="status_pegawai" name="status_pegawai" required>
                                <option value="PNS" {{ old('status_pegawai', 'PNS') == 'PNS' ? 'selected' : '' }}>PNS</option>
                                <option value="CPNS" {{ old('status_pegawai') == 'CPNS' ? 'selected' : '' }}>CPNS</option>
                                <option value="PPPK" {{ old('status_pegawai') == 'PPPK' ? 'selected' : '' }}>PPPK</option>
                            </select>
                        </div>

                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" id="status_aktif" name="status_aktif" value="1" {{ old('status_aktif', '1') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="status_aktif">Pegawai Aktif Bertugas</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jabatan, Pangkat & Data KGB Terakhir -->
            <div class="col-lg-6">
                <div class="card card-custom h-100">
                    <div class="card-header card-header-custom">
                        <i class="bi bi-award-fill me-2 text-warning"></i> Jabatan, Golongan & Riwayat KGB
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2 mb-3">
                            <div class="col-sm-7">
                                <label for="pangkat" class="form-label small fw-semibold">Pangkat <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('pangkat') is-invalid @enderror" id="pangkat" name="pangkat" value="{{ old('pangkat') }}" placeholder="Contoh: Penata Muda Tingkat I" required>
                            </div>
                            <div class="col-sm-5">
                                <label for="golongan" class="form-label small fw-semibold">Golongan Ruang <span class="text-danger">*</span></label>
                                <select class="form-select @error('golongan') is-invalid @enderror" id="golongan" name="golongan" required>
                                    <option value="">-- Pilih --</option>
                                    @foreach($golonganOptions as $gol)
                                        <option value="{{ $gol }}" {{ old('golongan') == $gol ? 'selected' : '' }}>{{ $gol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-7">
                                <label for="jabatan" class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('jabatan') is-invalid @enderror" id="jabatan" name="jabatan" value="{{ old('jabatan') }}" placeholder="Contoh: Panitera Pengganti / Kasubbag" required>
                            </div>
                            <div class="col-sm-5">
                                <label for="kategori_jabatan" class="form-label small fw-semibold">Kategori KPPI</label>
                                <select class="form-select" id="kategori_jabatan" name="kategori_jabatan">
                                    <option value="">Otomatis dari Jabatan</option>
                                    <option value="HAKIM" {{ old('kategori_jabatan') == 'HAKIM' ? 'selected' : '' }}>HAKIM</option>
                                    <option value="JFT" {{ old('kategori_jabatan') == 'JFT' ? 'selected' : '' }}>JFT</option>
                                    <option value="STRUKTURAL" {{ old('kategori_jabatan') == 'STRUKTURAL' ? 'selected' : '' }}>STRUKTURAL</option>
                                    <option value="PELAKSANA" {{ old('kategori_jabatan') == 'PELAKSANA' ? 'selected' : '' }}>PELAKSANA</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="unit_kerja" class="form-label small fw-semibold">Unit Kerja <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('unit_kerja') is-invalid @enderror" id="unit_kerja" name="unit_kerja" value="{{ old('unit_kerja') }}" placeholder="Contoh: Kepaniteraan Perdata" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="mkg_tahun_terakhir" class="form-label small fw-semibold">Masa Kerja (Tahun) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="mkg_tahun_terakhir" name="mkg_tahun_terakhir" value="{{ old('mkg_tahun_terakhir', 0) }}" min="0" max="50" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="mkg_bulan_terakhir" class="form-label small fw-semibold">Masa Kerja (Bulan) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="mkg_bulan_terakhir" name="mkg_bulan_terakhir" value="{{ old('mkg_bulan_terakhir', 0) }}" min="0" max="11" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="gaji_pokok_terakhir" class="form-label small fw-semibold">Gaji Pokok Terakhir (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" step="100" class="form-control" id="gaji_pokok_terakhir" name="gaji_pokok_terakhir" value="{{ old('gaji_pokok_terakhir', 0) }}" placeholder="Bisa dikosongkan untuk auto-lookup PP 5/2024">
                                <button class="btn btn-outline-secondary" type="button" id="btnLookupGaji" title="Ambil nilai gaji dari acuan PP 5/2024">
                                    <i class="bi bi-magic"></i> Auto PP 5/2024
                                </button>
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Jika diisi 0, otomatis disesuaikan dengan PP No. 5 Tahun 2024.</small>
                        </div>

                        <div class="border-top pt-3 mt-3">
                            <div class="small fw-bold text-secondary mb-2"><i class="bi bi-file-text me-1"></i> Data Dasar SK Terakhir (Untuk Pembuatan KGB)</div>

                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <label for="tmt_kgb_terakhir" class="form-label small">TMT KGB Terakhir</label>
                                    <input type="date" class="form-control form-control-sm" id="tmt_kgb_terakhir" name="tmt_kgb_terakhir" value="{{ old('tmt_kgb_terakhir') }}">
                                </div>
                                <div class="col-sm-6">
                                    <label for="tanggal_sk_terakhir" class="form-label small">Tanggal SK Terakhir</label>
                                    <input type="date" class="form-control form-control-sm" id="tanggal_sk_terakhir" name="tanggal_sk_terakhir" value="{{ old('tanggal_sk_terakhir') }}">
                                </div>
                            </div>

                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label for="nomor_sk_terakhir" class="form-label small">Nomor SK Terakhir</label>
                                    <input type="text" class="form-control form-control-sm" id="nomor_sk_terakhir" name="nomor_sk_terakhir" value="{{ old('nomor_sk_terakhir') }}" placeholder="W12-U1/.../KP.04.2/...">
                                </div>
                                <div class="col-sm-6">
                                    <label for="pejabat_sk_terakhir" class="form-label small">Pejabat Pembuat SK</label>
                                    <input type="text" class="form-control form-control-sm" id="pejabat_sk_terakhir" name="pejabat_sk_terakhir" value="{{ old('pejabat_sk_terakhir', 'Ketua Pengadilan Negeri Yogyakarta') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="col-12 text-end mb-4">
                <hr class="my-3">
                <a href="{{ route('pegawai.index') }}" class="btn btn-secondary px-4 me-2">Batal</a>
                <button type="submit" class="btn btn-pn-primary px-4 shadow-sm">
                    <i class="bi bi-check-circle-fill me-1"></i> Simpan Data Pegawai
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    // Live NIP counter
    const nipInput = document.getElementById('nip');
    const nipCounter = document.getElementById('nipCounter');
    nipInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        const len = this.value.length;
        nipCounter.innerText = `${len} / 18 digit`;
        if (len === 18) {
            nipCounter.className = 'text-success fw-bold';
        } else {
            nipCounter.className = 'text-muted';
        }
    });

    // Auto lookup gaji PP 5/2024
    $('#btnLookupGaji').on('click', function() {
        const gol = $('#golongan').val();
        const mkg = $('#mkg_tahun_terakhir').val();

        if (!gol) {
            Swal.fire('Perhatian', 'Pilih Golongan terlebih dahulu.', 'warning');
            return;
        }

        $.ajax({
            url: "{{ route('gaji.simulasi') }}",
            type: "GET",
            data: { golongan: gol, mkg: mkg },
            success: function(res) {
                if (res.status === 'success') {
                    $('#gaji_pokok_terakhir').val(res.data.gaji_pokok);
                    Swal.fire({
                        icon: 'success',
                        title: 'Acuan Gaji Ditemukan',
                        text: `Gaji Pokok Gol. ${gol} MKG ${mkg} Th: ${res.data.gaji_pokok_formatted} (${res.data.dasar_hukum})`,
                        timer: 2500,
                        showConfirmButton: false
                    });
                }
            },
            error: function() {
                Swal.fire('Informasi', 'Data acuan tarif untuk golongan & masa kerja tersebut tidak ditemukan.', 'info');
            }
        });
    });
</script>
@endpush

