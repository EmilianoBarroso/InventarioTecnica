<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Las impresoras no se arreglan en el hospital: se mandan a un proveedor externo.
        Schema::table('mantenimientos', function (Blueprint $table) {
            $table->string('proveedor', 120)->nullable()->after('tecnico');
        });
    }

    public function down(): void
    {
        Schema::table('mantenimientos', function (Blueprint $table) {
            $table->dropColumn('proveedor');
        });
    }
};
