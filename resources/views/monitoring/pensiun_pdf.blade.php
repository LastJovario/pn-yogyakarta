<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Monitoring Batas Usia Pensiun (BUP) Pegawai</title>
    <style>
        @page {
            margin: 1.2cm 1.5cm 1.2cm 1.5cm;
            size: a4 landscape;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
            line-height: 1.2;
            color: #000000;
        }

        .title-doc {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .subtitle-doc {
            text-align: center;
            font-size: 9pt;
            margin-bottom: 8px;
        }

        .dasar-hukum-box {
            border: 1px solid #000;
            padding: 4px 8px;
            margin-bottom: 8px;
            font-size: 8pt;
            background-color: #f9f9f9;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .report-table th, .report-table td {
            border: 1px solid #000000;
            padding: 4px 5px;
            font-size: 8.5pt;
            vertical-align: middle;
        }

        .report-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }

        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }

        .ttd-container {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            page-break-inside: avoid;
        }

        .ttd-cell {
            width: 40%;
            text-align: center;
            float: right;
        }
    </style>
</head>
<body>

    <!-- KOP SURAT TERPUSAT -->
    @include('components.surat.kop', ['landscape' => true])

    <div class="title-doc">LAPORAN MONITORING BATAS USIA PENSIUN (BUP) PEGAWAI</div>
    <div class="subtitle-doc">Pengadilan Negeri Yogyakarta Kelas I A Khusus &bull; Per Tanggal: {{ $tglCetak }}</div>
    <div class="subtitle-doc">Hitung mundur persiapan berkas dimulai 3 bulan sebelum TMT pensiun.</div>

    <div class="dasar-hukum-box">
        <strong>Landasan Hukum BUP PN Yogyakarta:</strong>
        (1) Hakim PN: 67 Th (Pasal 19 UU 49/2009);
        (2) Panitera & Jurusita: 62 Th (Pasal 44 UU 49/2009);
        (3) Sekretaris / Pimpinan / Ahli Madya: 60 Th (Pasal 239 PP 11/2017);
        (4) Pelaksana / Administrasi: 58 Th (Pasal 239 PP 11/2017 jo. UU 20/2023).
    </div>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 23%;">Nama Pegawai & NIP</th>
                <th style="width: 18%;">Jabatan & Unit Kerja</th>
                <th style="width: 9%;">Tgl Lahir</th>
                <th style="width: 7%;">Usia</th>
                <th style="width: 7%;">BUP</th>
                <th style="width: 11%;">Dasar Hukum</th>
                <th style="width: 11%;">Estimasi TMT Pensiun</th>
                <th style="width: 10%;">Waktu Menuju Persiapan Berkas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dataList as $idx => $item)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td>
                    <strong>{{ $item['pegawai']->nama_lengkap }}</strong><br>
                    NIP. {{ $item['pegawai']->nip_formatted }}
                </td>
                <td>
                    {{ $item['pegawai']->jabatan }}<br>
                    <small style="font-size: 7.5pt; color: #555;">{{ $item['pegawai']->unit_kerja }} (Gol. {{ $item['pegawai']->golongan }})</small>
                </td>
                <td class="text-center">{{ $item['tgl_lahir_formatted'] }}</td>
                <td class="text-center">{{ $item['usia'] }} Th</td>
                <td class="text-center fw-bold">{{ $item['bup'] }} Th</td>
                <td style="font-size: 7.5pt;">{{ $item['dasar_hukum'] }}</td>
                <td class="text-center fw-bold">{{ $item['tmt_pensiun_formatted'] }}<br><small>Persiapan: {{ $item['tanggal_persiapan_formatted'] }}</small></td>
                <td class="text-center">{{ $item['sisa_masa_kerja'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="ttd-container">
        <tr>
            <td style="width: 60%;"></td>
            <td class="ttd-cell">
                Yogyakarta, {{ $tglCetak }}<br>
                Kasubbag Kepegawaian, Ortala dan Tata Usaha<br>
                Pengadilan Negeri Yogyakarta,
                <br><br><br><br>
                <strong>Rendra Wibowo, S.Kom., M.Eng.</strong><br>
                NIP. 19820925 200812 1 001
            </td>
        </tr>
    </table>

</body>
</html>
