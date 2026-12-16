<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat sozlamalari har tashkilotga: bitta global yozuv o'rniga har tashkilotning o'z yozuvi.
 * Mavjud global yozuv har bir tashkilotga nusxalanadi (sertifikatlar avvalgidek chiqadi), so'ng o'chiriladi.
 * Qayta ishga tushirishga chidamli; DDL tranzaksiyadan tashqarida.
 */
return new class extends Migration
{
    private const FIELDS = ['institution_name', 'commission_chair_name', 'director_name', 'inspector_name', 'city'];

    public function up(): void
    {
        if (! Schema::hasColumn('certificate_settings', 'organization_id')) {
            Schema::table('certificate_settings', function (Blueprint $t) {
                $t->unsignedBigInteger('organization_id')->nullable()->after('id');
            });
        }

        DB::transaction(function () {
            $global = DB::table('certificate_settings')->whereNull('organization_id')->orderBy('id')->first();
            if (! $global) {
                return;
            }

            $values = collect((array) $global)->only(self::FIELDS)->all();
            $taken = DB::table('certificate_settings')->whereNotNull('organization_id')->pluck('organization_id')->all();
            $now = now();
            foreach (DB::table('organizations')->whereNotIn('id', $taken)->orderBy('id')->pluck('id') as $orgId) {
                DB::table('certificate_settings')->insert($values + [
                    'organization_id' => $orgId, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            DB::table('certificate_settings')->whereNull('organization_id')->delete();
        });

        $indexes = collect(Schema::getIndexes('certificate_settings'))->pluck('name');
        $foreignKeys = collect(Schema::getForeignKeys('certificate_settings'))->pluck('name');
        Schema::table('certificate_settings', function (Blueprint $t) use ($indexes, $foreignKeys) {
            $t->unsignedBigInteger('organization_id')->nullable(false)->change();
            if (! $indexes->contains('certificate_settings_organization_id_unique')) {
                $t->unique('organization_id');
            }
            if (! $foreignKeys->contains('certificate_settings_organization_id_foreign')) {
                $t->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            }
        });
    }

    /** Birinchi tashkilotning yozuvi global yozuvga aylanadi, qolganlari o'chadi. */
    public function down(): void
    {
        if (! Schema::hasColumn('certificate_settings', 'organization_id')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('certificate_settings'))->pluck('name');
        $foreignKeys = collect(Schema::getForeignKeys('certificate_settings'))->pluck('name');
        Schema::table('certificate_settings', function (Blueprint $t) use ($indexes, $foreignKeys) {
            if ($foreignKeys->contains('certificate_settings_organization_id_foreign')) {
                $t->dropForeign('certificate_settings_organization_id_foreign');
            }
            if ($indexes->contains('certificate_settings_organization_id_unique')) {
                $t->dropUnique('certificate_settings_organization_id_unique');
            }
        });

        $keep = DB::table('certificate_settings')->orderBy('organization_id')->orderBy('id')->value('id');
        DB::table('certificate_settings')->when($keep, fn ($q) => $q->where('id', '!=', $keep))->delete();

        Schema::table('certificate_settings', function (Blueprint $t) {
            $t->dropColumn('organization_id');
        });
    }
};
