<?php

namespace App\Services;

use App\Models\DokumenPensiun;
use App\Models\LogApprovalPensiun;
use App\Models\PengajuanPensiun;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PensiunWorkflowService
{
    public const ALLOWED_TRANSITIONS = [
        PengajuanPensiun::STATUS_DRAFT => [
            PengajuanPensiun::STATUS_DIAJUKAN,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_DIAJUKAN => [
            PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR,
            PengajuanPensiun::STATUS_PERBAIKAN,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_PERBAIKAN => [
            PengajuanPensiun::STATUS_DIAJUKAN,
            PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR => [
            PengajuanPensiun::STATUS_PERBAIKAN,
            PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG => [
            PengajuanPensiun::STATUS_PERSETUJUAN_PIMPINAN,
            PengajuanPensiun::STATUS_PERBAIKAN,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_PERSETUJUAN_PIMPINAN => [
            PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA,
            PengajuanPensiun::STATUS_PERBAIKAN,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_DIKIRIM_PT_YOGYAKARTA => [
            PengajuanPensiun::STATUS_PROSES_MA_BKN,
            PengajuanPensiun::STATUS_PERBAIKAN,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_PROSES_MA_BKN => [
            PengajuanPensiun::STATUS_DISETUJUI,
            PengajuanPensiun::STATUS_PERBAIKAN,
            PengajuanPensiun::STATUS_DITOLAK,
        ],
        PengajuanPensiun::STATUS_DISETUJUI => [],
        PengajuanPensiun::STATUS_DITOLAK => [],
    ];

    public function generateNomorRegistrasi(?int $year = null): string
    {
        $tahun = $year ?? (int) date('Y');
        $prefix = "PENS-PNYK-{$tahun}-";

        $lastNomor = PengajuanPensiun::where('nomor_registrasi', 'like', $prefix . '%')
            ->orderByDesc('nomor_registrasi')
            ->value('nomor_registrasi');

        $nextSeq = 1;
        if ($lastNomor) {
            $parts = explode('-', $lastNomor);
            $nextSeq = ((int) end($parts)) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    public function canTransition(string $fromStatus, string $toStatus): bool
    {
        return in_array($toStatus, self::ALLOWED_TRANSITIONS[$fromStatus] ?? [], true);
    }

    public function allowedNextStatuses(string $fromStatus): array
    {
        return self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];
    }

    public function transition(
        PengajuanPensiun $pengajuan,
        string $toStatus,
        User $actor,
        ?string $catatan = null,
        array $extraAttributes = []
    ): PengajuanPensiun {
        $fromStatus = $pengajuan->status_pengajuan;

        if (!$this->canTransition($fromStatus, $toStatus)) {
            throw new DomainException(
                "Transisi status Pensiun dari '{$fromStatus}' ke '{$toStatus}' tidak diizinkan."
            );
        }

        if ($toStatus === PengajuanPensiun::STATUS_DIAJUKAN && !$pengajuan->isAllRequiredDocumentsUploaded()) {
            throw new DomainException(
                'Seluruh dokumen wajib harus diunggah terlebih dahulu sebelum mengajukan berkas pensiun.'
            );
        }

        if ($toStatus === PengajuanPensiun::STATUS_PERSETUJUAN_KASUBAG && !$pengajuan->isAllRequiredDocumentsValid()) {
            throw new DomainException(
                'Seluruh dokumen wajib harus berstatus VALID sebelum diteruskan ke Persetujuan Kasubag.'
            );
        }

        return DB::transaction(function () use ($pengajuan, $fromStatus, $toStatus, $actor, $catatan, $extraAttributes) {
            $updateData = array_merge($extraAttributes, [
                'status_pengajuan' => $toStatus,
            ]);

            if ($toStatus === PengajuanPensiun::STATUS_PERBAIKAN || $toStatus === PengajuanPensiun::STATUS_DITOLAK) {
                $updateData['catatan_revisi'] = $catatan;
            } elseif ($toStatus === PengajuanPensiun::STATUS_DIAJUKAN) {
                $updateData['catatan_revisi'] = null;
            }

            $pengajuan->update($updateData);

            LogApprovalPensiun::create([
                'pengajuan_id' => $pengajuan->id,
                'actor_id' => $actor->id,
                'role_aktor' => $actor->role ?? 'user',
                'status_sebelumnya' => $fromStatus,
                'status_sesudah' => $toStatus,
                'catatan' => $catatan,
            ]);

            return $pengajuan->fresh(['pegawai', 'keluarga', 'dokumen', 'logApproval.actor']) ?? $pengajuan;
        });
    }

    public function verifyDocument(
        DokumenPensiun $dokumen,
        string $statusVerifikasi,
        User $actor,
        ?string $catatan = null
    ): DokumenPensiun {
        if (!in_array($statusVerifikasi, [DokumenPensiun::STATUS_VALID, DokumenPensiun::STATUS_REVISI], true)) {
            throw new DomainException('Status verifikasi dokumen harus VALID atau REVISI.');
        }

        return DB::transaction(function () use ($dokumen, $statusVerifikasi, $actor, $catatan) {
            $dokumen->update([
                'status_verifikasi' => $statusVerifikasi,
                'catatan_verifikator' => $catatan,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $pengajuan = $dokumen->pengajuan;
            if ($pengajuan && $pengajuan->status_pengajuan === PengajuanPensiun::STATUS_DIAJUKAN) {
                $this->transition(
                    $pengajuan,
                    PengajuanPensiun::STATUS_VERIFIKASI_OPERATOR,
                    $actor,
                    "Mulai verifikasi dokumen: {$dokumen->nama_dokumen}"
                );
            }

            return $dokumen->fresh(['verifikator']) ?? $dokumen;
        });
    }
}
