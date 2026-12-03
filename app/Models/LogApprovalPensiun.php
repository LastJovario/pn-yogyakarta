<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogApprovalPensiun extends Model
{
    use HasFactory;

    protected $table = 'log_approval_pensiun';

    protected $fillable = [
        'pengajuan_id',
        'actor_id',
        'role_aktor',
        'status_sebelumnya',
        'status_sesudah',
        'catatan',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPensiun::class, 'pengajuan_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
