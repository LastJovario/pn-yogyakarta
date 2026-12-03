<?php

namespace App\Policies;

use App\Models\PengajuanPensiun;
use App\Models\User;

class PengajuanPensiunPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PengajuanPensiun $pengajuan): bool
    {
        if ($user->isPensiunStaff()) {
            return true;
        }

        return $this->isOwner($user, $pengajuan);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function uploadDocument(User $user, PengajuanPensiun $pengajuan): bool
    {
        if (!$pengajuan->canEditDocuments()) {
            return false;
        }

        if ($user->hasRole(['admin', 'operator'])) {
            return true;
        }

        return $this->isOwner($user, $pengajuan);
    }

    public function submit(User $user, PengajuanPensiun $pengajuan): bool
    {
        if (!$pengajuan->canEditDocuments()) {
            return false;
        }

        if ($user->hasRole(['admin', 'operator'])) {
            return true;
        }

        return $this->isOwner($user, $pengajuan);
    }

    public function previewDocument(User $user, PengajuanPensiun $pengajuan): bool
    {
        return $this->view($user, $pengajuan);
    }

    public function verify(User $user, PengajuanPensiun $pengajuan): bool
    {
        return $user->hasRole(['admin', 'operator']);
    }

    public function approveKasubag(User $user, PengajuanPensiun $pengajuan): bool
    {
        return $user->hasRole(['admin', 'kasubag', 'kasubag_kepegawaian']);
    }

    public function approvePimpinan(User $user, PengajuanPensiun $pengajuan): bool
    {
        return $user->hasRole(['admin', 'pimpinan', 'pimpinan_pn']);
    }

    public function trackExternal(User $user, PengajuanPensiun $pengajuan): bool
    {
        return $user->hasRole(['admin', 'operator', 'pimpinan', 'pimpinan_pn']);
    }

    public function generatePdf(User $user, PengajuanPensiun $pengajuan): bool
    {
        return $user->hasRole(['admin', 'operator', 'kasubag', 'kasubag_kepegawaian', 'pimpinan', 'pimpinan_pn']);
    }

    private function isOwner(User $user, PengajuanPensiun $pengajuan): bool
    {
        if ($pengajuan->submitted_by && (int) $pengajuan->submitted_by === (int) $user->id) {
            return true;
        }

        if ($pengajuan->pegawai && $pengajuan->pegawai->user_id && (int) $pengajuan->pegawai->user_id === (int) $user->id) {
            return true;
        }

        return false;
    }
}
