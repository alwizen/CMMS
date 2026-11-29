<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul HSSE bulanan: master equipment/checklist terpisah dari MOS, serta
 * inspection bulanan (As Found / As Left) yang direview SPV HSSE lalu FTM.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hsse_equipment_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hsse_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hsse_equipment_type_id')
                ->constrained('hsse_equipment_types')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()
                ->constrained('areas')->nullOnDelete();
            $table->foreignId('regu_id')->nullable()
                ->constrained('regus')->nullOnDelete();
            $table->string('code', 100);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['hsse_equipment_type_id', 'is_active']);
        });

        Schema::create('hsse_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hsse_equipment_type_id')
                ->constrained('hsse_equipment_types')->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['hsse_equipment_type_id', 'is_active']);
        });

        Schema::create('hsse_monthly_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_number', 50)->unique();
            // Periode bulanan dalam format YYYY-MM.
            $table->string('period', 7)->unique();
            $table->string('status', 20)->default('Draft');

            // Review tahap 1: SPV HSSE.
            $table->string('approval_status', 20)->default('Pending');
            $table->text('approval_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            // Review tahap 2 (final): FTM.
            $table->string('final_approval_status', 20)->default('Pending');
            $table->text('final_approval_notes')->nullable();
            $table->foreignId('final_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('final_approved_at')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('hsse_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hsse_monthly_inspection_id')
                ->constrained('hsse_monthly_inspections')->cascadeOnDelete();
            $table->foreignId('hsse_equipment_id')
                ->constrained('hsse_equipment')->cascadeOnDelete();
            $table->foreignId('hsse_checklist_item_id')
                ->constrained('hsse_checklist_items')->cascadeOnDelete();
            // Snapshot regu equipment saat inspection digenerate.
            $table->foreignId('regu_id')->nullable()->constrained('regus')->nullOnDelete();

            $table->string('as_found', 2)->nullable();
            $table->string('as_left', 2)->nullable();
            $table->boolean('executed')->default(false);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(
                ['hsse_monthly_inspection_id', 'hsse_equipment_id', 'hsse_checklist_item_id'],
                'hsse_inspection_items_unique',
            );
            $table->index(['hsse_monthly_inspection_id', 'regu_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hsse_inspection_items');
        Schema::dropIfExists('hsse_monthly_inspections');
        Schema::dropIfExists('hsse_checklist_items');
        Schema::dropIfExists('hsse_equipment');
        Schema::dropIfExists('hsse_equipment_types');
    }
};
