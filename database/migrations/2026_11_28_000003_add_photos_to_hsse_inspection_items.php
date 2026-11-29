<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto dokumentasi opsional untuk tiap item checklist HSSE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hsse_inspection_items', function (Blueprint $table) {
            $table->json('photos')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('hsse_inspection_items', function (Blueprint $table) {
            $table->dropColumn('photos');
        });
    }
};
