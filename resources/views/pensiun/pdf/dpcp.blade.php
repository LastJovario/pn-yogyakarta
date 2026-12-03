<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>DPCP - {{ $pegawai->nama_lengkap }}</title>
    <style>
        @page { margin: 1.4cm 1.8cm; size: a4 portrait; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 10.5pt; line-height: 1.25; color: #000; }
        .judul { text-align: center; font-weight: bold; font-size: 11.5pt; text-decoration: underline; text-transform: uppercase; }
        .subjudul { text-align: center; font-size: 9.5pt; margin-bottom: 10px; }
        .section-title { font-weight: bold; background-color: #f0f4f1; border: 1px solid #000; padding: 3px 6px; margin-top: 8px; font-size: 10pt; }
        .info-table { width: 100%; border-collapse: collapse; font-size: 10pt; }
        .info-table td { border: 1px solid #000; padding: 3px 6px; vertical-align: top; }
        .fam-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-top: 0; }
        .fam-table th, .fam-table td { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
        .fam-table th { background-color: #f2f2f2; text-align: center; }
        .ttd-table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 10pt; page-break-inside: avoid; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    @include('components.surat.kop', ['marginBottom' => '12px'])

    <div class="judul">DATA PERORANGAN CALON PENERIMA PENSIUN (DPCP)</div>
    <div class="subjudul">Nomor Registrasi: {{ $pengajuan->nomor_registrasi }} &bull; Jenis: {{ $pengajuan->jenis_label }}</div>

    <div class="section-title">I. KETERANGAN PRIBADI &amp; KEPEGAWAIAN</div>
    <table class="info-table">
        <tr><td width="35%">1. Nama Lengkap</td><td width="65%"><strong>{{ $pegawai->nama_lengkap }}</strong></td></tr>
        <tr><td>2. NIP</td><td>{{ $pegawai->nip_formatted }}</td></tr>
        <tr><td>3. Tempat / Tanggal Lahir</td><td>{{ $pegawai->tempat_lahir ?? '-' }}, {{ $tanggal_lahir_formatted }}</td></tr>
        <tr><td>4. Pangkat / Golongan Ruang</td><td>{{ $pegawai->pangkat }} ({{ $pegawai->golongan }})</td></tr>
        <tr><td>5. Jabatan / Kategori</td><td>{{ $pegawai->jabatan }} ({{ $pengajuan->kategori_jabatan_snapshot }})</td></tr>
        <tr><td>6. Unit Kerja</td><td>{{ $pegawai->unit_kerja }}, Pengadilan Negeri Yogyakarta Kelas I A Khusus</td></tr>
        <tr><td>7. TMT CPNS</td><td>{{ $tmt_cpns_formatted }}</td></tr>
        <tr><td>8. Batas Usia Pensiun (BUP)</td><td>{{ $pengajuan->bup_usia }} Tahun ({{ $pengajuan->dasar_hukum_bup }})</td></tr>
        <tr><td>9. TMT Pensiun</td><td><strong>{{ $tmt_pensiun_formatted }}</strong></td></tr>
        <tr><td>10. Masa Kerja Pensiun (s.d. TMT)</td><td><strong>{{ $pengajuan->masa_kerja_tahun }} Tahun {{ $pengajuan->masa_kerja_bulan }} Bulan</strong></td></tr>
        <tr><td>11. Gaji Pokok Terakhir</td><td>{{ $pegawai->gaji_pokok_formatted }}</td></tr>
        <tr><td>12. Rekening Pembayaran Taspen</td><td>{{ $pengajuan->nomor_rekening_taspen }} {{ $pengajuan->nama_bank_taspen ? '- ' . $pengajuan->nama_bank_taspen : '' }}</td></tr>
        <tr><td>13. Alamat Setelah Pensiun</td><td>{{ $pengajuan->alamat_setelah_pensiun }}</td></tr>
    </table>

    <div class="section-title">II. SUSUNAN KELUARGA (ISTRI / SUAMI &amp; ANAK TERTANGGUNG)</div>
    <table class="fam-table">
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="14%">Hubungan</th>
                <th width="28%">Nama Lengkap</th>
                <th width="16%">Tanggal Lahir</th>
                <th width="14%">Tanggal Nikah</th>
                <th width="22%">Pekerjaan / Sekolah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($keluarga as $idx => $k)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}.</td>
                    <td style="text-align: center;">{{ $k->hubungan }}</td>
                    <td>{{ $k->nama }}</td>
                    <td style="text-align: center;">{{ $k->tanggal_lahir?->format('d-m-Y') }}</td>
                    <td style="text-align: center;">{{ $k->tanggal_nikah?->format('d-m-Y') ?? '-' }}</td>
                    <td>{{ $k->pekerjaan_sekolah ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align: center;">Tidak ada data tanggungan keluarga yang dicantumkan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td style="width: 48%; text-align: center;">
                Mengetahui,<br>
                <strong>KETUA PENGADILAN NEGERI YOGYAKARTA,</strong>
                <br><br><br><br>
                <div class="ttd-nama">{{ $nama_pejabat }}</div>
                <div>NIP. {{ $nip_pejabat }}</div>
            </td>
            <td style="width: 4%;"></td>
            <td style="width: 48%; text-align: center;">
                Yogyakarta, {{ $tanggal_surat_formatted }}<br>
                <strong>PEGAWAI YANG BERSANGKUTAN,</strong>
                <br><br><br><br>
                <div class="ttd-nama">{{ $pegawai->nama_lengkap }}</div>
                <div>NIP. {{ $pegawai->nip_formatted }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
