<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pernyataan Bebas Hukdis &amp; Pidana - {{ $pegawai->nama_lengkap }}</title>
    <style>
        @page { margin: 1.5cm 2cm; size: a4 portrait; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.35; color: #000; }
        .judul { text-align: center; font-weight: bold; font-size: 11.5pt; text-decoration: underline; }
        .nomor { text-align: center; font-weight: bold; font-size: 10.5pt; margin-bottom: 14px; }
        .info-table { width: 100%; border-collapse: collapse; margin: 6px 0 10px 18px; font-size: 10.5pt; }
        .info-table td { vertical-align: top; padding: 2px 0; }
        .paragraf { text-align: justify; margin: 8px 0; font-size: 10.5pt; }
        .ttd-table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 10.5pt; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    @include('components.surat.kop', ['marginBottom' => '14px'])

    <div class="judul">SURAT PERNYATAAN TIDAK PERNAH DIJATUHI HUKUMAN DISIPLIN</div>
    <div class="judul" style="margin-bottom: 2px;">DAN TIDAK SEDANG DALAM PROSES PIDANA</div>
    <div class="nomor">Nomor: {{ $nomor_surat }}</div>

    <p class="paragraf">Yang bertanda tangan di bawah ini:</p>
    <table class="info-table">
        <tr><td width="30%">Nama</td><td width="3%">:</td><td><strong>{{ $nama_pejabat }}</strong></td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ $nip_pejabat }}</td></tr>
        <tr><td>Pangkat / Gol. Ruang</td><td>:</td><td>{{ $pangkat_pejabat }}</td></tr>
        <tr><td>Jabatan</td><td>:</td><td>{{ $jabatan_pejabat }}</td></tr>
    </table>

    <p class="paragraf">dengan ini menyatakan dengan sesungguhnya bahwa Pegawai Negeri Sipil tersebut di bawah ini:</p>
    <table class="info-table">
        <tr><td width="30%">Nama</td><td width="3%">:</td><td><strong>{{ $pegawai->nama_lengkap }}</strong></td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ $pegawai->nip_formatted }}</td></tr>
        <tr><td>Pangkat / Gol. Ruang</td><td>:</td><td>{{ $pegawai->pangkat }} ({{ $pegawai->golongan }})</td></tr>
        <tr><td>Jabatan</td><td>:</td><td>{{ $pegawai->jabatan }}</td></tr>
        <tr><td>Unit Kerja</td><td>:</td><td>{{ $pegawai->unit_kerja }}, Pengadilan Negeri Yogyakarta Kelas I A Khusus</td></tr>
    </table>

    <p class="paragraf">
        dalam 1 (satu) tahun terakhir <strong>tidak pernah dijatuhi hukuman disiplin tingkat sedang maupun tingkat berat</strong>
        serta <strong>tidak sedang menjalani proses pidana atau pernah dipidana penjara</strong> berdasarkan putusan pengadilan yang telah
        berkekuatan hukum tetap karena melakukan tindak pidana kejahatan jabatan atau tindak pidana kejahatan yang ada hubungannya dengan jabatan.
    </p>

    <p class="paragraf">
        Demikian Surat Pernyataan ini dibuat dengan sesungguhnya sebagai kelengkapan usul {{ $pengajuan->jenis_label }}
        (No. Registrasi: {{ $pengajuan->nomor_registrasi }}) untuk dipergunakan sebagaimana mestinya.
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
