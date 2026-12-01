<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom penautan SSO (oauth-rs) pada tabel users.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'sso_id')) {
                $table->string('sso_id', 64)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('users', 'simrs_id')) {
                $table->string('simrs_id', 64)->nullable()->index()->after('sso_id');
            }
        });
    }

    /**
     * Menghapus kolom penautan SSO pada tabel users.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'simrs_id')) {
                $table->dropColumn('simrs_id');
            }
            if (Schema::hasColumn('users', 'sso_id')) {
                $table->dropUnique(['sso_id']);
                $table->dropColumn('sso_id');
            }
        });
    }
};
