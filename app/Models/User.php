<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Profile\ProfilePhoto;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'email', 'password', 'no_hp', 'alamat'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => ProfilePhoto::url($this->profil_foto_path),
        );
    }

    public function tokenPerangkat(): HasMany
    {
        return $this->hasMany(TokenPerangkat::class, 'users_id');
    }

    /** Tujuan push FCM. Akun nonaktif tidak menerima push. */
    public function routeNotificationForFcm(): array
    {
        return $this->is_active
            ? $this->tokenPerangkat()->pluck('token')->all()
            : [];
    }

    public function karyawan(): HasOne
    {
        return $this->hasOne(Karyawan::class, 'users_id');
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->role === 'admin' && $this->is_active === true;
    }

    public function canAccessOwnerPanel(): bool
    {
        return $this->role === 'owner' && $this->is_active === true;
    }

    public function canAccessKaryawanPanel(): bool
    {
        return $this->role === self::ROLE_KARYAWAN
            && $this->is_active === true
            && $this->karyawan !== null;
    }

    public function canAccessMobileApp(): bool
    {
        return $this->is_active === true
            && in_array($this->role, ['admin', 'karyawan'], true);
    }

    public const ROLE_OWNER = 'owner';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_KARYAWAN = 'karyawan';
    public const MAX_OWNERS = 2;
    
}