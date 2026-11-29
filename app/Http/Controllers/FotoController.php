<?php

namespace App\Http\Controllers;

use App\Models\ArchivoPublico;
use Illuminate\Support\Facades\Storage;

class FotoController extends Controller
{
    /** GET /fotos/{ruta}: desde la base y, si no está, desde el disco (fotos viejas). */
    public function mostrar(string $ruta)
    {
        $ruta = ltrim($ruta, '/');
        abort_if($ruta === '' || str_contains($ruta, '..'), 404);

        $archivo = ArchivoPublico::where('ruta', $ruta)->first();

        if ($archivo) {
            $contenido = base64_decode($archivo->contenido);
            $mime = $archivo->mime;
        } elseif (Storage::disk('public')->exists($ruta)) {
            $contenido = Storage::disk('public')->get($ruta);
            $mime = Storage::disk('public')->mimeType($ruta) ?: 'application/octet-stream';
        } else {
            abort(404);
        }

        abort_unless(str_starts_with($mime, 'image/'), 404);

        return response($contenido, 200, [
            'Content-Type' => $mime,
            // Cada foto tiene nombre único: el navegador puede guardarla un año
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
