<?php

namespace App\Services;

use App\Models\DokumenPengajuan;
use App\Models\LogApprovalKppi;
use App\Models\PengajuanKppi;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class KppiWorkflowService
{
    /**
     * Peta transisi status sah untuk menjaga integritas alur berjenjang.
     */
    public const ALLOWED_TRANSITIONS = [
        PengajuanKppi::STATUS_DRAFT => [
            PengajuanKppi::STATUS_DIAJUKAN,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_DIAJUKAN => [
            PengajuanKppi::STATUS_VERIFIKASI_OPERATOR,
            PengajuanKppi::STATUS_PERBAIKAN,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_PERBAIKAN => [
            PengajuanKppi::STATUS_DIAJUKAN,
            PengajuanKppi::STATUS_VERIFIKASI_OPERATOR,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_VERIFIKASI_OPERATOR => [
            PengajuanKppi::STATUS_PERBAIKAN,
            PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG => [
            PengajuanKppi::STATUS_PERSETUJUAN_PIMPINAN,
            PengajuanKppi::STATUS_PERBAIKAN,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_PERSETUJUAN_PIMPINAN => [
            PengajuanKppi::STATUS_DIKIRIM_PT_YOGYAKARTA,
            PengajuanKppi::STATUS_PERBAIKAN,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_DIKIRIM_PT_YOGYAKARTA => [
            PengajuanKppi::STATUS_PROSES_MA_BKN,
            PengajuanKppi::STATUS_PERBAIKAN,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_PROSES_MA_BKN => [
            PengajuanKppi::STATUS_DISETUJUI,
            PengajuanKppi::STATUS_PERBAIKAN,
            PengajuanKppi::STATUS_DITOLAK,
        ],
        PengajuanKppi::STATUS_DISETUJUI => [],
        PengajuanKppi::STATUS_DITOLAK => [],
    ];

    public function generateNomorRegistrasi(?int $year = null): string
    {
        $tahun = $year ?? (int) date('Y');
        $prefix = "KPPI-PNYK-{$tahun}-";

        $lastNomor = PengajuanKppi::where('nomor_registrasi', 'like', $prefix . '%')
            ->orderByDesc('nomor_registrasi')
            ->value('nomor_registrasi');

        $nextSeq = 1;
        if ($lastNomor) {
            $parts = explode('-', $lastNomor);
            $lastNum = (int) end($parts);
            $nextSeq = $lastNum + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    public function canTransition(string $fromStatus, string $toStatus): bool
    {
        $allowed = self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];

        return in_array($toStatus, $allowed, true);
    }

    public function allowedNextStatuses(string $fromStatus): array
    {
        return self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];
    }

    /**
     * Lakukan transisi status yang sah dengan transaksi database & pencatatan log audit.
     */
    public function transition(
        PengajuanKppi $pengajuan,
        string $toStatus,
        User $actor,
        ?string $catatan = null,
        array $extraAttributes = []
    ): PengajuanKppi {
        $fromStatus = $pengajuan->status_pengajuan;

        if (!$this->canTransition($fromStatus, $toStatus)) {
            throw new DomainException(
                "Transisi status KPPI dari '{$fromStatus}' ke '{$toStatus}' tidak diizinkan."
            );
        }

        // Validasi kelengkapan dokumen wajib saat submit atau meneruskan ke Kasubag
        if ($toStatus === PengajuanKppi::STATUS_DIAJUKAN && !$pengajuan->isAllRequiredDocumentsUploaded()) {
            throw new DomainException(
                'Seluruh dokumen wajib harus diunggah terlebih dahulu sebelum mengajukan berkas KPPI.'
            );
        }

        if ($toStatus === PengajuanKppi::STATUS_PERSETUJUAN_KASUBAG && !$pengajuan->isAllRequiredDocumentsValid()) {
            throw new DomainException(
                'Seluruh dokumen wajib harus berstatus VALID sebelum diteruskan ke Persetujuan Kasubag.'
            );
        }

        return DB::transaction(function () use ($pengajuan, $fromStatus, $toStatus, $actor, $catatan, $extraAttributes) {
            $updateData = array_merge($extraAttributes, [
                'status_pengajuan' => $toStatus,
            ]);

            if ($toStatus === PengajuanKppi::STATUS_PERBAIKAN || $toStatus === PengajuanKppi::STATUS_DITOLAK) {
                $updateData['catatan_revisi'] = $catatan;
            } elseif ($toStatus === PengajuanKppi::STATUS_DIAJUKAN) {
                $updateData['catatan_revisi'] = null;
            }

            $pengajuan->update($updateData);

            LogApprovalKppi::create([
                'pengajuan_id' => $pengajuan->id,
                'actor_id' => $actor->id,
                'role_aktor' => $actor->role ?? 'user',
                'status_sebelumnya' => $fromStatus,
                'status_sesudah' => $toStatus,
                'catatan' => $catatan,
            ]);

            return $pengajuan->fresh(['pegawai', 'dokumen', 'logApproval.actor']) ?? $pengajuan;
        });
    }

    /**
     * Verifikasi per dokumen oleh Operator/Admin Kepegawaian.
     */
    public function verifyDocument(
        DokumenPengajuan $dokumen,
        string $statusVerifikasi,
        User $actor,
        ?string $catatan = null
    ): DokumenPengajuan {
        if (!in_array($statusVerifikasi, [DokumenPengajuan::STATUS_VALID, DokumenPengajuan::STATUS_REVISI], true)) {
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

            // Jika pengajuan masih berstatus DIAJUKAN dan operator mulai memeriksa, otomatis pindah ke VERIFIKASI_OPERATOR
            if ($pengajuan && $pengajuan->status_pengajuan === PengajuanKppi::STATUS_DIAJUKAN) {
                $this->transition(
                    $pengajuan,
                    PengajuanKppi::STATUS_VERIFIKASI_OPERATOR,
                    $actor,
                    "Mulai verifikasi dokumen: {$dokumen->nama_dokumen}"
                );
            }

            return $dokumen->fresh(['verifikator']) ?? $dokumen;
        });
    }
}
