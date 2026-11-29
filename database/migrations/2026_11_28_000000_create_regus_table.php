<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Regu kerja HSSE (A, B, C, D). Tiap regu beranggotakan beberapa petugas dan
 * semua anggotanya boleh mengisi checklist equipment milik regu tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('regu_id')->nullable()->after('fungsi')
                ->constrained('regus')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('regu_id');
        });

        Schema::dropIfExists('regus');
    }
};
