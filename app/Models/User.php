<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string $email
 * @property string $password
 * @property string|null $role
 * @property-read Pegawai|null $pegawai
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'user_id');
    }

    public function pengajuanKppi(): HasMany
    {
        return $this->hasMany(PengajuanKppi::class, 'submitted_by');
    }

    public function pengajuanPensiun(): HasMany
    {
        return $this->hasMany(PengajuanPensiun::class, 'submitted_by');
    }

    public function hasRole(string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : [$roles];

        return in_array(strtolower((string) $this->role), array_map('strtolower', $roleList), true);
    }

    public function isKppiStaff(): bool
    {
        return $this->hasRole(['admin', 'operator', 'kasubag', 'kasubag_kepegawaian', 'pimpinan', 'pimpinan_pn']);
    }

    public function isPensiunStaff(): bool
    {
        return $this->isKppiStaff();
    }
}
