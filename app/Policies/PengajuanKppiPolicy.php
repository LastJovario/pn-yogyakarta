<?php

namespace App\Policies;

use App\Models\PengajuanKppi;
use App\Models\User;

class PengajuanKppiPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PengajuanKppi $pengajuan): bool
    {
        if ($user->isKppiStaff()) {
            return true;
        }

        return $this->isOwner($user, $pengajuan);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function uploadDocument(User $user, PengajuanKppi $pengajuan): bool
    {
        if (!$pengajuan->canEditDocuments()) {
            return false;
        }

        if ($user->hasRole(['admin', 'operator'])) {
            return true;
        }

        return $this->isOwner($user, $pengajuan);
    }

    public function submit(User $user, PengajuanKppi $pengajuan): bool
    {
        if (!$pengajuan->canEditDocuments()) {
            return false;
        }

        if ($user->hasRole(['admin', 'operator'])) {
            return true;
        }

        return $this->isOwner($user, $pengajuan);
    }

    public function previewDocument(User $user, PengajuanKppi $pengajuan): bool
    {
        return $this->view($user, $pengajuan);
    }

    public function verify(User $user, PengajuanKppi $pengajuan): bool
    {
        return $user->hasRole(['admin', 'operator']);
    }

    public function approveKasubag(User $user, PengajuanKppi $pengajuan): bool
    {
        return $user->hasRole(['admin', 'kasubag', 'kasubag_kepegawaian']);
    }

    public function approvePimpinan(User $user, PengajuanKppi $pengajuan): bool
    {
        return $user->hasRole(['admin', 'pimpinan', 'pimpinan_pn']);
    }

    public function trackExternal(User $user, PengajuanKppi $pengajuan): bool
    {
        return $user->hasRole(['admin', 'operator', 'pimpinan', 'pimpinan_pn']);
    }

    public function generatePdf(User $user, PengajuanKppi $pengajuan): bool
    {
        return $user->hasRole(['admin', 'operator', 'kasubag', 'kasubag_kepegawaian', 'pimpinan', 'pimpinan_pn']);
    }

    private function isOwner(User $user, PengajuanKppi $pengajuan): bool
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
