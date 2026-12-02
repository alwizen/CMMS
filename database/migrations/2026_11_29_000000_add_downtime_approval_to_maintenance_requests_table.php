<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            // Downtime tidak lagi ditentukan status operasi (Faulty), tetapi
            // oleh keputusan approver saat approve request.
            $table->boolean('downtime_allowed')->default(false)->after('approved_at');
            $table->unsignedInteger('downtime_estimated_minutes')->nullable()->after('downtime_allowed');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropColumn(['downtime_allowed', 'downtime_estimated_minutes']);
        });
    }
};
