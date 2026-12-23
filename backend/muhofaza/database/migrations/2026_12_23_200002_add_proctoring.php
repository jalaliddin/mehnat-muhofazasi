<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_types', function (Blueprint $table) {
            $table->enum('proctoring', ['none', 'screen', 'screen_camera'])->default('none');
        });

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->enum('proctoring', ['none', 'screen', 'screen_camera'])->nullable();
            $table->string('start_ip', 45)->nullable();
            $table->string('start_user_agent', 255)->nullable();
            $table->string('device_id', 64)->nullable();
        });

        // Funksiyadan oldin boshlangan testlar nazoratsiz o'tgan: turning keyingi darajasi ularga tegmaydi.
        DB::table('exam_sessions')->where('status', '!=', 'pending')->update(['proctoring' => 'none']);

        Schema::create('exam_session_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->timestamp('occurred_at');
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['exam_session_id', 'occurred_at']);
        });

        Schema::create('exam_session_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['selfie', 'camera', 'screen']);
            $table->enum('trigger', ['selfie', 'periodic', 'event', 'blur']);
            $table->string('path');
            $table->unsignedInteger('size_bytes');
            $table->timestamp('taken_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['exam_session_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_session_snapshots');
        Schema::dropIfExists('exam_session_events');

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn(['proctoring', 'start_ip', 'start_user_agent', 'device_id']);
        });

        Schema::table('exam_types', function (Blueprint $table) {
            $table->dropColumn('proctoring');
        });
    }
};
