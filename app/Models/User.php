<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'company',
        'phone',
    ];

    /** Akun baru selalu aktif; Marketing dapat menonaktifkan akun member (FR-25). */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Peran-peran yang dipegang pengguna (multi-peran). */
    public function roleAssignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }

    /** @return Collection<int, UserRole> urut sesuai urutan enum (Member, Marketing, Gudang). */
    public function roles(): Collection
    {
        $held = $this->roleAssignments->pluck('role');

        return collect(UserRole::cases())->filter(fn (UserRole $role) => $held->contains($role))->values();
    }

    /** Benar jika pengguna memegang SALAH SATU peran yang disebut. */
    public function hasRole(UserRole ...$roles): bool
    {
        return $this->roles()->contains(fn (UserRole $held) => in_array($held, $roles, true));
    }

    public function isMarketing(): bool
    {
        return $this->hasRole(UserRole::Marketing);
    }

    public function isMember(): bool
    {
        return $this->hasRole(UserRole::Member);
    }

    /** Pesanan milik member (UC-08 s/d UC-12). */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Letter of Interest yang dikirim saat member sedang login. */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function isGudang(): bool
    {
        return $this->hasRole(UserRole::Gudang);
    }

    /** @return Collection<int, UserRole> peran yang boleh masuk backoffice. */
    public function backofficeRoles(): Collection
    {
        return $this->roles()->filter(fn (UserRole $role) => $role->canAccessBackoffice())->values();
    }

    public function canAccessBackoffice(): bool
    {
        return $this->backofficeRoles()->isNotEmpty();
    }

    public function hasMultipleBackofficeRoles(): bool
    {
        return $this->backofficeRoles()->count() > 1;
    }

    /** Tambahkan peran (peran yang sudah dimiliki diabaikan). */
    public function assignRole(UserRole ...$roles): static
    {
        foreach ($roles as $role) {
            $this->roleAssignments()->firstOrCreate(['role' => $role->value]);
        }

        return $this->unsetRelation('roleAssignments');
    }

    /** Samakan peran pengguna persis dengan daftar ini. */
    public function syncRoles(UserRole ...$roles): static
    {
        $values = array_map(fn (UserRole $role) => $role->value, $roles);
        $this->roleAssignments()->whereNotIn('role', $values)->delete();

        return $this->assignRole(...$roles);
    }

    /** Pengguna yang memegang peran tertentu (mis. semua staf Gudang untuk notifikasi). */
    public function scopeRole(Builder $query, UserRole $role): Builder
    {
        return $query->whereHas('roleAssignments', fn (Builder $q) => $q->where('role', $role->value));
    }
}
