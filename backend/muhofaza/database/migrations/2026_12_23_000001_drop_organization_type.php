<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Markaziy/Filial" turi faqat yozuv edi: kirish huquqi rolga bog'liq (admin — hammasi).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->enum('type', ['central', 'branch'])->default('branch')->after('code');
        });
    }
};
