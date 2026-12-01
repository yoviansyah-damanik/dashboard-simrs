<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel katalog master role 3 level SSO (sso_roles) dan tabel pivot sso_role_user.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sso_roles')) {
            Schema::create('sso_roles', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('level'); // 1 (Sistem), 2 (Profesi), atau 3 (Jabatan)
                $table->string('code', 100);          // Canonical UPPER_SNAKE_CASE
                $table->string('name', 150);
                $table->string('parent_level_1_code', 100)->nullable();
                $table->string('parent_level_2_code', 100)->nullable();
                $table->unsignedBigInteger('spatie_role_id')->nullable()->index();
                $table->boolean('is_override')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['level', 'code']);
                $table->foreign('spatie_role_id')
                    ->references('id')
                    ->on('roles')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('sso_role_user')) {
            Schema::create('sso_role_user', function (Blueprint $table) {
                // Menggunakan char(36) agar kompatibel penuh dengan kolom UUID users.id di MariaDB
                $table->char('user_id', 36);
                $table->unsignedBigInteger('sso_role_id');
                $table->timestamps();

                $table->primary(['user_id', 'sso_role_id']);
                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
                $table->foreign('sso_role_id')
                    ->references('id')
                    ->on('sso_roles')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Menghapus tabel katalog role 3 level SSO.
     */
    public function down(): void
    {
        Schema::dropIfExists('sso_role_user');
        Schema::dropIfExists('sso_roles');
    }
};
