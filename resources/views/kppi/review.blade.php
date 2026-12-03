@extends('layouts.app')

@section('title', 'Split-Screen Verifikasi Operator - ' . $pengajuan->nomor_registrasi)

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                <i class="bi bi-layout-split me-2 text-primary"></i>Verifikasi Dokumen KPPI &mdash; {{ $pengajuan->nomor_registrasi }}
            </h4>
            <p class="text-secondary mb-0 small">
                {{ $pengajuan->pegawai->nama_lengkap }} ({{ $pengajuan->golongan_asal }} &rarr; {{ $pengajuan->golongan_tujuan }} | {{ $pengajuan->kategori_jabatan_snapshot }})
                &bull; Status: <span class="badge {{ $pengajuan->status_badge_class }}">{{ $pengajuan->status_label }}</span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('kppi.pdf.pengantar', $pengajuan) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Surat Pengantar PT
            </a>
            <a href="{{ route('kppi.docx.pengantar', $pengajuan) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-word-fill me-1"></i> Word Pengantar
            </a>
            <a href="{{ route('kppi.pdf.uraian-tugas', $pengajuan) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-file-text-fill me-1"></i> Surat Uraian Tugas
            </a>
            <a href="{{ route('kppi.docx.uraian-tugas', $pengajuan) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-word-fill me-1"></i> Word Uraian Tugas
            </a>
            <a href="{{ route('kppi.show', $pengajuan) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Detail
            </a>
        </div>
    </div>

    <div class="row g-3">
        <!-- Panel Kiri: Checklist Dokumen, Verifikasi & Keputusan Operator -->
        <div class="col-lg-5">
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom">
                    <i class="bi bi-list-check me-2 text-success"></i> Daftar Dokumen &amp; Status Verifikasi
                </div>
                <div class="card-body p-2" style="max-height: 540px; overflow-y: auto;">
                    @foreach($pengajuan->dokumen as $doc)
                        <div class="border rounded p-2 mb-2 {{ $doc->status_verifikasi === 'REVISI' ? 'border-danger bg-danger-subtle' : ($doc->status_verifikasi === 'VALID' ? 'border-success bg-success-subtle' : 'bg-white') }}">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold small">
                                        {{ $doc->nama_dokumen }}
                                        @if($doc->is_wajib)
                                            <span class="badge bg-danger" style="font-size: 0.62rem;">Wajib</span>
                                        @endif
                                    </div>
                                    <span class="badge {{ $doc->status_badge_class }} mt-1">{{ $doc->status_label }}</span>
                                </div>
                                @if($doc->file_path)
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-preview-doc"
                                        data-url="{{ route('kppi.dokumen.preview', [$pengajuan, $doc]) }}"
                                        data-title="{{ $doc->nama_dokumen }}">
                                        <i class="bi bi-eye"></i> Lihat PDF
                                    </button>
                                @else
                                    <span class="badge bg-light text-muted border">Belum Unggah</span>
                                @endif
                            </div>

                            @if($doc->file_path)
                                <form action="{{ route('kppi.dokumen.verify', [$pengajuan, $doc]) }}" method="POST" class="mt-2 pt-2 border-top">
                                    @csrf
                                    <div class="mb-2">
                                        <input type="text" name="catatan_verifikator" class="form-control form-control-sm"
                                            value="{{ $doc->catatan_verifikator }}"
                                            placeholder="Catatan verifikator (wajib diisi jika REVISI)">
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" name="status_verifikasi" value="VALID" class="btn btn-success btn-sm flex-fill">
                                            <i class="bi bi-check-lg"></i> Valid
                                        </button>
                                        <button type="submit" name="status_verifikasi" value="REVISI" class="btn btn-danger btn-sm flex-fill">
                                            <i class="bi bi-arrow-repeat"></i> Revisi
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Aksi Transisi Operator -->
            <div class="card card-custom">
                <div class="card-header card-header-custom small fw-bold">
                    <i class="bi bi-send-fill me-2 text-primary"></i> Keputusan Tahap Operator Kepegawaian
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('kppi.transition', $pengajuan) }}" method="POST" class="mb-2">
                        @csrf
                        <input type="hidden" name="target_status" value="{{ \App\Models\PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG }}">
                        <div class="mb-2">
                            <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan pengantar ke Kasubag Kepegawaian (opsional)">
                        </div>
                        <button type="submit" class="btn btn-pn-primary btn-sm w-100" {{ $pengajuan->isAllRequiredDocumentsValid() ? '' : 'disabled' }}>
                            <i class="bi bi-forward-fill me-1"></i> Teruskan ke Persetujuan Kasubag
                        </button>
                        @if(!$pengajuan->isAllRequiredDocumentsValid())
                            <small class="text-muted d-block mt-1">Semua dokumen wajib harus berstatus <strong>VALID</strong> agar dapat diteruskan ke Kasubag.</small>
                        @endif
                    </form>

                    <form action="{{ route('kppi.transition', $pengajuan) }}" method="POST" class="border-top pt-2 mt-2">
                        @csrf
                        <input type="hidden" name="target_status" value="{{ \App\Models\PengajuanKppi::STATUS_PERBAIKAN }}">
                        <div class="mb-2">
                            <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Tuliskan alasan/daftar berkas yang harus diperbaiki pegawai..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm w-100">
                            <i class="bi bi-arrow-return-left me-1"></i> Kembalikan ke Pegawai (Perbaikan)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel Kanan: Preview PDF -->
        <div class="col-lg-7">
            <div class="card card-custom h-100">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <span id="pdfPreviewTitle">
                        <i class="bi bi-file-earmark-pdf-fill me-2 text-danger"></i>
                        {{ $firstUploadedDoc ? $firstUploadedDoc->nama_dokumen : 'Preview Dokumen PDF' }}
                    </span>
                    @if($firstUploadedDoc)
                        <a id="pdfOpenNewTab" href="{{ route('kppi.dokumen.preview', [$pengajuan, $firstUploadedDoc]) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0">
                            <i class="bi bi-box-arrow-up-right"></i> Buka Tab Baru
                        </a>
                    @endif
                </div>
                <div class="card-body p-2">
                    @if($firstUploadedDoc)
                        <iframe id="pdfPreviewFrame"
                            src="{{ route('kppi.dokumen.preview', [$pengajuan, $firstUploadedDoc]) }}"
                            style="width: 100%; height: 700px; border: 1px solid #dee2e6; border-radius: 6px;"></iframe>
                    @else
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-file-earmark-x fs-1 d-block mb-2"></i>
                            Belum ada berkas PDF yang diunggah pada pengajuan ini.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.btn-preview-doc').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url = this.getAttribute('data-url');
            const title = this.getAttribute('data-title');
            const frame = document.getElementById('pdfPreviewFrame');
            const titleEl = document.getElementById('pdfPreviewTitle');
            const openBtn = document.getElementById('pdfOpenNewTab');

            if (frame) frame.src = url;
            if (titleEl) titleEl.innerHTML = '<i class="bi bi-file-earmark-pdf-fill me-2 text-danger"></i> ' + title;
            if (openBtn) openBtn.href = url;
        });
    });
</script>
@endpush
