<?php

namespace App\Console\Commands;

use App\Models\Producto;
use App\Support\FotosDemo;
use Illuminate\Console\Command;
use Throwable;

/**
 * php artisan tienda:fotos-demo [--forzar]
 * 1) Descarga de Wikimedia Commons las fotos que falten en database/seeders/fotos/.
 * 2) Las copia al disco public y las asigna a los productos de demostración sin foto propia.
 */
class FotosDemoCommand extends Command
{
    protected $signature = 'tienda:fotos-demo {--forzar : Vuelve a descargar aunque ya existan}';

    protected $description = 'Descarga y asigna las fotos de los productos de demostración (Wikimedia Commons)';

    public function handle(): int
    {
        $codigos = array_keys(config('fotos_demo'));
        $descargadas = $errores = 0;

        $this->info('Descargando fotos de Wikimedia Commons...');
        foreach ($codigos as $codigo) {
            try {
                if (FotosDemo::descargar($codigo, (bool) $this->option('forzar'))) {
                    $descargadas++;
                    $this->line("  ✓ {$codigo}");
                    usleep(300000); // Sin prisa: es un servidor público.
                }
            } catch (Throwable $e) {
                $errores++;
                $this->warn("  ✗ {$codigo}: {$e->getMessage()}");
            }
        }

        $asignadas = Producto::withTrashed()->where('es_demo', true)->whereIn('codigo', $codigos)->get()
            ->filter(fn (Producto $p) => FotosDemo::asignar($p))->count();

        $this->newLine();
        $this->info("Descargadas: {$descargadas} · Asignadas a productos: {$asignadas} · Errores: {$errores}");
        if (! is_link(public_path('storage'))) {
            $this->warn('Falta el enlace público de las fotos. Ejecute: php artisan storage:link');
        }

        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
