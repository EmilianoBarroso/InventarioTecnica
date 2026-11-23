<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toner', function (Blueprint $table) {
            $table->id();
            $table->string('marca', 80);
            $table->string('modelo', 80);
            $table->unsignedInteger('cantidad')->default(0);
            $table->unsignedInteger('minimo')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toner');
    }
};
