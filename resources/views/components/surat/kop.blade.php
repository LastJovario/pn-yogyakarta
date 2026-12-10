@php
    $letterhead = app(\App\Services\SuratLetterheadService::class);
    $kopSuratSrc = $letterhead->toBase64DataUri();
    $isLandscape = (bool) ($landscape ?? false);
    $marginBottom = $marginBottom ?? ($isLandscape ? '10px' : '12px');
    $kopClass = $isLandscape ? 'kop-surat kop-surat-landscape' : 'kop-surat';
@endphp
<div class="kop-surat-wrapper" style="width: 100%; text-align: center; margin: 0; padding: 0;">
    <img
        src="{{ $kopSuratSrc }}"
        class="{{ $kopClass }}"
        @style([
            'display: block',
            'width: 100%',
            'max-width: ' . ($isLandscape ? '190mm' : '100%'),
            'height: auto',
            'margin: 0 auto ' . $marginBottom . ' auto',
        ])
        alt="Kop Surat Pengadilan Negeri Yogyakarta"
    >
</div>
