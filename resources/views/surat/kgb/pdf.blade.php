<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pemberitahuan Kenaikan Gaji Berkala - {{ $pegawai->nama_lengkap }}</title>
    <style>
        @page {
            margin: 1.5cm 2cm 1.5cm 2cm;
            size: a4 portrait;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.25;
            color: #000000;
        }

        /* HEADER SURAT */
        .surat-header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .surat-header-table td {
            vertical-align: top;
            font-size: 10.5pt;
        }

        /* RINCIAN POIN SURAT */
        .table-poin {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 12px;
        }

        .table-poin td {
            vertical-align: top;
            font-size: 10.5pt;
            padding: 2px 0;
        }

        .col-no {
            width: 38%;
        }

        .col-sep {
            width: 3%;
            text-align: center;
        }

        .col-val {
            width: 59%;
        }

        .fw-bold {
            font-weight: bold;
        }

        /* PENUTUP & TANDA TANGAN */
        .penutup-text {
            font-size: 10.5pt;
            text-align: justify;
            margin-top: 10px;
            margin-bottom: 16px;
        }

        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .ttd-table td {
            vertical-align: top;
        }

        .ttd-cell {
            width: 55%;
            text-align: center;
            font-size: 10.5pt;
        }

        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 2px;
        }

        /* TEMBUSAN */
        .tembusan-block {
            margin-top: 20px;
            font-size: 8.5pt;
        }

        .tembusan-title {
            font-weight: bold;
            margin-bottom: 3px;
        }

        .tembusan-list {
            margin: 0;
            padding-left: 14px;
            line-height: 1.3;
        }
    </style>
</head>
<body>

    <!-- KOP SURAT RESMI TERPUSAT -->
    @include('components.surat.kop', ['marginBottom' => '14px'])

    <!-- HEADER SURAT -->
    <table class="surat-header-table">
        <tr>
            <td style="width: 55%;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 80px;">Nomor</td>
                        <td style="width: 15px;">:</td>
                        <td><strong>{{ $nomor_surat }}</strong></td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td>{{ $lampiran }}</td>
                    </tr>
                    <tr>
                        <td>Perihal</td>
                        <td>:</td>
                        <td>
                            <strong><u>Kenaikan Gaji Berkala</u></strong><br>
                            a.n. {{ $pegawai->nama_lengkap }}
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 45%; padding-left: 20px;">
                Yogyakarta, {{ $tanggal_surat_formatted }}<br><br>
                Kepada Yth.<br>
                <strong>Kepala Kantor Pelayanan Perbendaharaan<br>
                Negara (KPPN) Yogyakarta</strong><br>
                di -<br>
                &nbsp;&nbsp;&nbsp;&nbsp;<strong><u>Y O G Y A K A R T A</u></strong>
            </td>
        </tr>
    </table>

    <div style="margin-top: 10px; font-size: 10.5pt; text-align: justify;">
        Dengan ini diberitahukan bahwa berhubung telah dipenuhinya masa kerja dan syarat-syarat lainnya kepada:
    </div>

    <!-- TABEL 11 POIN RESMI -->
    <table class="table-poin">
        <tr>
            <td class="col-no">1. Nama</td>
            <td class="col-sep">:</td>
            <td class="col-val fw-bold">{{ $pegawai->nama_lengkap }}</td>
        </tr>
        <tr>
            <td class="col-no">2. Nomor Induk Pegawai (NIP)</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $pegawai->nip_formatted }}</td>
        </tr>
        <tr>
            <td class="col-no">3. Pangkat / Golongan Ruang</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $pegawai->pangkat }} ({{ $pegawai->golongan }})</td>
        </tr>
        <tr>
            <td class="col-no">4. Jabatan</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $pegawai->jabatan }}</td>
        </tr>
        <tr>
            <td class="col-no">5. Unit Kerja</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $pegawai->unit_kerja }}, PN Yogyakarta Kelas I A Khusus</td>
        </tr>
        <tr>
            <td class="col-no">6. Gaji Pokok Lama</td>
            <td class="col-sep">:</td>
            <td class="col-val"><strong>{{ $gaji_pokok_lama_formatted }}</strong></td>
        </tr>
        <tr>
            <td class="col-no" style="padding-left: 16px; font-style: italic;">(Atas dasar SK Terakhir)</td>
            <td class="col-sep"></td>
            <td class="col-val"></td>
        </tr>
        <tr>
            <td class="col-no" style="padding-left: 20px;">a. Oleh Pejabat</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $pejabat_sk_lama }}</td>
        </tr>
        <tr>
            <td class="col-no" style="padding-left: 20px;">b. Tanggal / Nomor SK</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $tgl_sk_lama_formatted }} / {{ $nomor_sk_lama }}</td>
        </tr>
        <tr>
            <td class="col-no" style="padding-left: 20px;">c. Tanggal Mulai Berlaku</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $tmt_lama_formatted }}</td>
        </tr>
        <tr>
            <td class="col-no" style="padding-left: 20px;">d. Masa Kerja Golongan</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $mkg_lama_tahun }} Tahun {{ $mkg_lama_bulan }} Bulan</td>
        </tr>
        <tr>
            <td colspan="3" style="padding: 6px 0 2px 0;">
                <em>Diberitahukan bahwa telah berhak memperoleh kenaikan gaji berkala hingga memperoleh:</em>
            </td>
        </tr>
        <tr>
            <td class="col-no fw-bold">7. Gaji Pokok Baru</td>
            <td class="col-sep">:</td>
            <td class="col-val fw-bold" style="font-size: 11pt;">{{ $gaji_pokok_baru_formatted }}</td>
        </tr>
        <tr>
            <td class="col-no">8. Berdasarkan Masa Kerja</td>
            <td class="col-sep">:</td>
            <td class="col-val"><strong>{{ $mkg_baru_tahun }} Tahun {{ $mkg_baru_bulan }} Bulan</strong></td>
        </tr>
        <tr>
            <td class="col-no">9. Dalam Golongan Ruang</td>
            <td class="col-sep">:</td>
            <td class="col-val">{{ $pegawai->golongan }}</td>
        </tr>
        <tr>
            <td class="col-no fw-bold">10. Mulai Tanggal (TMT Baru)</td>
            <td class="col-sep">:</td>
            <td class="col-val fw-bold" style="font-size: 11pt;">{{ $tmt_baru_formatted }}</td>
        </tr>
        <tr>
            <td class="col-no">11. Hubungan Keluarga</td>
            <td class="col-sep">:</td>
            <td class="col-val">-</td>
        </tr>
    </table>

    <div class="penutup-text">
        Diharapkan agar sesuai dengan <strong>{{ $dasar_hukum }}</strong> kepada pegawai tersebut di atas dapat dibayarkan penghasilannya berdasarkan gaji pokok yang baru.
    </div>

    <!-- TANDA TANGAN -->
    <table class="ttd-table">
        <tr>
            <td style="width: 45%;"></td>
            <td class="ttd-cell">
                @if($pejabat_an)
                    <strong>a.n. KETUA PENGADILAN NEGERI YOGYAKARTA</strong><br>
                    <strong>{{ strtoupper($jabatan_pejabat) }},</strong>
                @else
                    <strong>KETUA PENGADILAN NEGERI YOGYAKARTA,</strong>
                @endif
                <br><br><br><br>
                <div class="ttd-nama">{{ $nama_pejabat }}</div>
                <div>NIP. {{ $nip_pejabat }}</div>
            </td>
        </tr>
    </table>

    <!-- TEMBUSAN -->
    <div class="tembusan-block">
        <div class="tembusan-title"><u>Tembusan Yth:</u></div>
        <ol class="tembusan-list">
            @foreach(explode("\n", $tembusan) as $line)
                @php
                    $trimmed = trim(preg_replace('/^[0-9]+[\.\)]\s*/', '', $line));
                @endphp
                @if(!empty($trimmed))
                    <li>{{ $trimmed }}</li>
                @endif
            @endforeach
        </ol>
    </div>

</body>
</html>
