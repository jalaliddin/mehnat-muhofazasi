<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Qayta topshirish havolasi qoniqarsiz natijaga bog'lanadi (retake_of_result_id). Asosiy havola bitta imtihonda
 * xodimga bitta bo'lib qoladi: primary_slot asosiy havolada 1, qayta topshirishda NULL — unique indeks NULL'larni
 * takror deb hisoblamaydi. Ustun virtual: MySQL stored ustun asosidagi ustunga CASCADE FK qo'yishni rad etadi (1215).
 *
 * Har bir qadam alohida ALTER va oldin tekshiriladi — yarim yo'lda to'xtasa, qayta ishga tushganda davom etadi.
 */
return new class extends Migration
{
    private const OLD_UNIQUE = 'exam_sessions_periodic_exam_id_employee_id_unique';

    private const NEW_UNIQUE = 'exam_sessions_periodic_exam_id_employee_id_primary_slot_unique';

    private const EXAM_INDEX = 'exam_sessions_periodic_exam_id_index';

    private const RETAKE_FK = 'exam_sessions_retake_of_result_id_foreign';

    public function up(): void
    {
        // periodic_exam_id FK eski unique indeksga tayanadi — uni olib tashlashdan oldin o'z indeksi kerak.
        if (! $this->indexes()->contains(self::EXAM_INDEX)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->index('periodic_exam_id'));
        }
        if ($this->indexes()->contains(self::OLD_UNIQUE)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropUnique(self::OLD_UNIQUE));
        }
        if (! Schema::hasColumn('exam_sessions', 'retake_of_result_id')) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->unsignedBigInteger('retake_of_result_id')->nullable()->after('employee_id'));
        }
        if (! $this->foreignKeys()->contains(self::RETAKE_FK)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->foreign('retake_of_result_id')->references('id')->on('exam_results')->cascadeOnDelete());
        }
        if (! Schema::hasColumn('exam_sessions', 'primary_slot')) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->boolean('primary_slot')->nullable()->virtualAs('IF(retake_of_result_id IS NULL, 1, NULL)'));
        }
        if (! $this->indexes()->contains(self::NEW_UNIQUE)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->unique(['periodic_exam_id', 'employee_id', 'primary_slot']));
        }
    }

    /**
     * Orqaga qaytarishda barcha qayta topshirish havolalari (topshirilganlari ham) o'chadi — eski unique ularni sig'dirmaydi.
     * Ularning natijalari qoladi.
     */
    public function down(): void
    {
        if (Schema::hasColumn('exam_sessions', 'retake_of_result_id')) {
            DB::table('exam_sessions')->whereNotNull('retake_of_result_id')->delete();
        }
        if ($this->indexes()->contains(self::NEW_UNIQUE)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropUnique(self::NEW_UNIQUE));
        }
        if (Schema::hasColumn('exam_sessions', 'primary_slot')) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropColumn('primary_slot'));
        }
        if ($this->foreignKeys()->contains(self::RETAKE_FK)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropForeign(self::RETAKE_FK));
        }
        if (Schema::hasColumn('exam_sessions', 'retake_of_result_id')) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropColumn('retake_of_result_id'));
        }
        if (! $this->indexes()->contains(self::OLD_UNIQUE)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->unique(['periodic_exam_id', 'employee_id']));
        }
        if ($this->indexes()->contains(self::EXAM_INDEX)) {
            Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropIndex(self::EXAM_INDEX));
        }
    }

    private function indexes(): Collection
    {
        return collect(Schema::getIndexes('exam_sessions'))->pluck('name');
    }

    private function foreignKeys(): Collection
    {
        return collect(Schema::getForeignKeys('exam_sessions'))->pluck('name');
    }
};
