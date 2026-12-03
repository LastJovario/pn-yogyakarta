<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Tugas - {{ $nomor_surat }}</title>
    <style>
        {!! file_get_contents(public_path('css/surat.css')) !!}
        {!! file_get_contents(public_path('css/print.css')) !!}

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.25;
            color: #000000;
        }
        .section-table td,
        .sub-table td {
            font-size: 12pt;
        }
        .closing-text {
            font-size: 12pt;
        }
        .ttd-cell {
            font-size: 12pt;
        }
    </style>
</head>
<body>

    <!-- KOP RESMI PENGADILAN NEGERI YOGYAKARTA TERPUSAT -->
    @include('components.surat.kop', ['marginBottom' => '12px'])

    <!-- JUDUL & NOMOR SURAT TUGAS -->
    <div class="judul-surat">SURAT TUGAS</div>
    <div class="nomor-surat">Nomor: {{ $nomor_surat }}</div>

    <!-- MENIMBANG & DASAR HUKUM -->
    <table class="section-table">
        <tr>
            <td class="col-label">Menimbang</td>
            <td class="col-sep">:</td>
            <td class="col-content">
                <table class="sub-table">
                    <tr>
                        <td style="width: 18px;">a.</td>
                        <td style="text-align: justify;">{{ $menimbang_a }}</td>
                    </tr>
                    @if(!empty($menimbang_b))
                    <tr>
                        <td>b.</td>
                        <td style="text-align: justify;">{{ $menimbang_b }}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
        <tr>
            <td class="col-label">Dasar<br>Hukum</td>
            <td class="col-sep" style="vertical-align: top;">:</td>
            <td class="col-content" style="vertical-align: top; text-align: justify;">
                {{ $dasar_hukum }}
            </td>
        </tr>
    </table>

    <!-- MENUGASKAN -->
    <div class="text-menugaskan">MENUGASKAN</div>

    <div class="kepada-label">Kepada &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:</div>

    <!-- DAFTAR PEGAWAI DITUGASKAN -->
    <table class="pegawai-grid">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 44%;">Nama dan NIP</th>
                <th style="width: 42%;">Jabatan dan Satuan Kerja</th>
                <th style="width: 8%;">Gol</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pegawai_tugas as $idx => $p)
            <tr>
                <td style="text-align: center;">{{ $idx + 1 }}.</td>
                <td>
                    <strong>{{ $p->nama_lengkap }}</strong><br>
                    @if(!empty($p->nip))
                        NIP. {{ $p->nip_formatted }}
                    @elseif(!empty($p->nik))
                        NIK. {{ $p->nik }}
                    @else
                        -
                    @endif
                </td>
                <td>
                    {{ $p->jabatan }}<br>
                    {{ $p->unit_kerja ?? 'Pengadilan Negeri Yogyakarta' }}
                </td>
                <td style="text-align: center;">{{ $p->golongan ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- UNTUK & PADA -->
    <table class="section-table">
        <tr>
            <td class="col-label">Untuk</td>
            <td class="col-sep">:</td>
            <td class="col-content" style="text-align: justify;">
                {{ $maksud_tugas }}
            </td>
        </tr>
        <tr>
            <td class="col-label">Moda</td>
            <td class="col-sep" style="vertical-align: top;">:</td>
            <td class="col-content" style="vertical-align: top;">{{ $moda_pelaksanaan_tugas_label ?? 'Offline Saja' }}</td>
        </tr>
        <tr>
            <td class="col-label">Pada</td>
            <td class="col-sep">:</td>
            <td class="col-content">
                <table class="sub-table">
                    <tr>
                        <td style="width: 105px;">Hari/Tanggal</td>
                        <td style="width: 15px;">:</td>
                        <td>{{ $hari_tanggal }}</td>
                    </tr>
                    <tr>
                        <td>Waktu</td>
                        <td>:</td>
                        <td>{{ $waktu }}</td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top;">Tempat</td>
                        <td style="vertical-align: top;">:</td>
                        <td style="vertical-align: top;">{!! nl2br(e($tempat)) !!}</td>
                    </tr>
                    @if(!empty($is_hybrid))
                    <tr><td colspan="3" style="height: 6px;"></td></tr>
                    <tr>
                        <td>Hari/Tanggal</td>
                        <td>:</td>
                        <td>{{ $hari_tanggal_2 }}</td>
                    </tr>
                    <tr>
                        <td>Waktu</td>
                        <td>:</td>
                        <td>{{ $waktu_2 }}</td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top;">Tempat</td>
                        <td style="vertical-align: top;">:</td>
                        <td style="vertical-align: top;">{!! nl2br(e($tempat_2)) !!}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <!-- PENUTUP -->
    <div class="closing-text">
        Demikian Surat Tugas ini dibuat agar dilaksanakan sebagaimana mestinya.
    </div>

    <!-- BLOK TANDA TANGAN -->
    <table class="ttd-container">
        <tr>
            <td style="width: 52%;"></td>
            <td class="ttd-cell">
                Yogyakarta, {{ $tanggal_surat_formatted }}<br>
                {{ $jabatan_pejabat }},
                <br><br><br><br>
                <div style="font-weight: normal;">{{ $nama_pejabat }}</div>
                @if(!empty($nip_pejabat) && $nip_pejabat !== '-')
                    <div>NIP. {{ $nip_pejabat }}</div>
                @endif
            </td>
        </tr>
    </table>

</body>
</html>
