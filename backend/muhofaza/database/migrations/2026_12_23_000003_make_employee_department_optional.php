<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// O'quv markazi o'quvchilari tashkilotning bo'limiga emas, o'quvchi tashkilotiga biriktiriladi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->change();
        });
    }

    // Bo'limsiz xodimlar bo'lsa, orqaga qaytarib bo'lmaydi (NOT NULL).
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable(false)->change();
        });
    }
};
