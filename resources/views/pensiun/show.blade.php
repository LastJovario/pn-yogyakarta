@extends('layouts.app')

@section('title', 'Detail Pengajuan Pensiun - ' . $pengajuan->nomor_registrasi)

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="fw-bold mb-0 font-monospace" style="color: var(--pn-primary-dark);">{{ $pengajuan->nomor_registrasi }}</h4>
                <span class="badge {{ $pengajuan->status_badge_class }} px-2 py-1">{{ $pengajuan->status_label }}</span>
            </div>
            <p class="text-secondary mb-0 small mt-1">
                {{ $pengajuan->jenis_label }} a.n. <strong>{{ $pengajuan->pegawai->nama_lengkap }}</strong> (NIP. {{ $pengajuan->pegawai->nip_formatted }})
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('verify', $pengajuan)
                <a href="{{ route('pensiun.review', $pengajuan) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-layout-split me-1"></i> Review Operator
                </a>
            @endcan
            @can('generatePdf', $pengajuan)
                <a href="{{ route('pensiun.pdf.dpcp', $pengajuan) }}" target="_blank" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-file-earmark-person-fill me-1"></i> Cetak DPCP
                </a>
                <a href="{{ route('pensiun.docx.dpcp', $pengajuan) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word DPCP
                </a>
                <a href="{{ route('pensiun.pdf.pengantar', $pengajuan) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Surat Pengantar PT
                </a>
                <a href="{{ route('pensiun.docx.pengantar', $pengajuan) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word Pengantar
                </a>
                <a href="{{ route('pensiun.pdf.pernyataan', $pengajuan) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-file-text-fill me-1"></i> Pernyataan Hukdis/Pidana
                </a>
                <a href="{{ route('pensiun.docx.pernyataan', $pengajuan) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word Pernyataan
                </a>
            @endcan
            <a href="{{ route('pensiun.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </div>
    </div>

    @if($pengajuan->status_pengajuan === \App\Models\PengajuanPensiun::STATUS_PERBAIKAN && $pengajuan->catatan_revisi)
        <div class="alert alert-warning border-warning">
            <div class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Catatan Perbaikan:</div>
            <div class="small mt-1">{{ $pengajuan->catatan_revisi }}</div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <!-- Biodata & DPCP Ringkas -->
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom">
                    <i class="bi bi-person-vcard-fill me-2 text-success"></i> Ringkasan Biodata, BUP, TMT &amp; DPCP
                </div>
                <div class="card-body p-3 small">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr><td class="text-muted" width="42%">Nama Pegawai</td><td><strong>{{ $pengajuan->pegawai->nama_lengkap }}</strong></td></tr>
                                <tr><td class="text-muted">NIP</td><td>{{ $pengajuan->pegawai->nip_formatted }}</td></tr>
                                <tr><td class="text-muted">Kategori / Jabatan</td><td><span class="badge badge-pn">{{ $pengajuan->kategori_jabatan_snapshot }}</span> {{ $pengajuan->pegawai->jabatan }}</td></tr>
                                <tr><td class="text-muted">Pangkat / Golongan</td><td>{{ $pengajuan->pegawai->pangkat }} ({{ $pengajuan->pegawai->golongan }})</td></tr>
                                <tr><td class="text-muted">Tgl Lahir Efektif</td><td>{{ $pengajuan->tanggal_lahir_efektif?->format('d-m-Y') }}</td></tr>
                                <tr><td class="text-muted">BUP / TMT Pensiun</td><td><strong>{{ $pengajuan->bup_usia }} Th</strong> &rarr; <strong class="text-danger">{{ $pengajuan->tmt_pensiun?->format('d-m-Y') }}</strong></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr><td class="text-muted" width="42%">Jenis Pensiun</td><td><strong>{{ $pengajuan->jenis_label }}</strong></td></tr>
                                <tr><td class="text-muted">Masa Kerja CPNS</td><td><strong>{{ $pengajuan->masa_kerja_tahun }} Tahun {{ $pengajuan->masa_kerja_bulan }} Bulan</strong></td></tr>
                                <tr><td class="text-muted">Rekening Taspen</td><td>{{ $pengajuan->nomor_rekening_taspen }} {{ $pengajuan->nama_bank_taspen ? '(' . $pengajuan->nama_bank_taspen . ')' : '' }}</td></tr>
                                <tr><td class="text-muted">Alamat Pensiun</td><td>{{ $pengajuan->alamat_setelah_pensiun }}</td></tr>
                                <tr><td class="text-muted">Dasar Hukum BUP</td><td>{{ $pengajuan->dasar_hukum_bup }}</td></tr>
                            </table>
                        </div>
                    </div>

                    @if($pengajuan->keluarga->isNotEmpty())
                        <div class="border-top pt-2 mt-2">
                            <div class="fw-bold mb-1">Susunan Keluarga (DPCP):</div>
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Hubungan</th>
                                        <th>Nama</th>
                                        <th>Tgl Lahir (Usia)</th>
                                        <th>Tgl Nikah</th>
                                        <th>Pekerjaan / Sekolah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pengajuan->keluarga as $k)
                                        <tr>
                                            <td><span class="badge bg-secondary">{{ $k->hubungan }}</span></td>
                                            <td>{{ $k->nama }}</td>
                                            <td>{{ $k->tanggal_lahir?->format('d-m-Y') }} ({{ $k->usia }} Th)</td>
                                            <td>{{ $k->tanggal_nikah?->format('d-m-Y') ?? '-' }}</td>
                                            <td>{{ $k->pekerjaan_sekolah ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Checklist Dokumen PDF -->
            <div class="card card-custom">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-earmark-pdf-fill me-2 text-danger"></i> Checklist Dokumen Pensiun (PDF Privat, Maks. 2 MB)</span>
                    @can('submit', $pengajuan)
                        <form action="{{ route('pensiun.submit', $pengajuan) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-pn-primary" {{ $pengajuan->isAllRequiredDocumentsUploaded() ? '' : 'disabled' }}>
                                <i class="bi bi-send-check-fill me-1"></i>
                                {{ $pengajuan->status_pengajuan === \App\Models\PengajuanPensiun::STATUS_PERBAIKAN ? 'Ajukan Ulang Berkas' : 'Ajukan ke Kepegawaian' }}
                            </button>
                        </form>
                    @endcan
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.84rem;">
                            <thead class="table-light">
                                <tr>
                                    <th width="36%">Nama Dokumen</th>
                                    <th width="14%">Status</th>
                                    <th width="20%">Berkas</th>
                                    <th width="30%">Unggah / Revisi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pengajuan->dokumen as $doc)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $doc->nama_dokumen }}
                                                @if($doc->is_wajib)
                                                    <span class="badge bg-danger ms-1" style="font-size: 0.62rem;">Wajib</span>
                                                @else
                                                    <span class="badge bg-secondary ms-1" style="font-size: 0.62rem;">Opsional</span>
                                                @endif
                                            </div>
                                            @if($doc->keterangan_dokumen)
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $doc->keterangan_dokumen }}</div>
                                            @endif
                                            @if($doc->catatan_verifikator)
                                                <div class="text-danger small mt-1"><i class="bi bi-chat-left-text me-1"></i>{{ $doc->catatan_verifikator }}</div>
                                            @endif
                                        </td>
                                        <td><span class="badge {{ $doc->status_badge_class }}">{{ $doc->status_label }}</span></td>
                                        <td>
                                            @if($doc->file_path)
                                                <div class="small text-truncate" style="max-width: 160px;" title="{{ $doc->original_filename }}">
                                                    <i class="bi bi-file-pdf text-danger"></i> {{ $doc->original_filename }}
                                                </div>
                                                <div class="text-muted" style="font-size: 0.7rem;">{{ $doc->file_size_formatted }}</div>
                                                <div class="mt-1">
                                                    <a href="{{ route('pensiun.dokumen.preview', [$pengajuan, $doc]) }}" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.7rem;">Preview</a>
                                                    <a href="{{ route('pensiun.dokumen.download', [$pengajuan, $doc]) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.7rem;">Unduh</a>
                                                </div>
                                            @else
                                                <span class="text-muted small">Belum diunggah</span>
                                            @endif
                                        </td>
                                        <td>
                                            @can('uploadDocument', $pengajuan)
                                                <form action="{{ route('pensiun.dokumen.upload', [$pengajuan, $doc]) }}" method="POST" enctype="multipart/form-data" class="d-flex gap-1">
                                                    @csrf
                                                    <input type="file" name="file" accept="application/pdf,.pdf" class="form-control form-control-sm" required>
                                                    <button type="submit" class="btn btn-sm {{ $doc->status_verifikasi === 'REVISI' ? 'btn-warning' : 'btn-outline-success' }} text-nowrap">
                                                        <i class="bi bi-upload"></i> {{ $doc->status_verifikasi === 'REVISI' ? 'Revisi' : 'Unggah' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small">Terkunci</span>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Tracking & Timeline -->
        <div class="col-lg-4">
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom">
                    <i class="bi bi-diagram-3-fill me-2 text-primary"></i> Tracking Eksternal (PT DIY / MA / BKN)
                </div>
                <div class="card-body p-3 small">
                    <div>No. Surat Pengantar: <strong>{{ $pengajuan->nomor_surat_pengantar ?? '-' }}</strong></div>
                    <div>Tgl Kirim PT Yogyakarta: <strong>{{ $pengajuan->tanggal_kirim_pt?->format('d-m-Y') ?? '-' }}</strong></div>
                    <div>No. Tracking SIASN BKN: <strong>{{ $pengajuan->nomor_tracking_siasn ?? '-' }}</strong></div>
                </div>
            </div>

            <div class="card card-custom">
                <div class="card-header card-header-custom">
                    <i class="bi bi-clock-history me-2 text-warning"></i> Timeline Log Audit Pensiun
                </div>
                <div class="card-body p-3">
                    @forelse($pengajuan->logApproval as $log)
                        <div class="border-start border-2 border-success ps-3 pb-3">
                            <div class="small fw-bold text-dark">{{ $statusLabels[$log->status_sesudah] ?? $log->status_sesudah }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                {{ $log->created_at->format('d-m-Y H:i') }} &bull; {{ $log->actor->name ?? 'Sistem' }} ({{ strtoupper($log->role_aktor) }})
                            </div>
                            @if($log->catatan)
                                <div class="small mt-1 bg-light p-2 rounded border">{{ $log->catatan }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="text-muted small">Belum ada log perubahan status.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
