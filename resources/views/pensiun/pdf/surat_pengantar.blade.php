<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pengantar Usul Pensiun - {{ $pegawai->nama_lengkap }}</title>
    <style>
        @page { margin: 1.5cm 2cm; size: a4 portrait; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.3; color: #000; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5pt; }
        .header-table td { vertical-align: top; }
        .paragraf { text-align: justify; text-indent: 32px; margin: 8px 0; font-size: 10.5pt; }
        .data-table { width: 100%; border-collapse: collapse; margin: 10px 0 12px 0; font-size: 10pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        .data-table th { background-color: #f0f0f0; text-align: center; }
        .ttd-table { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 10.5pt; page-break-inside: avoid; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    @include('components.surat.kop', ['marginBottom' => '14px'])

    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr><td style="width: 75px;">Nomor</td><td style="width: 12px;">:</td><td><strong>{{ $nomor_surat }}</strong></td></tr>
                    <tr><td>Lampiran</td><td>:</td><td>1 (satu) berkas</td></tr>
                    <tr>
                        <td>Perihal</td><td>:</td>
                        <td>
                            <strong><u>Usul Pemberhentian &amp; Pemberian Pensiun PNS</u></strong><br>
                            ({{ $pengajuan->jenis_label }})<br>
                            a.n. {{ $pegawai->nama_lengkap }}
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 45%; padding-left: 18px;">
                Yogyakarta, {{ $tanggal_surat_formatted }}<br><br>
                Kepada Yth.<br>
                <strong>Ketua Pengadilan Tinggi Yogyakarta</strong><br>
                u.p. Kepala Bagian Perencanaan dan Kepegawaian<br>
                di -<br>
                &nbsp;&nbsp;&nbsp;&nbsp;<strong><u>Y O G Y A K A R T A</u></strong>
            </td>
        </tr>
    </table>

    <p class="paragraf">
        Dengan hormat, bersama ini kami sampaikan usulan Pemberhentian dengan Hormat dan Pemberian Pensiun PNS
        ({{ $pengajuan->jenis_label }}) berdasarkan UU Nomor 11 Tahun 1969, UU Nomor 20 Tahun 2023, PP Nomor 11 Tahun 2017,
        UU Nomor 49 Tahun 2009, dan Peraturan BKN Nomor 3 Tahun 2020 (Nomor Registrasi: <strong>{{ $pengajuan->nomor_registrasi }}</strong>),
        atas nama pegawai Pengadilan Negeri Yogyakarta sebagai berikut:
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="28%">Nama / NIP</th>
                <th width="25%">Pangkat / Golongan &amp; Jabatan</th>
                <th width="17%">BUP / TMT Pensiun</th>
                <th width="25%">Masa Kerja &amp; Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align: center;">1.</td>
                <td><strong>{{ $pegawai->nama_lengkap }}</strong><br>NIP. {{ $pegawai->nip_formatted }}</td>
                <td>{{ $pegawai->pangkat }} ({{ $pegawai->golongan }})<br>{{ $pegawai->jabatan }}<br>{{ $pegawai->unit_kerja }}</td>
                <td style="text-align: center;">BUP {{ $pengajuan->bup_usia }} Th<br><strong>{{ $tmt_pensiun_formatted }}</strong></td>
                <td>MK: {{ $pengajuan->masa_kerja_tahun }} Th {{ $pengajuan->masa_kerja_bulan }} Bln<br>{{ $pengajuan->dasar_hukum_bup }}</td>
            </tr>
        </tbody>
    </table>

    <p class="paragraf">
        Demikian usulan pensiun ini kami sampaikan agar dapat diteruskan kepada Direktorat Jenderal Badan Peradilan Umum /
        Biro Kepegawaian Mahkamah Agung RI dan Badan Kepegawaian Negara (SIASN BKN) untuk penetapan Keputusan Pensiun.
        Atas perhatian dan perkenan Bapak/Ibu, kami ucapkan terima kasih.
    </p>

    <table class="ttd-table">
        <tr>
            <td style="width: 46%;"></td>
            <td style="width: 54%; text-align: center;">
                <strong>KETUA PENGADILAN NEGERI YOGYAKARTA,</strong>
                <br><br><br><br>
                <div class="ttd-nama">{{ $nama_pejabat }}</div>
                <div>NIP. {{ $nip_pejabat }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
