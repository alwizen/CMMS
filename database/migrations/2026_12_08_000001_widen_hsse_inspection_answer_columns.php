<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lebarkan kolom jawaban inspection HSSE agar bisa menampung nilai pengukuran
 * kuantitatif (mis. "4.5", "12.345"), bukan hanya skala 0/1/4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hsse_inspection_items', function (Blueprint $table) {
            $table->string('as_found', 30)->nullable()->change();
            $table->string('as_left', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('hsse_inspection_items', function (Blueprint $table) {
            $table->string('as_found', 2)->nullable()->change();
            $table->string('as_left', 2)->nullable()->change();
        });
    }
};
