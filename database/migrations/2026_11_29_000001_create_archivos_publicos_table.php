<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las fotos (stock, historial, perfil) se guardan también en la base de datos.
 * En Render el disco se borra en cada reinicio; la base no.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos_publicos', function (Blueprint $table) {
            $table->id();
            $table->string('ruta')->unique();      // ej. stock/9f1c….jpg
            $table->string('mime', 100);
            $table->unsignedInteger('tamano');     // bytes reales (sin base64)
            $table->longText('contenido');         // base64: funciona igual en PostgreSQL y SQLite
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_publicos');
    }
};
