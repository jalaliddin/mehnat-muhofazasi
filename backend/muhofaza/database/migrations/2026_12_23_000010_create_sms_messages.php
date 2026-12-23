<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// SMS xabarnoma: admin tashkilotga yoqadi; imzoli sertifikat haqida o'quvchiga SMS va qisqa havola.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->boolean('sms_enabled')->default(false)->after('phone');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->string('short_code', 16)->nullable()->unique()->after('public_code');
        });

        // Jurnal: sertifikat o'chsa ham qator qoladi (keyin tashkilot bo'yicha SMS sonini hisoblash uchun).
        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('certificate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20)->nullable();
            $table->text('text');
            $table->string('status', 20);
            $table->string('error')->nullable();
            $table->string('provider_id', 64)->nullable()->index();
            // Provayderga Idempotency-Key: qayta urinishda (natija noma'lum) aynan shu kalit yuboriladi.
            $table->string('idempotency_key', 64)->nullable();
            $table->unsignedTinyInteger('parts')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique(['short_code']);
            $table->dropColumn('short_code');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn('sms_enabled');
        });
    }
};
