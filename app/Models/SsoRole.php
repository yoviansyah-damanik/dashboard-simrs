<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role;

class SsoRole extends Model
{
    protected $table = 'sso_roles';

    protected $fillable = [
        'level',
        'code',
        'name',
        'parent_level_1_code',
        'parent_level_2_code',
        'spatie_role_id',
        'is_override',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_override' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relasi pemetaan ke peran Spatie lokal di Dashboard SIMRS.
     */
    public function spatieRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'spatie_role_id');
    }

    /**
     * Daftar pengguna yang memiliki role SSO ini.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sso_role_user', 'sso_role_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Label ringkas tingkat hierarki role 3 level.
     */
    public function levelLabel(): string
    {
        return match ((int) $this->level) {
            1 => 'Level 1 · Sistem',
            2 => 'Level 2 · Profesi',
            3 => 'Level 3 · Jabatan',
            default => 'Level ' . $this->level,
        };
    }
}
