<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Monitoring Kenaikan Gaji Berkala (KGB)</title>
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
            margin-bottom: 10px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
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
        .text-end { text-align: right; }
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

    <div class="title-doc">LAPORAN MONITORING KENAIKAN GAJI BERKALA (KGB) PEGAWAI</div>
    <div class="subtitle-doc">Pengadilan Negeri Yogyakarta Kelas I A Khusus &bull; Per Tanggal: {{ $tglCetak }}</div>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 22%;">Nama Pegawai & NIP</th>
                <th style="width: 14%;">Pangkat / Gol.</th>
                <th style="width: 18%;">Jabatan</th>
                <th style="width: 10%;">TMT Terakhir</th>
                <th style="width: 10%;">Estimasi TMT Baru</th>
                <th style="width: 11%;">Gaji Lama</th>
                <th style="width: 11%;">Gaji Baru (PP 5/2024)</th>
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
                <td>{{ $item['pegawai']->pangkat }} ({{ $item['pegawai']->golongan }})</td>
                <td>{{ $item['pegawai']->jabatan }}</td>
                <td class="text-center">{{ $item['tmt_lama_formatted'] }}</td>
                <td class="text-center fw-bold">{{ $item['next_kgb_formatted'] }}</td>
                <td class="text-end">{{ $item['gaji_lama_formatted'] }}</td>
                <td class="text-end fw-bold">{{ $item['gaji_baru_formatted'] }}</td>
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
