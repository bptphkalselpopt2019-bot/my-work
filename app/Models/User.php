<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property string|null $nip
 * @property string|null $phone
 * @property string|null $kabupaten
 * @property string|null $kecamatan
 * @property string|null $desa
 * @property string|null $kelompok_tani
 * @property bool $is_active
 * @property bool $must_change_password
 * @property bool $can_verify_reports
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'email', 'password', 'role', 'nip', 'phone', 'kabupaten',
    'kecamatan', 'desa', 'kelompok_tani', 'is_active', 'must_change_password',
    'access_modules', 'can_verify_reports',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_PETUGAS = 'petugas';

    public const ACCESS_MODULES = [
        'iso' => 'ISO 17025 / Manajemen Laboratorium',
        'brigade' => 'Brigade Perlindungan Tanaman',
        'reporting' => 'Pelaporan POPT',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->role ??= self::ROLE_PETUGAS;

            if ($user->role === self::ROLE_PETUGAS && $user->access_modules === null) {
                $user->access_modules = ['brigade', 'reporting'];
            }
        });
    }

    public function canAccessModule(string $module): bool
    {
        // Master Data is admin-only (role gate); a stale module grant is never
        // enough to unlock it, even for an admin calling this helper directly.
        if ($module === 'master_data') {
            return false;
        }

        return $this->isAdmin() || in_array($module, $this->access_modules ?? [], true);
    }

    /**
     * Keep legacy `master_data` rows harmless: strip the value when the model is
     * read so shared Inertia props, edit forms and module checks never see it.
     *
     * @return Attribute
     */
    protected function accessModules(): Attribute
    {
        return Attribute::get(function (mixed $value): ?array {
            $modules = is_string($value) ? json_decode($value, true) : $value;

            if (! is_array($modules)) {
                return null;
            }

            return array_values(array_filter(
                $modules,
                static fn (mixed $module): bool => is_string($module) && $module !== 'master_data',
            ));
        });
    }

    public function canVerifyReports(): bool
    {
        return $this->isAdmin() || $this->can_verify_reports;
    }

    public function isoPersonnel(): HasOne
    {
        return $this->hasOne(IsoPersonnel::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    /**
     * Revoke persisted sessions after a credential or privilege change.
     *
     * The current session may be preserved (for example when a user changes
     * their own password) by passing its ID as $exceptSessionId. Remember-me
     * tokens are always cleared because they outlive individual sessions.
     */
    public function invalidateSessions(?string $exceptSessionId = null): void
    {
        $table = (string) config('session.table', 'sessions');

        if (Schema::hasTable($table)) {
            $query = DB::table($table)->where('user_id', $this->getKey());

            if ($exceptSessionId !== null) {
                $query->where('id', '!=', $exceptSessionId);
            }

            $query->delete();
        }

        $this->setRememberToken(null);
        $this->save();
    }

    public function pesticideRequests(): HasMany
    {
        return $this->hasMany(PesticideRequest::class);
    }

    public function rbacRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot(['assigned_by', 'assigned_at', 'is_primary', 'notes'])
            ->withTimestamps();
    }

    public function scopes(): HasMany
    {
        return $this->hasMany(UserScope::class);
    }

    public function workUnits(): BelongsToMany
    {
        return $this->belongsToMany(WorkUnit::class, 'user_work_units')
            ->withPivot(['assignment_type', 'position_title', 'is_active', 'starts_at', 'ends_at', 'assigned_by'])
            ->withTimestamps();
    }

    public function initials(): string
    {
        return collect(explode(' ', (string) $this->name))
            ->filter()
            ->map(fn (string $part) => mb_substr($part, 0, 1))
            ->take(2)
            ->implode('');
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
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'can_verify_reports' => 'boolean',
            'access_modules' => 'array',
        ];
    }
}
