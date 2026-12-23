<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Auditable, HasFactory, Notifiable;

    /** Peran pengelola yang bisa dipilih di menu Pengguna */
    public const STAFF_ROLES = [
        'owner' => 'Pemilik',
        'admin' => 'Admin / Pengelola',
    ];

    /** 'tenant' hanya dibuat lewat halaman pendaftaran */
    public const ROLES = self::STAFF_ROLES + [
        'tenant' => 'Penyewa',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'must_change_password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /** Apakah pendaftar penyewa harus memverifikasi email? (lihat config/kos.php) */
    public static function verificationRequired(): bool
    {
        return config('kos.verify_email') ?? ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    /** Hanya penyewa yang mendaftar sendiri; akun pengelola dibuat oleh pemilik. */
    public function needsEmailVerification(): bool
    {
        return $this->isTenant() && self::verificationRequired() && ! $this->hasVerifiedEmail();
    }

    public function isStaff(): bool
    {
        return array_key_exists($this->role, self::STAFF_ROLES);
    }

    public function isTenant(): bool
    {
        return $this->role === 'tenant';
    }

    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }
}
