<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat raqami tashkilot ichida yagona: `certificates.organization_id` (imtihon tashkilotidan
 * to'ldiriladi) va unique(organization_id, number). Qayta ishga tushirishga chidamli.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('certificates', 'organization_id')) {
            Schema::table('certificates', function (Blueprint $t) {
                $t->unsignedBigInteger('organization_id')->nullable()->after('id');
            });
        }

        DB::table('certificates')->whereNull('organization_id')->update([
            'organization_id' => DB::raw('(select organization_id from periodic_exams where periodic_exams.id = certificates.periodic_exam_id)'),
        ]);

        $indexes = collect(Schema::getIndexes('certificates'))->pluck('name');
        $foreignKeys = collect(Schema::getForeignKeys('certificates'))->pluck('name');
        Schema::table('certificates', function (Blueprint $t) use ($indexes, $foreignKeys) {
            $t->unsignedBigInteger('organization_id')->nullable(false)->change();
            if (! $indexes->contains('certificates_organization_id_number_unique')) {
                $t->unique(['organization_id', 'number']);
            }
            if ($indexes->contains('certificates_number_unique')) {
                $t->dropUnique('certificates_number_unique');
            }
            if (! $foreignKeys->contains('certificates_organization_id_foreign')) {
                $t->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            }
        });
    }

    /** Ikki tashkilotda bir xil raqam bo'lsa, umumiy unique qaytmaydi — avval raqamlarni ajrating. */
    public function down(): void
    {
        if (! Schema::hasColumn('certificates', 'organization_id')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('certificates'))->pluck('name');
        $foreignKeys = collect(Schema::getForeignKeys('certificates'))->pluck('name');
        Schema::table('certificates', function (Blueprint $t) use ($indexes, $foreignKeys) {
            if ($foreignKeys->contains('certificates_organization_id_foreign')) {
                $t->dropForeign('certificates_organization_id_foreign');
            }
            if (! $indexes->contains('certificates_number_unique')) {
                $t->unique('number');
            }
            if ($indexes->contains('certificates_organization_id_number_unique')) {
                $t->dropUnique('certificates_organization_id_number_unique');
            }
        });

        Schema::table('certificates', function (Blueprint $t) {
            $t->dropColumn('organization_id');
        });
    }
};
