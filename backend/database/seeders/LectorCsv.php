<?php

namespace Database\Seeders;

/**
 * Lee un CSV con encabezados y devuelve cada fila como arreglo asociativo.
 */
class LectorCsv
{
    public static function filas(string $ruta): array
    {
        $archivo = fopen($ruta, 'r');
        $encabezados = fgetcsv($archivo, escape: '');
        $filas = [];

        while (($valores = fgetcsv($archivo, escape: '')) !== false) {
            if ($valores === [null]) {
                continue;
            }
            $filas[] = array_combine($encabezados, $valores);
        }

        fclose($archivo);

        return $filas;
    }
}
