<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `users.rol` pasa de un texto cualquiera («Soporte técnico») a un rol: `administrador` o `usuario`.
     * Los usuarios que ya existen pasan a administrador (hoy hacen todo, nadie pierde permisos); los nuevos, a usuario.
     */
    public function up(): void
    {
        DB::table('users')->update(['rol' => 'administrador']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 80)->default('usuario')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 80)->nullable()->default(null)->change();
        });
    }
};
