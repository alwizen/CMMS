<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lengkapi master item checklist HSSE dengan tipe pekerjaan dan tipe jawaban
 * (kualitatif / kuantitatif), mengikuti pola Maintenance Checklist (Activity).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hsse_checklist_items', function (Blueprint $table) {
            $table->string('type', 50)->default('inspection')->after('name');
            $table->string('answer_type', 30)->default('qualitative')->after('type');
            $table->text('reference')->nullable()->after('answer_type');
            $table->decimal('optimum', 12, 3)->nullable()->after('reference');
            $table->decimal('minimum', 12, 3)->nullable()->after('optimum');
            $table->decimal('maximum', 12, 3)->nullable()->after('minimum');
            $table->string('unit', 30)->nullable()->after('maximum');
        });
    }

    public function down(): void
    {
        Schema::table('hsse_checklist_items', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'answer_type',
                'reference',
                'optimum',
                'minimum',
                'maximum',
                'unit',
            ]);
        });
    }
};
