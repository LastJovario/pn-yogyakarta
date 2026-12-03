<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pengantar Usul KPPI - {{ $pegawai->nama_lengkap }}</title>
    <style>
        @page { margin: 1.5cm 2cm 1.5cm 2cm; size: a4 portrait; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.3; color: #000000; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5pt; }
        .header-table td { vertical-align: top; }
        .paragraf { text-align: justify; text-indent: 32px; margin: 8px 0; font-size: 10.5pt; }
        .data-table { width: 100%; border-collapse: collapse; margin: 10px 0 12px 0; font-size: 10pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        .data-table th { background-color: #f0f0f0; text-align: center; }
        .checklist { margin: 4px 0 12px 18px; padding: 0; font-size: 10pt; }
        .ttd-table { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 10.5pt; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    @include('components.surat.kop', ['marginBottom' => '14px'])

    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 75px;">Nomor</td>
                        <td style="width: 12px;">:</td>
                        <td><strong>{{ $nomor_surat }}</strong></td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td>1 (satu) berkas</td>
                    </tr>
                    <tr>
                        <td>Perihal</td>
                        <td>:</td>
                        <td>
                            <strong><u>Usul Kenaikan Pangkat Penyesuaian Ijazah (KPPI)</u></strong><br>
                            Periode TMT {{ $periode_tmt_formatted }}<br>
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
        Dengan hormat, bersama ini kami sampaikan usulan Kenaikan Pangkat Pilihan Penyesuaian Ijazah (KPPI)
        berdasarkan PP Nomor 99 Tahun 2000 jo. PP Nomor 12 Tahun 2002 Pasal 18, Peraturan Kepala BKN Nomor 33 Tahun 2011,
        dan Peraturan BKN Nomor 4 Tahun 2025 untuk periode TMT <strong>{{ $periode_tmt_formatted }}</strong>
        (Nomor Registrasi: <strong>{{ $pengajuan->nomor_registrasi }}</strong>), atas nama pegawai Pengadilan Negeri Yogyakarta sebagai berikut:
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="27%">Nama / NIP</th>
                <th width="22%">Jabatan / Kategori</th>
                <th width="18%">Pangkat/Golongan<br>(Lama &rarr; Usulan)</th>
                <th width="28%">Ijazah Baru / Perguruan Tinggi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align: center;">1.</td>
                <td>
                    <strong>{{ $pegawai->nama_lengkap }}</strong><br>
                    NIP. {{ $pegawai->nip_formatted }}
                </td>
                <td>
                    {{ $pegawai->jabatan }}<br>
                    <em>({{ $pengajuan->kategori_jabatan_snapshot }})</em><br>
                    {{ $pegawai->unit_kerja }}
                </td>
                <td style="text-align: center;">
                    {{ $pegawai->pangkat }} ({{ $pengajuan->golongan_asal }})<br>
                    &darr;<br>
                    <strong>{{ $target_pangkat }} ({{ $pengajuan->golongan_tujuan }})</strong>
                </td>
                <td>
                    <strong>{{ $pengajuan->jenjang_label }}</strong> &mdash; {{ $pengajuan->program_studi }}<br>
                    {{ $pengajuan->nama_perguruan_tinggi }} (Akreditasi: {{ $pengajuan->akreditasi_prodi }})<br>
                    No. Ijazah: {{ $pengajuan->nomor_ijazah }}
                </td>
            </tr>
        </tbody>
    </table>

    <div style="font-size: 10.5pt; margin-bottom: 4px;">
        Kelengkapan berkas pendukung yang telah diverifikasi oleh Sub Bagian Kepegawaian PN Yogyakarta:
    </div>
    <ol class="checklist">
        @foreach($pengajuan->dokumen->where('is_wajib', true) as $doc)
            <li>{{ $doc->nama_dokumen }} ({{ $doc->status_label }})</li>
        @endforeach
    </ol>

    <p class="paragraf">
        Demikian usulan ini kami sampaikan untuk dapat diproses dan diteruskan kepada Direktorat Jenderal Badan Peradilan Umum /
        Biro Kepegawaian Mahkamah Agung RI serta SIASN BKN sesuai ketentuan yang berlaku. Atas perhatian dan perkenan Bapak/Ibu, kami ucapkan terima kasih.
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
