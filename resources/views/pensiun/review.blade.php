@extends('layouts.app')

@section('title', 'Split-Screen Review Pensiun - ' . $pengajuan->nomor_registrasi)

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                <i class="bi bi-layout-split me-2 text-primary"></i>Verifikasi Dokumen Pensiun &mdash; {{ $pengajuan->nomor_registrasi }}
            </h4>
            <p class="text-secondary mb-0 small">
                {{ $pengajuan->pegawai->nama_lengkap }} ({{ $pengajuan->jenis_label }} | TMT {{ $pengajuan->tmt_pensiun?->format('d-m-Y') }})
                &bull; Status: <span class="badge {{ $pengajuan->status_badge_class }}">{{ $pengajuan->status_label }}</span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pensiun.pdf.dpcp', $pengajuan) }}" target="_blank" class="btn btn-outline-success btn-sm">Cetak DPCP</a>
            <a href="{{ route('pensiun.docx.dpcp', $pengajuan) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-word-fill me-1"></i>Word DPCP</a>
            <a href="{{ route('pensiun.pdf.pengantar', $pengajuan) }}" target="_blank" class="btn btn-outline-danger btn-sm">Surat Pengantar PT</a>
            <a href="{{ route('pensiun.docx.pengantar', $pengajuan) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-word-fill me-1"></i>Word Pengantar</a>
            <a href="{{ route('pensiun.pdf.pernyataan', $pengajuan) }}" target="_blank" class="btn btn-outline-dark btn-sm">Pernyataan Hukdis/Pidana</a>
            <a href="{{ route('pensiun.docx.pernyataan', $pengajuan) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-word-fill me-1"></i>Word Pernyataan</a>
            <a href="{{ route('pensiun.show', $pengajuan) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
        </div>
    </div>

    <div class="row g-3">
        <!-- Panel Kiri -->
        <div class="col-lg-5">
            <div class="card card-custom mb-3">
                <div class="card-header card-header-custom">
                    <i class="bi bi-list-check me-2 text-success"></i> Checklist Dokumen &amp; Catatan Verifikator
                </div>
                <div class="card-body p-2" style="max-height: 540px; overflow-y: auto;">
                    @foreach($pengajuan->dokumen as $doc)
                        <div class="border rounded p-2 mb-2 {{ $doc->status_verifikasi === 'REVISI' ? 'border-danger bg-danger-subtle' : ($doc->status_verifikasi === 'VALID' ? 'border-success bg-success-subtle' : 'bg-white') }}">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold small">
                                        {{ $doc->nama_dokumen }}
                                        @if($doc->is_wajib)<span class="badge bg-danger" style="font-size: 0.6rem;">Wajib</span>@endif
                                    </div>
                                    <span class="badge {{ $doc->status_badge_class }} mt-1">{{ $doc->status_label }}</span>
                                </div>
                                @if($doc->file_path)
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-preview-doc"
                                        data-url="{{ route('pensiun.dokumen.preview', [$pengajuan, $doc]) }}"
                                        data-title="{{ $doc->nama_dokumen }}">
                                        <i class="bi bi-eye"></i> Preview
                                    </button>
                                @else
                                    <span class="badge bg-light text-muted border">Belum Unggah</span>
                                @endif
                            </div>

                            @if($doc->file_path)
                                <form action="{{ route('pensiun.dokumen.verify', [$pengajuan, $doc]) }}" method="POST" class="mt-2 pt-2 border-top">
                                    @csrf
                                    <div class="mb-2">
                                        <input type="text" name="catatan_verifikator" class="form-control form-control-sm" value="{{ $doc->catatan_verifikator }}" placeholder="Catatan verifikator (wajib jika REVISI)">
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" name="status_verifikasi" value="VALID" class="btn btn-success btn-sm flex-fill"><i class="bi bi-check-lg"></i> Valid</button>
                                        <button type="submit" name="status_verifikasi" value="REVISI" class="btn btn-danger btn-sm flex-fill"><i class="bi bi-arrow-repeat"></i> Revisi</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card card-custom">
                <div class="card-header card-header-custom small fw-bold">
                    <i class="bi bi-send-fill me-2 text-primary"></i> Keputusan Tahap Operator Kepegawaian
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('pensiun.transition', $pengajuan) }}" method="POST" class="mb-2">
                        @csrf
                        <input type="hidden" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG }}">
                        <div class="mb-2">
                            <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan pengantar ke Kasubag (opsional)">
                        </div>
                        <button type="submit" class="btn btn-pn-primary btn-sm w-100" {{ $pengajuan->isAllRequiredDocumentsValid() ? '' : 'disabled' }}>
                            <i class="bi bi-forward-fill me-1"></i> Teruskan ke Persetujuan Kasubag
                        </button>
                    </form>

                    <form action="{{ route('pensiun.transition', $pengajuan) }}" method="POST" class="border-top pt-2 mt-2">
                        @csrf
                        <input type="hidden" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_PERBAIKAN }}">
                        <div class="mb-2">
                            <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Catatan dokumen yang perlu diperbaiki pegawai..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm w-100">
                            <i class="bi bi-arrow-return-left me-1"></i> Kembalikan untuk Perbaikan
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
                        <a id="pdfOpenNewTab" href="{{ route('pensiun.dokumen.preview', [$pengajuan, $firstUploadedDoc]) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0">Buka Tab Baru</a>
                    @endif
                </div>
                <div class="card-body p-2">
                    @if($firstUploadedDoc)
                        <iframe id="pdfPreviewFrame" src="{{ route('pensiun.dokumen.preview', [$pengajuan, $firstUploadedDoc]) }}" style="width: 100%; height: 700px; border: 1px solid #dee2e6; border-radius: 6px;"></iframe>
                    @else
                        <div class="text-center text-muted py-5">Belum ada berkas PDF yang diunggah.</div>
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
