<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchivoPublico extends Model
{
    protected $table = 'archivos_publicos';

    protected $fillable = ['ruta', 'mime', 'tamano', 'contenido'];

    protected $hidden = ['contenido'];
}
