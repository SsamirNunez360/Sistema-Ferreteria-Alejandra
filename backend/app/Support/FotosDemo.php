<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Fotos de los productos de demostración (config/fotos_demo.php, Wikimedia Commons).
 * Original versionado:  database/seeders/fotos/<CODIGO>.jpg
 * Copia pública:        storage/app/public/productos/demo/<CODIGO>.jpg
 */
class FotosDemo
{
    public static function original(string $codigo): string
    {
        return database_path("seeders/fotos/{$codigo}.jpg");
    }

    public static function rutaPublica(string $codigo): string
    {
        return "productos/demo/{$codigo}.jpg";
    }

    /** Descarga el original desde Commons si no está en el repositorio. Devuelve true si lo descargó. */
    public static function descargar(string $codigo, bool $forzar = false): bool
    {
        $datos = config("fotos_demo.{$codigo}");
        if (! $datos || (! $forzar && is_file(self::original($codigo)))) {
            return false;
        }

        // Wikimedia exige un User-Agent que identifique el programa.
        $respuesta = Http::withHeaders(['User-Agent' => 'FerreteriaAlejandra/1.0 (proyecto academico UNAH ISC-305)'])
            ->timeout(30)->retry(2, 1500)->get($datos['url'])->throw();

        file_put_contents(self::original($codigo), $respuesta->body());

        return true;
    }

    /** Copia el original al disco public y lo asigna al producto, salvo que ya tenga una foto propia. */
    public static function asignar(Producto $producto): bool
    {
        if (! is_file(self::original($producto->codigo))) {
            return false;
        }
        if ($producto->foto && $producto->foto !== self::rutaPublica($producto->codigo)) {
            return false; // Foto subida desde el panel: se respeta.
        }

        Storage::disk('public')->put(self::rutaPublica($producto->codigo), file_get_contents(self::original($producto->codigo)));
        $producto->foto = self::rutaPublica($producto->codigo);
        $producto->saveQuietly();

        return true;
    }

    /** Crédito de la foto si el producto usa la foto de demostración; null si es una foto propia. */
    public static function credito(Producto $producto): ?array
    {
        return $producto->foto === self::rutaPublica($producto->codigo) ? config("fotos_demo.{$producto->codigo}") : null;
    }
}
