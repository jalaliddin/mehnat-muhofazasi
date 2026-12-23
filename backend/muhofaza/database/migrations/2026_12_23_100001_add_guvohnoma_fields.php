<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guvohnoma: guruh turi va kasb/razryad/soat/bayonnoma, amaliy baho, o'quvchi rasmi, hujjat turi
 * (`certificates.kind`) va unique(organization_id, kind, number). Qayta ishga tushirishga chidamli.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periodic_exams', function (Blueprint $t) {
            if (! Schema::hasColumn('periodic_exams', 'document_kind')) {
                $t->string('document_kind', 20)->default('certificate');
            }
            if (! Schema::hasColumn('periodic_exams', 'profession')) {
                $t->string('profession')->nullable();
            }
            if (! Schema::hasColumn('periodic_exams', 'qualification_rank')) {
                $t->string('qualification_rank', 50)->nullable();
            }
            if (! Schema::hasColumn('periodic_exams', 'theory_hours')) {
                $t->unsignedSmallInteger('theory_hours')->nullable();
            }
            if (! Schema::hasColumn('periodic_exams', 'practical_hours')) {
                $t->unsignedSmallInteger('practical_hours')->nullable();
            }
            if (! Schema::hasColumn('periodic_exams', 'protocol_number')) {
                $t->string('protocol_number', 50)->nullable();
            }
            if (! Schema::hasColumn('periodic_exams', 'protocol_date')) {
                $t->date('protocol_date')->nullable();
            }
        });

        if (! Schema::hasColumn('exam_results', 'practical_grade')) {
            Schema::table('exam_results', function (Blueprint $t) {
                $t->string('practical_grade', 20)->nullable();
            });
        }

        if (! Schema::hasColumn('employees', 'photo_path')) {
            Schema::table('employees', function (Blueprint $t) {
                $t->string('photo_path')->nullable();
            });
        }

        if (! Schema::hasColumn('certificates', 'kind')) {
            Schema::table('certificates', function (Blueprint $t) {
                $t->string('kind', 20)->default('certificate');
            });
        }

        $indexes = collect(Schema::getIndexes('certificates'))->pluck('name');
        $foreignKeys = collect(Schema::getForeignKeys('certificates'))->pluck('name');
        Schema::table('certificates', function (Blueprint $t) use ($indexes, $foreignKeys) {
            if (! $indexes->contains('certificates_organization_id_kind_number_unique')) {
                $t->unique(['organization_id', 'kind', 'number']);
            }
            // organization_id FK eski unique indeksga tayanishi mumkin — avval FK, keyin indeks.
            if ($indexes->contains('certificates_organization_id_number_unique')) {
                if ($foreignKeys->contains('certificates_organization_id_foreign')) {
                    $t->dropForeign('certificates_organization_id_foreign');
                }
                $t->dropUnique('certificates_organization_id_number_unique');
                $t->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            }
        });
    }

    /**
     * Bitta tashkilotda sertifikat va guvohnoma bir xil raqamga ega bo'lsa, unique(organization_id, number)
     * qaytmaydi va `down()` muvaffaqiyatsiz tugaydi — avval raqamlarni ajrating.
     */
    public function down(): void
    {
        $indexes = collect(Schema::getIndexes('certificates'))->pluck('name');
        $foreignKeys = collect(Schema::getForeignKeys('certificates'))->pluck('name');
        Schema::table('certificates', function (Blueprint $t) use ($indexes, $foreignKeys) {
            if (! $indexes->contains('certificates_organization_id_number_unique')) {
                $t->unique(['organization_id', 'number']);
            }
            if ($indexes->contains('certificates_organization_id_kind_number_unique')) {
                if ($foreignKeys->contains('certificates_organization_id_foreign')) {
                    $t->dropForeign('certificates_organization_id_foreign');
                }
                $t->dropUnique('certificates_organization_id_kind_number_unique');
                $t->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            }
        });

        if (Schema::hasColumn('certificates', 'kind')) {
            Schema::table('certificates', fn (Blueprint $t) => $t->dropColumn('kind'));
        }
        if (Schema::hasColumn('employees', 'photo_path')) {
            Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('photo_path'));
        }
        if (Schema::hasColumn('exam_results', 'practical_grade')) {
            Schema::table('exam_results', fn (Blueprint $t) => $t->dropColumn('practical_grade'));
        }

        $columns = array_values(array_filter([
            'document_kind', 'profession', 'qualification_rank', 'theory_hours',
            'practical_hours', 'protocol_number', 'protocol_date',
        ], fn ($c) => Schema::hasColumn('periodic_exams', $c)));
        if ($columns) {
            Schema::table('periodic_exams', fn (Blueprint $t) => $t->dropColumn($columns));
        }
    }
};
