<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ro'yxatdan o'tkazuvchi roli (registrar) va ixtiyoriy email (unique saqlanadi).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','operator','auditor','registrar') NOT NULL DEFAULT 'operator'");

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Huquq oshib ketmasin: ro'yxatdan o'tkazuvchilar faolsiz operatorga aylanadi va tokenlari o'chadi.
        $registrarIds = DB::table('users')->where('role', 'registrar')->pluck('id');
        if ($registrarIds->isNotEmpty()) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', 'App\\Models\\User')
                ->whereIn('tokenable_id', $registrarIds)
                ->delete();
            DB::table('users')->whereIn('id', $registrarIds)->update(['role' => 'operator', 'is_active' => false]);
        }

        DB::statement("UPDATE users SET email = CONCAT(username, '@example.invalid') WHERE email IS NULL");
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','operator','auditor') NOT NULL DEFAULT 'operator'");

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
