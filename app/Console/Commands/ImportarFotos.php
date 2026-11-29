<?php

namespace App\Console\Commands;

use App\Models\ArchivoPublico;
use App\Support\FotosPublicas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImportarFotos extends Command
{
    protected $signature = 'fotos:importar';

    protected $description = 'Copia a la base de datos las fotos que están en storage/app/public (stock, historial, perfiles)';

    public function handle(): int
    {
        $disco = Storage::disk('public');
        $importadas = 0;
        $yaEstaban = 0;
        $bytes = 0;

        foreach ($disco->allFiles() as $ruta) {
            $mime = (string) $disco->mimeType($ruta);
            if (! str_starts_with($mime, 'image/')) {
                continue;
            }
            if (ArchivoPublico::where('ruta', $ruta)->exists()) {
                $yaEstaban++;

                continue;
            }

            // Se conserva la misma ruta, porque así está guardada en las tablas
            [$contenido, $mime] = FotosPublicas::comprimir($disco->get($ruta), $mime, pathinfo($ruta, PATHINFO_EXTENSION));
            ArchivoPublico::create([
                'ruta' => $ruta,
                'mime' => $mime,
                'tamano' => strlen($contenido),
                'contenido' => base64_encode($contenido),
            ]);
            $importadas++;
            $bytes += strlen($contenido);
            $this->line("  ✓ {$ruta}");
        }

        $this->info(sprintf('Listo: %d fotos importadas (%.1f MB), %d ya estaban.', $importadas, $bytes / 1048576, $yaEstaban));

        return self::SUCCESS;
    }
}
