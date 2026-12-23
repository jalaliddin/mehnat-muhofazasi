<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Har tashkilotning o'z "o'quvchi tashkilotlari" ro'yxati: o'quvchi qaysi tashkilotdan kelgani.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('inn', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'name']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('client_organization_id')->nullable()->after('department_id')
                ->constrained('client_organizations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_organization_id');
        });
        Schema::dropIfExists('client_organizations');
    }
};
