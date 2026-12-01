<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Ramsey\Uuid\Uuid;
use App\Traits\BaseModelTrait;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use Notifiable, HasApiTokens, BaseModelTrait, HasRoles, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sso_id',
        'simrs_id',
        'username',
        'name',
        'email',
        'password',
        'as',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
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
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Generate a new UUID for the model.
     */
    public function newUniqueId(): string
    {
        return (string) Uuid::uuid4();
    }

    /**
     * Get the columns that should receive a unique identifier.
     *
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function isInternalUser(): Attribute
    {
        return new Attribute(
            get: fn() => in_array($this->roleName, ['Kepala Rumah Sakit', 'Staf Rumah Sakit', 'IT'])
        );
    }

    public function isExternalUser(): Attribute
    {
        return new Attribute(
            get: fn() => in_array($this->roleName, ['Puskesad'])
        );
    }

    public function roleName(): Attribute
    {
        return new Attribute(
            get: fn() => $this->roles[0]->name
        );
    }

    public function histories(): HasMany
    {
        return $this->hasMany(UserHistory::class);
    }

    /**
     * Relasi peran 3 level dari katalog SSO (oauth-rs).
     */
    public function ssoRoles(): BelongsToMany
    {
        return $this->belongsToMany(SsoRole::class, 'sso_role_user', 'user_id', 'sso_role_id')
            ->withTimestamps()
            ->orderBy('sso_roles.level');
    }

    /**
     * Memeriksa apakah pengguna memiliki role SSO tertentu berdasarkan (level, code).
     */
    public function hasSsoRole(int $level, string $code): bool
    {
        $normalizedCode = strtoupper(trim($code));

        return $this->ssoRoles()
            ->where('sso_roles.level', $level)
            ->where('sso_roles.code', $normalizedCode)
            ->where('sso_roles.is_active', true)
            ->exists();
    }
}
