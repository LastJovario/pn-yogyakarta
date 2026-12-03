<?php

namespace App\Http\Controllers;

use App\Models\RefGajiPns;
use Illuminate\Http\Request;

class GajiController extends Controller
{
    /**
     * Tampilkan tabel referensi gaji PNS berdasarkan PP No. 5 Tahun 2024
     */
    public function index(Request $request)
    {
        $query = RefGajiPns::query();

        if ($request->filled('golongan')) {
            $query->where('golongan', $request->golongan);
        }

        if ($request->filled('mkg')) {
            $query->where('mkg', $request->mkg);
        }

        $gajiList = $query->orderBy('golongan', 'asc')
            ->orderBy('mkg', 'asc')
            ->get();

        $daftarGolongan = RefGajiPns::select('golongan')->distinct()->orderBy('golongan')->pluck('golongan');

        return view('gaji.index', compact('gajiList', 'daftarGolongan'));
    }

    /**
     * API AJAX untuk simulasi lookup gaji
     */
    public function simulasi(Request $request)
    {
        $golongan = $request->get('golongan');
        $mkg = (int) $request->get('mkg', 0);

        if (!$golongan) {
            return response()->json(['status' => 'error', 'message' => 'Golongan harus dipilih'], 422);
        }

        $ref = RefGajiPns::cariGaji($golongan, $mkg);

        if (!$ref) {
            return response()->json(['status' => 'error', 'message' => 'Data gaji tidak ditemukan'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'golongan' => $ref->golongan,
                'mkg' => $ref->mkg,
                'gaji_pokok' => $ref->gaji_pokok,
                'gaji_pokok_formatted' => $ref->gaji_formatted,
                'dasar_hukum' => $ref->dasar_hukum,
            ]
        ]);
    }
}

