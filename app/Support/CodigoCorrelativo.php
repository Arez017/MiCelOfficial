<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Genera el siguiente código correlativo libre (#OS-0042, REP-013, CEL-007…).
 *
 * Antes cada código salía de «último id + 1», y chocaba con uno existente en
 * cuanto los ids y los códigos dejaban de coincidir (registros borrados,
 * datos importados de otra base). Ahora se toma el número más alto entre
 * los códigos y los ids, y se saltan los que ya estén usados.
 */
class CodigoCorrelativo
{
    /**
     * @param  class-string<Model>  $modelo
     * @param  int  $piso  número a partir del cual empezar si la tabla está vacía
     */
    public static function siguiente(string $modelo, string $columna, string $prefijo, int $digitos, int $piso = 0): string
    {
        $mayorCodigo = $modelo::query()
            ->where($columna, 'like', $prefijo.'%')
            ->pluck($columna)
            ->map(fn ($codigo) => (int) preg_replace('/\D+/', '', substr((string) $codigo, strlen($prefijo))))
            ->max() ?? 0;

        $numero = max($mayorCodigo, (int) ($modelo::query()->max('id') ?? 0), $piso) + 1;

        do {
            $codigo = $prefijo.str_pad((string) $numero++, $digitos, '0', STR_PAD_LEFT);
        } while ($modelo::query()->where($columna, $codigo)->exists());

        return $codigo;
    }
}
