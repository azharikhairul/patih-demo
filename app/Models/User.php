<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property array|null $roles
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'roles', 'status'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Atribut tambahan yang otomatis disertakan saat model diserialisasi ke JSON.
     */
    protected $appends = [
        'assigned_roles',
    ];

    /**
     * Dokumen yang diupload oleh user ini.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    /**
     * Dapatkan daftar seluruh role yang dimiliki pengguna.
     */
    public function getAssignedRoles(): array
    {
        $roles = $this->roles;
        if (is_string($roles)) {
            $roles = json_decode($roles, true);
        }
        if (! is_array($roles) || empty($roles)) {
            $roles = !empty($this->role) ? [$this->role] : ['applicant'];
        }

        // Pastikan role saat ini selalu masuk ke dalam daftar role yang dimiliki
        if (!empty($this->role) && !in_array($this->role, $roles, true)) {
            $roles[] = $this->role;
        }

        return array_values(array_unique($roles));
    }

    /**
     * Accessor untuk assigned_roles.
     */
    public function getAssignedRolesAttribute(): array
    {
        return $this->getAssignedRoles();
    }

    /**
     * Cek apakah pengguna memiliki role tertentu.
     */
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->getAssignedRoles(), true);
    }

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
            'two_factor_confirmed_at' => 'datetime',
            'roles' => 'array',
        ];
    }
}
