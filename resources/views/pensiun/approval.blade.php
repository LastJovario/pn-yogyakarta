@extends('layouts.app')

@section('title', 'Antrean Persetujuan & Tracking Pensiun')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--pn-primary-dark);">
                <i class="bi bi-shield-fill-check me-2 text-success"></i>Antrean Persetujuan &amp; Tracking Eksternal Pensiun
            </h4>
            <p class="text-secondary mb-0 small">
                Alur berjenjang: Operator &rarr; Kasubag &rarr; Pimpinan PN &rarr; Pengadilan Tinggi Yogyakarta &rarr; Ditjen Badilum / MA &rarr; SIASN BKN.
            </p>
        </div>
        <a href="{{ route('pensiun.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Daftar Pensiun</a>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'verifikasi' ? 'active fw-bold' : '' }}" href="{{ route('pensiun.approval.index', ['tab' => 'verifikasi']) }}">
                1. Verifikasi Operator <span class="badge bg-info text-dark ms-1">{{ $groups['verifikasi']->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'kasubag' ? 'active fw-bold' : '' }}" href="{{ route('pensiun.approval.index', ['tab' => 'kasubag']) }}">
                2. Persetujuan Kasubag <span class="badge bg-warning text-dark ms-1">{{ $groups['kasubag']->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'pimpinan' ? 'active fw-bold' : '' }}" href="{{ route('pensiun.approval.index', ['tab' => 'pimpinan']) }}">
                3. Persetujuan Pimpinan PN <span class="badge bg-primary ms-1">{{ $groups['pimpinan']->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'eksternal' ? 'active fw-bold' : '' }}" href="{{ route('pensiun.approval.index', ['tab' => 'eksternal']) }}">
                4. Tracking PT DIY / MA / SIASN <span class="badge bg-success ms-1">{{ $groups['eksternal']->count() }}</span>
            </a>
        </li>
    </ul>

    @php $currentList = $groups[$tab] ?? $groups['verifikasi']; @endphp

    <div class="card card-custom">
        <div class="card-body p-3">
            @forelse($currentList as $item)
                <div class="border rounded p-3 mb-3 bg-white">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="fw-bold font-monospace">{{ $item->nomor_registrasi }}</span>
                            <span class="badge {{ $item->status_badge_class }} ms-1">{{ $item->status_label }}</span>
                            <h6 class="fw-bold mb-0 mt-1">{{ $item->pegawai->nama_lengkap }} &mdash; {{ $item->jenis_label }}</h6>
                            <div class="small text-secondary">
                                {{ $item->kategori_jabatan_snapshot }} &bull; BUP {{ $item->bup_usia }} Th &bull; TMT Pensiun: <strong>{{ $item->tmt_pensiun?->format('d-m-Y') }}</strong>
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <a href="{{ route('pensiun.show', $item) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                            @can('verify', $item)
                                <a href="{{ route('pensiun.review', $item) }}" class="btn btn-outline-primary btn-sm">Review Berkas</a>
                            @endcan
                            @can('generatePdf', $item)
                                <a href="{{ route('pensiun.pdf.pengantar', $item) }}" target="_blank" class="btn btn-outline-danger btn-sm">Surat Pengantar</a>
                                <a href="{{ route('pensiun.docx.pengantar', $item) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-word-fill me-1"></i>Unduh Word</a>
                            @endcan
                        </div>
                    </div>

                    @if($tab === 'kasubag' && \Illuminate\Support\Facades\Gate::allows('approveKasubag', $item))
                        <form action="{{ route('pensiun.transition', $item) }}" method="POST" class="row g-2 align-items-end border-top pt-2 mt-2">
                            @csrf
                            <div class="col-md-6">
                                <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan Kasubag Kepegawaian">
                            </div>
                            <div class="col-md-6 d-flex gap-2">
                                <button type="submit" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_PERSETUJUAN_PIMPINAN }}" class="btn btn-pn-primary btn-sm flex-fill">Setujui &amp; Teruskan ke Pimpinan PN</button>
                                <button type="submit" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_PERBAIKAN }}" class="btn btn-warning btn-sm">Kembalikan</button>
                            </div>
                        </form>
                    @elseif($tab === 'pimpinan' && \Illuminate\Support\Facades\Gate::allows('approvePimpinan', $item))
                        <form action="{{ route('pensiun.transition', $item) }}" method="POST" class="row g-2 align-items-end border-top pt-2 mt-2">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label small mb-0">No. Surat Pengantar</label>
                                <input type="text" name="nomor_surat_pengantar" class="form-control form-control-sm" value="{{ $item->nomor_surat_pengantar }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-0">Tgl Kirim ke PT DIY</label>
                                <input type="date" name="tanggal_kirim_pt" class="form-control form-control-sm" value="{{ $item->tanggal_kirim_pt?->format('Y-m-d') ?? date('Y-m-d') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-0">Catatan Pimpinan</label>
                                <input type="text" name="catatan" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3 d-flex gap-1">
                                <button type="submit" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA }}" class="btn btn-pn-primary btn-sm flex-fill">Kirim ke PT DIY</button>
                                <button type="submit" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_PERBAIKAN }}" class="btn btn-warning btn-sm">Revisi</button>
                            </div>
                        </form>
                    @elseif($tab === 'eksternal' && \Illuminate\Support\Facades\Gate::allows('trackExternal', $item))
                        <form action="{{ route('pensiun.transition', $item) }}" method="POST" class="row g-2 align-items-end border-top pt-2 mt-2">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label small mb-0">No. Tracking SIASN</label>
                                <input type="text" name="nomor_tracking_siasn" class="form-control form-control-sm" value="{{ $item->nomor_tracking_siasn }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small mb-0">Catatan Progres Eksternal</label>
                                <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Progres PT DIY / Badilum / BKN">
                            </div>
                            <div class="col-md-4 d-flex gap-1">
                                @if($item->status_pengajuan === \App\Models\PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA)
                                    <button type="submit" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_PROSES_MA_BKN }}" class="btn btn-primary btn-sm flex-fill">Lanjut Proses MA / SIASN</button>
                                @elseif($item->status_pengajuan === \App\Models\PengajuanPensiun::STATUS_PROSES_MA_BKN)
                                    <button type="submit" name="target_status" value="{{ \App\Models\PengajuanPensiun::STATUS_DISETUJUI }}" class="btn btn-success btn-sm flex-fill">Tandai SK Pensiun Terbit</button>
                                @else
                                    <span class="badge bg-success p-2 w-100">Selesai &mdash; SK Pensiun Terbit</span>
                                @endif
                            </div>
                        </form>
                    @endif
                </div>
            @empty
                <div class="text-center text-muted py-4 small">Tidak ada pengajuan pensiun pada tahap ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
