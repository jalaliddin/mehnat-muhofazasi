<?php

use App\Models\ExamSession;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->char('access_code', 8)->nullable()->after('token');
        });

        foreach (DB::table('exam_sessions')->pluck('id') as $id) {
            DB::table('exam_sessions')->where('id', $id)->update(['access_code' => ExamSession::newAccessCode()]);
        }

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->unique('access_code');
        });

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->char('access_code', 8)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropUnique(['access_code']);
        });

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn('access_code');
        });
    }
};
