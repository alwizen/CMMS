<?php

use App\Support\FieldPanelPermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Pastikan role HSSE baru (petugas `hsse` & approver final `ftm`) tersedia,
 * lalu sinkronkan permission panel lapangan untuk petugas HSSE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Role::findOrCreate('hsse', 'web');
        Role::findOrCreate('ftm', 'web');

        FieldPanelPermissions::sync();
    }

    public function down(): void
    {
        // Role & permission tidak dicabut: pengaturan hak akses permanen.
    }
};
