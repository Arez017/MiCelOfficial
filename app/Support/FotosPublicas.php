<?php

namespace App\Support;

use App\Models\ArchivoPublico;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fotos del sistema (stock, historial, perfil).
 *
 * Se guardan en la tabla archivos_publicos (la que manda) y una copia en el
 * disco «public» (rápida en la laptop, temporal en Render). Se sirven por
 * /fotos/{ruta}: primero desde la base y, si no está ahí, desde el disco,
 * así las fotos viejas siguen viéndose.
 */
class FotosPublicas
{
    public const LADO_MAXIMO = 1280;

    public const CALIDAD_JPEG = 80;

    /** Fotos más grandes que esto se guardan tal cual: achicarlas no entraría en memoria. */
    private const PIXELES_MAXIMOS = 40_000_000;

    public static function guardar(UploadedFile $archivo, string $carpeta): string
    {
        $original = (string) file_get_contents($archivo->getRealPath());
        $mime = (string) ($archivo->getMimeType() ?: 'application/octet-stream');
        $extension = strtolower($archivo->guessExtension() ?: $archivo->getClientOriginalExtension() ?: 'bin');

        [$contenido, $mime, $extension] = self::comprimir($original, $mime, $extension);

        $ruta = trim($carpeta, '/').'/'.Str::uuid().'.'.$extension;
        self::guardarContenido($ruta, $contenido, $mime);

        return $ruta;
    }

    public static function guardarContenido(string $ruta, string $contenido, string $mime): void
    {
        ArchivoPublico::updateOrCreate(
            ['ruta' => $ruta],
            ['mime' => $mime, 'tamano' => strlen($contenido), 'contenido' => base64_encode($contenido)],
        );

        Storage::disk('public')->put($ruta, $contenido);
    }

    public static function borrar(?string $ruta): void
    {
        if (! $ruta || self::esExterna($ruta)) {
            return;
        }

        ArchivoPublico::where('ruta', $ruta)->delete();
        Storage::disk('public')->delete($ruta);
    }

    public static function url(?string $ruta): ?string
    {
        if (! $ruta) {
            return null;
        }

        return self::esExterna($ruta) ? $ruta : url('fotos/'.ltrim($ruta, '/'));
    }

    public static function esExterna(string $ruta): bool
    {
        return str_starts_with($ruta, 'http://')
            || str_starts_with($ruta, 'https://')
            || str_starts_with($ruta, 'data:');
    }

    /**
     * Achica la foto a 1280 px de lado y la pasa a JPEG; endereza las fotos de
     * celular que vienen giradas. Si GD no puede leerla (HEIC, GIF animado…)
     * o el resultado pesa más, se queda con la original.
     *
     * @return array{0: string, 1: string, 2: string} contenido, mime, extensión
     */
    public static function comprimir(string $contenido, string $mime, string $extension): array
    {
        $original = [$contenido, $mime, $extension];

        if (! function_exists('imagecreatefromstring') || $mime === 'image/gif') {
            return $original;
        }

        $medidas = @getimagesizefromstring($contenido);
        if (! $medidas || $medidas[0] * $medidas[1] > self::PIXELES_MAXIMOS) {
            return $original;
        }

        $imagen = @imagecreatefromstring($contenido);
        if (! $imagen) {
            return $original;
        }

        $imagen = self::enderezar($imagen, $contenido);

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $escala = min(1, self::LADO_MAXIMO / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255)); // PNG transparentes: fondo blanco
        imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();
        imagejpeg($lienzo, null, self::CALIDAD_JPEG);
        $jpeg = (string) ob_get_clean();

        imagedestroy($imagen);
        imagedestroy($lienzo);

        if ($escala === 1 && strlen($jpeg) >= strlen($contenido)) {
            return $original; // ya era chica y liviana
        }

        return [$jpeg, 'image/jpeg', 'jpg'];
    }

    /** Las fotos de celular guardan el giro en EXIF; al pasarlas a JPEG se perdería. */
    private static function enderezar(\GdImage $imagen, string $contenido): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $imagen;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contenido));
        $giro = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($giro === 0) {
            return $imagen;
        }

        $girada = imagerotate($imagen, $giro, 0);
        if ($girada === false) {
            return $imagen;
        }
        imagedestroy($imagen);

        return $girada;
    }
}
