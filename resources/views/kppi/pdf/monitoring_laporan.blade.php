<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Monitoring Pengajuan KPPI - PN Yogyakarta</title>
    <style>
        @page { margin: 1.2cm 1.5cm; size: a4 landscape; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 9.5pt; color: #000; }
        .header { text-align: center; padding-bottom: 4px; margin-bottom: 8px; }
        .header h3 { margin: 0; font-size: 11.5pt; text-transform: uppercase; text-decoration: underline; }
        .header p { margin: 2px 0 0 0; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
        th { background-color: #eaf2ed; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .footer { margin-top: 12px; font-size: 8.5pt; text-align: right; }
    </style>
</head>
<body>
    @include('components.surat.kop', ['landscape' => true])

    <div class="header">
        <h3>LAPORAN MONITORING KENAIKAN PANGKAT PENYESUAIAN IJAZAH (KPPI)</h3>
        <p>Pengadilan Negeri Yogyakarta Kelas I A Khusus &bull; Dicetak: {{ $tglCetak }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="13%">No. Registrasi</th>
                <th width="18%">Nama / NIP</th>
                <th width="11%">Kategori / Jabatan</th>
                <th width="9%">Golongan</th>
                <th width="17%">Ijazah Baru &amp; PT</th>
                <th width="8%">TMT Usulan</th>
                <th width="7%">UPKP</th>
                <th width="13%">Status &amp; Tracking</th>
            </tr>
        </thead>
        <tbody>
            @forelse($dataList as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->nomor_registrasi }}</td>
                    <td>
                        <strong>{{ $item->pegawai->nama_lengkap ?? '-' }}</strong><br>
                        NIP. {{ $item->pegawai->nip_formatted ?? '-' }}
                    </td>
                    <td>
                        {{ $item->kategori_jabatan_snapshot }}<br>
                        {{ $item->pegawai->jabatan ?? '-' }}
                    </td>
                    <td class="text-center">{{ $item->golongan_asal }} &rarr; <strong>{{ $item->golongan_tujuan }}</strong></td>
                    <td>
                        {{ $item->jenjang_label }} ({{ $item->program_studi }})<br>
                        {{ $item->nama_perguruan_tinggi }}
                    </td>
                    <td class="text-center">{{ $item->periode_tmt_usulan?->format('d-m-Y') }}</td>
                    <td class="text-center">{{ $item->wajib_upkp ? 'Wajib' : 'Bebas' }}</td>
                    <td>
                        <strong>{{ $item->status_label }}</strong>
                        @if($item->nomor_tracking_siasn)
                            <br>SIASN: {{ $item->nomor_tracking_siasn }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Belum ada data pengajuan KPPI sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Total Data: {{ $dataList->count() }} pengajuan &bull; Alur: PN Yogyakarta &rarr; PT Yogyakarta &rarr; Ditjen Badilum / MA &rarr; SIASN BKN
    </div>
</body>
</html>
