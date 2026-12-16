<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Imtihon turlari va savollar bazalari tashkilotga tegishli bo'ladi.
 *
 * Qoida: har bir tashkilot avval foydalana olgan narsadan foydalanishda davom etadi.
 *  - Tur uni ishlatgan tashkilotlarga (hech kim ishlatmagan bo'lsa — barcha tashkilotlarga) nusxalanadi.
 *  - Baza uni tarkibida ishlatgan yoki test tarixida ishlatgan tashkilotlarga (hech kim bo'lmasa — hammaga)
 *    savollari bilan nusxalanadi; har tashkilotning test tarixi o'z nusxasidagi savollarga yo'naltiriladi.
 *
 * Qayta ishga tushirishga chidamli: ma'lumot qadami faqat organization_id hali bo'sh yozuvlar uchun.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['exam_types', 'question_banks'] as $table) {
            if (! Schema::hasColumn($table, 'organization_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('organization_id')->nullable()->after('id');
                });
            }
        }

        // Nusxalar asl nom bilan yaratiladi — global yagona nom indeksi ma'lumot qadamidan oldin
        // tashkilot ichidagi yagonalikka almashtiriladi (bo'sh organization_id lar to'qnashmaydi).
        $indexes = collect(Schema::getIndexes('question_banks'))->pluck('name');
        Schema::table('question_banks', function (Blueprint $t) use ($indexes) {
            if ($indexes->contains('question_banks_name_unique')) {
                $t->dropUnique('question_banks_name_unique');
            }
            if (! $indexes->contains('question_banks_organization_id_name_unique')) {
                $t->unique(['organization_id', 'name']);
            }
        });

        DB::transaction(function () {
            $orgIds = DB::table('organizations')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
            $this->assignExamTypes($orgIds);
            $this->assignBanks($orgIds);
        });

        foreach (['exam_types', 'question_banks'] as $table) {
            $foreignKeys = collect(Schema::getForeignKeys($table))->pluck('name');
            Schema::table($table, function (Blueprint $t) use ($table, $foreignKeys) {
                $t->unsignedBigInteger('organization_id')->nullable(false)->change();
                if (! $foreignKeys->contains("{$table}_organization_id_foreign")) {
                    $t->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
                }
            });
        }

    }

    /**
     * @param  list<int>  $orgIds
     */
    private function assignExamTypes(array $orgIds): void
    {
        $now = now();

        foreach (DB::table('exam_types')->whereNull('organization_id')->orderBy('id')->get() as $type) {
            $users = DB::table('periodic_exams')->where('exam_type_id', $type->id)
                ->distinct()->orderBy('organization_id')->pluck('organization_id')->map(fn ($id) => (int) $id)->all();
            $targets = $users ?: $orgIds;

            if (! $targets) {
                // Tashkilot umuman yo'q — egasiz tur (yangi o'rnatishda jadvallar bo'sh bo'ladi).
                DB::table('exam_types')->where('id', $type->id)->delete();
                continue;
            }

            DB::table('exam_types')->where('id', $type->id)->update(['organization_id' => $targets[0]]);
            $composition = DB::table('exam_type_question_bank')->where('exam_type_id', $type->id)->get();

            foreach (array_slice($targets, 1) as $orgId) {
                $row = (array) $type;
                unset($row['id']);
                $row['organization_id'] = $orgId;
                $row['created_at'] = $row['updated_at'] = $now;
                $copyId = DB::table('exam_types')->insertGetId($row);

                DB::table('periodic_exams')->where('exam_type_id', $type->id)->where('organization_id', $orgId)
                    ->update(['exam_type_id' => $copyId]);

                foreach ($composition as $item) {
                    DB::table('exam_type_question_bank')->insert([
                        'exam_type_id'     => $copyId,
                        'question_bank_id' => $item->question_bank_id,
                        'question_count'   => $item->question_count,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
            }
        }
    }

    /**
     * @param  list<int>  $orgIds
     */
    private function assignBanks(array $orgIds): void
    {
        $now = now();

        foreach (DB::table('question_banks')->whereNull('organization_id')->orderBy('id')->get() as $bank) {
            $byComposition = DB::table('exam_type_question_bank as c')
                ->join('exam_types as t', 't.id', '=', 'c.exam_type_id')
                ->where('c.question_bank_id', $bank->id)
                ->pluck('t.organization_id');
            $byHistory = DB::table('exam_session_questions as sq')
                ->join('questions as q', 'q.id', '=', 'sq.question_id')
                ->join('exam_sessions as s', 's.id', '=', 'sq.exam_session_id')
                ->join('periodic_exams as pe', 'pe.id', '=', 's.periodic_exam_id')
                ->where('q.question_bank_id', $bank->id)
                ->pluck('pe.organization_id');
            $targets = $byComposition->merge($byHistory)->map(fn ($id) => (int) $id)->unique()->sort()->values()->all() ?: $orgIds;

            if (! $targets) {
                DB::table('question_banks')->where('id', $bank->id)->delete();
                continue;
            }

            DB::table('question_banks')->where('id', $bank->id)->update(['organization_id' => $targets[0]]);
            $questions = DB::table('questions')->where('question_bank_id', $bank->id)->orderBy('id')->get();

            foreach (array_slice($targets, 1) as $orgId) {
                $row = (array) $bank;
                unset($row['id']);
                $row['organization_id'] = $orgId;
                $row['created_at'] = $row['updated_at'] = $now;
                $copyBankId = DB::table('question_banks')->insertGetId($row);

                $questionMap = [];
                foreach ($questions as $question) {
                    $questionRow = (array) $question;
                    unset($questionRow['id']);
                    $questionRow['question_bank_id'] = $copyBankId;
                    $questionMap[$question->id] = DB::table('questions')->insertGetId($questionRow);
                }

                // Shu tashkilot turlarining tarkibi nusxaga yo'naltiriladi.
                $orgTypeIds = DB::table('exam_types')->where('organization_id', $orgId)->pluck('id');
                DB::table('exam_type_question_bank')->where('question_bank_id', $bank->id)
                    ->whereIn('exam_type_id', $orgTypeIds)->update(['question_bank_id' => $copyBankId]);

                // Shu tashkilot test tarixi nusxadagi savollarga yo'naltiriladi.
                $sessionIds = DB::table('exam_sessions as s')
                    ->join('periodic_exams as pe', 'pe.id', '=', 's.periodic_exam_id')
                    ->where('pe.organization_id', $orgId)
                    ->pluck('s.id');
                foreach ($questionMap as $oldId => $newId) {
                    DB::table('exam_session_questions')->where('question_id', $oldId)
                        ->whereIn('exam_session_id', $sessionIds)->update(['question_id' => $newId]);
                }
            }
        }
    }

    /**
     * organization_id ustunlari olib tashlanadi, bazalarning global yagona nomi qaytariladi
     * (to'qnashgan nusxalar nomiga " (ID n)" qo'shiladi). Nusxalar o'chirilmaydi.
     */
    public function down(): void
    {
        if (Schema::hasColumn('question_banks', 'organization_id')) {
            $indexes = collect(Schema::getIndexes('question_banks'))->pluck('name');
            $foreignKeys = collect(Schema::getForeignKeys('question_banks'))->pluck('name');
            Schema::table('question_banks', function (Blueprint $t) use ($indexes, $foreignKeys) {
                if ($foreignKeys->contains('question_banks_organization_id_foreign')) {
                    $t->dropForeign('question_banks_organization_id_foreign');
                }
                if ($indexes->contains('question_banks_organization_id_name_unique')) {
                    $t->dropUnique('question_banks_organization_id_name_unique');
                }
            });

            $seen = [];
            foreach (DB::table('question_banks')->orderBy('id')->get(['id', 'name']) as $bank) {
                $key = mb_strtolower($bank->name);
                if (isset($seen[$key])) {
                    DB::table('question_banks')->where('id', $bank->id)
                        ->update(['name' => mb_substr($bank->name, 0, 230)." (ID {$bank->id})"]);
                } else {
                    $seen[$key] = true;
                }
            }

            Schema::table('question_banks', function (Blueprint $t) {
                $t->dropColumn('organization_id');
                $t->unique('name');
            });
        }

        if (Schema::hasColumn('exam_types', 'organization_id')) {
            $foreignKeys = collect(Schema::getForeignKeys('exam_types'))->pluck('name');
            Schema::table('exam_types', function (Blueprint $t) use ($foreignKeys) {
                if ($foreignKeys->contains('exam_types_organization_id_foreign')) {
                    $t->dropForeign('exam_types_organization_id_foreign');
                }
                $t->dropColumn('organization_id');
            });
        }
    }
};
