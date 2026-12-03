@extends('layouts.app')

@section('title', 'Detail Pegawai - ' . $pegawai->nama_lengkap)

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">Profil Pegawai</h4>
            <p class="text-secondary mb-0 small">
                Rincian kepegawaian dan riwayat persuratan resmi Pengadilan Negeri Yogyakarta.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('surat.kgb.create', ['pegawai_id' => $pegawai->id]) }}" class="btn btn-pn-primary btn-sm">
                <i class="bi bi-file-earmark-ruled me-1"></i> Buat Surat KGB
            </a>
            <a href="{{ route('pegawai.edit', $pegawai->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> Edit
            </a>
            <a href="{{ route('pegawai.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <!-- Profil Card -->
        <div class="col-lg-4">
            <div class="card card-custom h-100 text-center p-4">
                <div class="mx-auto mb-3 p-3 rounded-circle bg-success bg-opacity-10 text-success" style="width: 90px; height: 90px;">
                    <i class="bi bi-person-badge fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $pegawai->nama_lengkap }}</h5>
                <div class="text-muted small mb-2">NIP. {{ $pegawai->nip_formatted }}</div>
                <div>
                    <span class="badge bg-success px-3 py-2 fs-6">{{ $pegawai->golongan }}</span>
                    <span class="badge {{ $pegawai->status_aktif ? 'bg-primary' : 'bg-secondary' }} px-3 py-2 fs-6">
                        {{ $pegawai->status_aktif ? 'Aktif' : 'Non-Aktif' }}
                    </span>
                </div>

                <hr class="my-3">

                <div class="text-start">
                    <div class="mb-2">
                        <small class="text-muted d-block">Pangkat</small>
                        <span class="fw-semibold text-dark">{{ $pegawai->pangkat }}</span>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block">Jabatan</small>
                        <span class="fw-semibold text-dark">{{ $pegawai->jabatan }}</span>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block">Unit Kerja</small>
                        <span class="fw-semibold text-dark">{{ $pegawai->unit_kerja }}</span>
                    </div>
                    <div>
                        <small class="text-muted d-block">Status Pegawai</small>
                        <span class="fw-semibold text-dark">{{ $pegawai->status_pegawai }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Kepegawaian & Estimasi KGB -->
        <div class="col-lg-8">
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom">
                    <i class="bi bi-info-circle-fill me-2 text-primary"></i> Rincian Masa Kerja & Gaji Pokok
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block text-uppercase fw-semibold">Gaji Pokok Saat Ini</small>
                                <h4 class="fw-bold text-success mb-1">{{ $pegawai->gaji_pokok_formatted }}</h4>
                                <small class="text-muted">Masa Kerja: {{ $pegawai->mkg_tahun_terakhir }} Th {{ $pegawai->mkg_bulan_terakhir }} Bln</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block text-uppercase fw-semibold">TMT KGB Terakhir</small>
                                <h4 class="fw-bold text-dark mb-1">
                                    {{ $pegawai->tmt_kgb_terakhir ? $pegawai->tmt_kgb_terakhir->format('d/m/Y') : '-' }}
                                </h4>
                                <small class="text-muted">No SK: {{ $pegawai->nomor_sk_terakhir ?: '-' }}</small>
                            </div>
                        </div>
                    </div>

                    <!-- Estimasi KGB Baru -->
                    <div class="mt-4 p-3 rounded-3 border border-warning" style="background-color: #fffdf5;">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-magic fs-4 text-warning me-2"></i>
                            <h6 class="fw-bold mb-0 text-dark">Simulasi Kenaikan Gaji Berkala (KGB) Berikutnya</h6>
                        </div>
                        <p class="small text-secondary mb-3">
                            Kalkulasi otomatis berdasarkan Peraturan Pemerintah Republik Indonesia Nomor 5 Tahun 2024:
                        </p>

                        <div class="row g-2">
                            <div class="col-md-4">
                                <small class="text-muted d-block">MKG Baru (+2 Tahun):</small>
                                <span class="fw-bold text-dark fs-6">{{ $mkgBaruTahun }} Tahun {{ $pegawai->mkg_bulan_terakhir }} Bulan</span>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Gaji Pokok Baru:</small>
                                <span class="fw-bold text-success fs-6">{{ $gajiBaru ? $gajiBaru->gaji_formatted : '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Estimasi TMT Baru:</small>
                                <span class="fw-bold text-primary fs-6">
                                    {{ $pegawai->next_kgb_date ? $pegawai->next_kgb_date->format('d/m/Y') : '-' }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-3 text-end">
                            <a href="{{ route('surat.kgb.create', ['pegawai_id' => $pegawai->id]) }}" class="btn btn-sm btn-pn-primary">
                                <i class="bi bi-file-earmark-plus me-1"></i> Buat Surat KGB dengan Data Ini
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Arsip Surat Pegawai Ini -->
            <div class="card card-custom">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-archive-fill me-2 text-secondary"></i> Riwayat Arsip Surat Pegawai Ini
                    </div>
                    <span class="badge bg-secondary">{{ $pegawai->arsipSurat->count() }} Dokumen</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Jenis</th>
                                    <th>Nomor Surat</th>
                                    <th>Tanggal</th>
                                    <th>Perihal</th>
                                    <th class="text-center">Unduh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pegawai->arsipSurat as $arsip)
                                <tr>
                                    <td><span class="badge {{ $arsip->badge_class }}">{{ $arsip->jenis_surat }}</span></td>
                                    <td class="fw-semibold">{{ $arsip->nomor_surat }}</td>
                                    <td>{{ $arsip->tanggal_surat ? $arsip->tanggal_surat->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $arsip->perihal }}</td>
                                    <td class="text-center">
                                        @if($arsip->file_path_pdf)
                                            <a href="{{ route('arsip.download.pdf', $arsip->id) }}" class="btn btn-xs btn-outline-danger py-0 px-2" title="Unduh PDF">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>
                                        @endif
                                        @if($arsip->file_path_docx)
                                            <a href="{{ route('arsip.download.docx', $arsip->id) }}" class="btn btn-xs btn-outline-primary py-0 px-2" title="Unduh DOCX">
                                                <i class="bi bi-file-earmark-word"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">
                                        Belum ada rekaman surat yang diterbitkan untuk pegawai ini.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

