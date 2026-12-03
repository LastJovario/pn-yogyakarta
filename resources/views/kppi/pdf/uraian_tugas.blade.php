<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keterangan Uraian Tugas - {{ $pegawai->nama_lengkap }}</title>
    <style>
        @page { margin: 1.5cm 2cm 1.5cm 2cm; size: a4 portrait; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.3; color: #000000; }
        .judul { text-align: center; font-weight: bold; font-size: 12pt; text-decoration: underline; margin-bottom: 2px; }
        .nomor { text-align: center; font-weight: bold; font-size: 10.5pt; margin-bottom: 14px; }
        .info-table { width: 100%; border-collapse: collapse; margin: 6px 0 10px 18px; font-size: 10.5pt; }
        .info-table td { vertical-align: top; padding: 2px 0; }
        .paragraf { text-align: justify; margin: 8px 0; font-size: 10.5pt; }
        .uraian-list { margin: 6px 0 12px 24px; padding: 0; font-size: 10.5pt; text-align: justify; }
        .uraian-list li { margin-bottom: 4px; }
        .ttd-table { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 10.5pt; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    @include('components.surat.kop', ['marginBottom' => '14px'])

    <div class="judul">SURAT KETERANGAN URAIAN TUGAS</div>
    <div class="nomor">Nomor: {{ $nomor_surat }}</div>

    <p class="paragraf">Yang bertanda tangan di bawah ini:</p>
    <table class="info-table">
        <tr><td width="30%">Nama</td><td width="3%">:</td><td><strong>{{ $nama_pejabat }}</strong></td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ $nip_pejabat }}</td></tr>
        <tr><td>Pangkat / Gol. Ruang</td><td>:</td><td>{{ $pangkat_pejabat }}</td></tr>
        <tr><td>Jabatan</td><td>:</td><td>{{ $jabatan_pejabat }}</td></tr>
        <tr><td>Unit Kerja</td><td>:</td><td>Pengadilan Negeri Yogyakarta Kelas I A Khusus</td></tr>
    </table>

    <p class="paragraf">Dengan ini menerangkan bahwa Pegawai Negeri Sipil di bawah ini:</p>
    <table class="info-table">
        <tr><td width="30%">Nama</td><td width="3%">:</td><td><strong>{{ $pegawai->nama_lengkap }}</strong></td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ $pegawai->nip_formatted }}</td></tr>
        <tr><td>Pangkat / Gol. Ruang</td><td>:</td><td>{{ $pegawai->pangkat }} ({{ $pegawai->golongan }})</td></tr>
        <tr><td>Jabatan / Kategori</td><td>:</td><td>{{ $pegawai->jabatan }} ({{ $pengajuan->kategori_jabatan_snapshot }})</td></tr>
        <tr><td>Unit Kerja</td><td>:</td><td>{{ $pegawai->unit_kerja }}, Pengadilan Negeri Yogyakarta</td></tr>
        <tr><td>Ijazah Baru Diperoleh</td><td>:</td><td>{{ $pengajuan->jenjang_label }} &mdash; {{ $pengajuan->program_studi }}, {{ $pengajuan->nama_perguruan_tinggi }} (No. {{ $pengajuan->nomor_ijazah }}, Tgl. {{ $tanggal_ijazah_formatted }})</td></tr>
    </table>

    <p class="paragraf">
        Benar yang bersangkutan melaksanakan tugas pada Pengadilan Negeri Yogyakarta yang memiliki keterkaitan langsung
        dengan bidang pendidikan pada ijazah yang diperoleh, dengan uraian tugas sebagai berikut:
    </p>

    <ol class="uraian-list">
        @foreach($uraian_list as $poin)
            <li>{{ $poin }}</li>
        @endforeach
    </ol>

    <p class="paragraf">
        Demikian Surat Keterangan Uraian Tugas ini dibuat dengan sebenarnya sebagai kelengkapan persyaratan
        usul Kenaikan Pangkat Penyesuaian Ijazah (KPPI) sesuai Peraturan Kepala BKN Nomor 33 Tahun 2011 dan PP Nomor 99 Tahun 2000 jo. PP Nomor 12 Tahun 2002.
    </p>

    <table class="ttd-table">
        <tr>
            <td style="width: 46%;"></td>
            <td style="width: 54%; text-align: center;">
                Yogyakarta, {{ $tanggal_surat_formatted }}<br>
                <strong>KETUA PENGADILAN NEGERI YOGYAKARTA,</strong>
                <br><br><br><br>
                <div class="ttd-nama">{{ $nama_pejabat }}</div>
                <div>NIP. {{ $nip_pejabat }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
