@extends('layouts.app')

@section('title', 'Detail Pengajuan KPPI - ' . $pengajuan->nomor_registrasi)

@section('content')
<div class="container-fluid p-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="fw-bold mb-0 font-monospace" style="color: var(--pn-primary-dark);">{{ $pengajuan->nomor_registrasi }}</h4>
                <span class="badge {{ $pengajuan->status_badge_class }} px-2 py-1">{{ $pengajuan->status_label }}</span>
            </div>
            <p class="text-secondary mb-0 small mt-1">
                Pengajuan KPPI a.n. <strong>{{ $pengajuan->pegawai->nama_lengkap }}</strong> (NIP. {{ $pengajuan->pegawai->nip_formatted }})
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('verify', $pengajuan)
                <a href="{{ route('kppi.review', $pengajuan) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-layout-split me-1"></i> Split-Screen Review Operator
                </a>
            @endcan
            @can('generatePdf', $pengajuan)
                <a href="{{ route('kppi.pdf.pengantar', $pengajuan) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak Surat Pengantar PT
                </a>
                <a href="{{ route('kppi.docx.pengantar', $pengajuan) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word Pengantar PT
                </a>
                <a href="{{ route('kppi.pdf.uraian-tugas', $pengajuan) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-file-text-fill me-1"></i> Cetak Surat Uraian Tugas
                </a>
                <a href="{{ route('kppi.docx.uraian-tugas', $pengajuan) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-file-earmark-word-fill me-1"></i> Unduh Word Uraian Tugas
                </a>
            @endcan
            <a href="{{ route('kppi.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    @if($pengajuan->status_pengajuan === \App\Models\PengajuanKppi::STATUS_PERBAIKAN && $pengajuan->catatan_revisi)
        <div class="alert alert-warning border-warning">
            <div class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Catatan Perbaikan dari Verifikator:</div>
            <div class="small mt-1">{{ $pengajuan->catatan_revisi }}</div>
        </div>
    @endif

    @if(!empty($pengajuan->ringkasan_evaluasi['warnings']))
        <div class="alert alert-info py-2 small">
            <div class="fw-bold mb-1"><i class="bi bi-info-circle-fill me-1"></i> Catatan Ketentuan Kategori &amp; Regulasi:</div>
            <ul class="mb-0 ps-3">
                @foreach($pengajuan->ringkasan_evaluasi['warnings'] as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <!-- Kolom Kiri: Info & Dokumen -->
        <div class="col-lg-8">
            <!-- Ringkasan Usulan -->
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom">
                    <i class="bi bi-person-lines-fill me-2 text-success"></i> Ringkasan Usulan KPPI
                </div>
                <div class="card-body p-3">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr><td class="text-muted" width="42%">Nama Pegawai</td><td><strong>{{ $pengajuan->pegawai->nama_lengkap }}</strong></td></tr>
                                <tr><td class="text-muted">NIP</td><td>{{ $pengajuan->pegawai->nip_formatted }}</td></tr>
                                <tr><td class="text-muted">Kategori Jabatan</td><td><span class="badge badge-pn">{{ $pengajuan->kategori_jabatan_snapshot }}</span></td></tr>
                                <tr><td class="text-muted">Jabatan / Unit</td><td>{{ $pengajuan->pegawai->jabatan }} &mdash; {{ $pengajuan->pegawai->unit_kerja }}</td></tr>
                                <tr><td class="text-muted">Golongan Usulan</td><td><strong>{{ $pengajuan->golongan_asal }}</strong> &rarr; <strong class="text-success">{{ $pengajuan->golongan_tujuan }} ({{ $targetPangkat }})</strong></td></tr>
                                <tr><td class="text-muted">Periode TMT Usulan</td><td><strong class="text-primary">{{ $pengajuan->periode_tmt_usulan?->format('d-m-Y') }}</strong></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr><td class="text-muted" width="42%">Jenjang Baru</td><td><strong>{{ $pengajuan->jenjang_label }}</strong></td></tr>
                                <tr><td class="text-muted">Perguruan Tinggi</td><td>{{ $pengajuan->nama_perguruan_tinggi }}</td></tr>
                                <tr><td class="text-muted">Program Studi</td><td>{{ $pengajuan->program_studi }} (Akreditasi: {{ $pengajuan->akreditasi_prodi }})</td></tr>
                                <tr><td class="text-muted">No. / Tgl Ijazah</td><td>{{ $pengajuan->nomor_ijazah }} / {{ $pengajuan->tanggal_ijazah?->format('d-m-Y') }}</td></tr>
                                <tr><td class="text-muted">Pembiayaan / UPKP</td><td>{{ $pengajuan->pembiayaan_label }} &bull; <strong>{{ $pengajuan->wajib_upkp ? 'Wajib UPKP' : 'Bebas UPKP' }}</strong></td></tr>
                                <tr><td class="text-muted">SKP 2 Tahun</td><td>Th 1: <strong>{{ $pengajuan->nilai_skp_tahun_1 }}</strong> | Th 2: <strong>{{ $pengajuan->nilai_skp_tahun_2 }}</strong></td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Checklist Unggah PDF Dinamis -->
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-earmark-pdf-fill me-2 text-danger"></i> Checklist Dokumen PDF (Maks. 2 MB per berkas)</span>
                    @can('submit', $pengajuan)
                        <form action="{{ route('kppi.submit', $pengajuan) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-pn-primary"
                                {{ $pengajuan->isAllRequiredDocumentsUploaded() ? '' : 'disabled' }}>
                                <i class="bi bi-send-check-fill me-1"></i>
                                {{ $pengajuan->status_pengajuan === \App\Models\PengajuanKppi::STATUS_PERBAIKAN ? 'Ajukan Ulang Berkas' : 'Ajukan ke Kepegawaian' }}
                            </button>
                        </form>
                    @endcan
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th width="34%">Nama Dokumen</th>
                                    <th width="16%">Status</th>
                                    <th width="20%">Berkas Tersimpan</th>
                                    <th width="30%">Unggah / Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pengajuan->dokumen as $doc)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $doc->nama_dokumen }}
                                                @if($doc->is_wajib)
                                                    <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">Wajib</span>
                                                @else
                                                    <span class="badge bg-secondary ms-1" style="font-size: 0.65rem;">Opsional</span>
                                                @endif
                                            </div>
                                            @if($doc->keterangan_dokumen)
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $doc->keterangan_dokumen }}</div>
                                            @endif
                                            @if($doc->catatan_verifikator)
                                                <div class="text-danger small mt-1">
                                                    <i class="bi bi-chat-left-text me-1"></i>Catatan: {{ $doc->catatan_verifikator }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $doc->status_badge_class }}">{{ $doc->status_label }}</span>
                                        </td>
                                        <td>
                                            @if($doc->file_path)
                                                <div class="small text-truncate" style="max-width: 170px;" title="{{ $doc->original_filename }}">
                                                    <i class="bi bi-file-pdf text-danger"></i> {{ $doc->original_filename }}
                                                </div>
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $doc->file_size_formatted }}</div>
                                                <div class="mt-1">
                                                    <a href="{{ route('kppi.dokumen.preview', [$pengajuan, $doc]) }}" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.72rem;">Preview</a>
                                                    <a href="{{ route('kppi.dokumen.download', [$pengajuan, $doc]) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;">Unduh</a>
                                                </div>
                                            @else
                                                <span class="text-muted small">Belum ada berkas</span>
                                            @endif
                                        </td>
                                        <td>
                                            @can('uploadDocument', $pengajuan)
                                                <form action="{{ route('kppi.dokumen.upload', [$pengajuan, $doc]) }}" method="POST" enctype="multipart/form-data" class="d-flex gap-1 align-items-center">
                                                    @csrf
                                                    <input type="file" name="file" accept="application/pdf,.pdf" class="form-control form-control-sm" required>
                                                    <button type="submit" class="btn btn-sm {{ $doc->status_verifikasi === 'REVISI' ? 'btn-warning' : 'btn-outline-success' }} text-nowrap">
                                                        <i class="bi bi-upload"></i> {{ $doc->status_verifikasi === 'REVISI' ? 'Revisi' : 'Unggah' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small">Terkunci (sedang diproses)</span>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Dasar Hukum Evaluasi -->
            @if(!empty($pengajuan->dasar_hukum_evaluasi))
                <div class="card card-custom">
                    <div class="card-header card-header-custom small fw-bold">
                        <i class="bi bi-bank2 me-2 text-success"></i> Dasar Hukum &amp; Alur Instansi
                    </div>
                    <div class="card-body p-3">
                        <ul class="small mb-0 ps-3">
                            @foreach($pengajuan->dasar_hukum_evaluasi as $hukum)
                                <li>{{ $hukum }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Pelacakan Eksternal & Timeline Audit -->
        <div class="col-lg-4">
            <!-- Pelacakan Eksternal -->
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom">
                    <i class="bi bi-diagram-3-fill me-2 text-primary"></i> Pelacakan Alur Kepegawaian
                </div>
                <div class="card-body p-3 small">
                    @php
                        $steps = [
                            ['PN Yogyakarta (Verifikasi & Persetujuan)', in_array($pengajuan->status_pengajuan, ['DIAJUKAN','VERIFIKASI_OPERATOR','PERSETUJUAN_KASUBAG','PERSETUJUAN_PIMPINAN','DIKIRIM_PT_YOGYAKARTA','PROSES_MA_BKN','DISETUJUI'])],
                            ['Pengadilan Tinggi Yogyakarta', in_array($pengajuan->status_pengajuan, ['DIKIRIM_PT_YOGYAKARTA','PROSES_MA_BKN','DISETUJUI'])],
                            ['Ditjen Badilum / Biro Kepegawaian MA & SIASN BKN', in_array($pengajuan->status_pengajuan, ['PROSES_MA_BKN','DISETUJUI'])],
                            ['SK Kenaikan Pangkat Terbit', $pengajuan->status_pengajuan === 'DISETUJUI'],
                        ];
                    @endphp
                    <ul class="list-unstyled mb-2">
                        @foreach($steps as [$label, $done])
                            <li class="mb-2 d-flex align-items-center">
                                <i class="bi {{ $done ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }} me-2"></i>
                                <span class="{{ $done ? 'fw-semibold text-dark' : 'text-muted' }}">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="border-top pt-2">
                        <div>No. Surat Pengantar: <strong>{{ $pengajuan->nomor_surat_pengantar ?? '-' }}</strong></div>
                        <div>Tgl Kirim ke PT DIY: <strong>{{ $pengajuan->tanggal_kirim_pt?->format('d-m-Y') ?? '-' }}</strong></div>
                        <div>No. Tracking SIASN: <strong>{{ $pengajuan->nomor_tracking_siasn ?? '-' }}</strong></div>
                    </div>
                </div>
            </div>

            <!-- Timeline Log Audit -->
            <div class="card card-custom">
                <div class="card-header card-header-custom">
                    <i class="bi bi-clock-history me-2 text-warning"></i> Timeline Log Audit Status
                </div>
                <div class="card-body p-3">
                    @forelse($pengajuan->logApproval as $log)
                        <div class="border-start border-2 border-success ps-3 pb-3 position-relative">
                            <div class="small fw-bold text-dark">
                                {{ $statusLabels[$log->status_sesudah] ?? $log->status_sesudah }}
                            </div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                {{ $log->created_at->format('d-m-Y H:i') }} &bull;
                                {{ $log->actor->name ?? 'Sistem' }} ({{ strtoupper($log->role_aktor) }})
                            </div>
                            @if($log->status_sebelumnya)
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Dari: {{ $statusLabels[$log->status_sebelumnya] ?? $log->status_sebelumnya }}
                                </div>
                            @endif
                            @if($log->catatan)
                                <div class="small mt-1 bg-light p-2 rounded border">{{ $log->catatan }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="text-muted small">Belum ada riwayat perubahan status.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
