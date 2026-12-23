<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Qayta topshirish havolasi qoniqarsiz natijaga bog'lanadi (retake_of_result_id). Asosiy havola bitta imtihonda
 * xodimga bitta bo'lib qoladi: primary_slot asosiy havolada 1, qayta topshirishda NULL — unique indeks NULL'larni
 * takror deb hisoblamaydi. Ustun virtual: MySQL stored ustun asosidagi ustunga CASCADE FK qo'yishni rad etadi (1215).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            // periodic_exam_id FK eski unique indeksga tayanadi — uni olib tashlashdan oldin o'z indeksi kerak.
            $table->index('periodic_exam_id');
            $table->dropUnique(['periodic_exam_id', 'employee_id']);
            $table->foreignId('retake_of_result_id')->nullable()->after('employee_id')
                ->constrained('exam_results')->cascadeOnDelete();
            $table->boolean('primary_slot')->nullable()->virtualAs('IF(retake_of_result_id IS NULL, 1, NULL)');
            $table->unique(['periodic_exam_id', 'employee_id', 'primary_slot']);
        });
    }

    public function down(): void
    {
        DB::table('exam_sessions')->whereNotNull('retake_of_result_id')->delete();

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropUnique(['periodic_exam_id', 'employee_id', 'primary_slot']);
            $table->dropColumn('primary_slot');
            $table->dropConstrainedForeignId('retake_of_result_id');
            $table->unique(['periodic_exam_id', 'employee_id']);
            $table->dropIndex(['periodic_exam_id']);
        });
    }
};
