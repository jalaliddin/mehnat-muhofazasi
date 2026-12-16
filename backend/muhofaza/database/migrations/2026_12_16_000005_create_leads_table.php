<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Landing sahifadagi ariza shakli orqali kelgan arizalar (faqat admin ko'radi). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('organization_name');
            $table->string('contact_name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->unsignedInteger('trainees_count')->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 2)->default('uz');
            $table->enum('status', ['new', 'contacted', 'closed'])->default('new')->index();
            $table->text('note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
