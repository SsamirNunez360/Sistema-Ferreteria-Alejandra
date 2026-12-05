<?php

namespace App\Models\Concerns;

use App\Models\Bitacora;
use Illuminate\Database\Eloquent\Model;

/**
 * Registra automáticamente en la bitácora: crear, editar, eliminar
 * (a la papelera), restaurar y eliminar definitivamente.
 * Nunca guarda contraseñas ni campos ocultos del modelo.
 */
trait RegistraBitacora
{
    public static function bootRegistraBitacora(): void
    {
        static::created(fn (Model $m) => Bitacora::registrar('crear', $m, $m->etiquetaBitacora(), null, $m->datosBitacora($m->getAttributes())));

        static::updated(function (Model $m) {
            $cambios = $m->datosBitacora($m->getChanges());

            if (array_key_exists('password', $m->getChanges())) {
                $cambios['password'] = '(cambiada)';
            }

            if ($cambios === []) {
                return;
            }

            $antes = array_intersect_key($m->datosBitacora($m->getOriginal()), $cambios);
            Bitacora::registrar('editar', $m, $m->etiquetaBitacora(), $antes, $cambios);
        });

        static::deleted(function (Model $m) {
            $definitivo = ! method_exists($m, 'isForceDeleting') || $m->isForceDeleting();
            Bitacora::registrar($definitivo ? 'eliminar_definitivo' : 'eliminar', $m, $m->etiquetaBitacora());
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (Model $m) => Bitacora::registrar('restaurar', $m, $m->etiquetaBitacora()));
        }
    }

    /**
     * Quita campos ocultos, contraseñas, fechas de control y responsables (ya están en cada fila).
     */
    public function datosBitacora(array $datos): array
    {
        $excluir = array_merge($this->getHidden(), ['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'deleted_by']);

        return array_diff_key($datos, array_flip($excluir));
    }

    /**
     * Texto corto que identifica el registro; cada modelo puede redefinirlo.
     */
    public function etiquetaBitacora(): string
    {
        return class_basename($this).' #'.$this->getKey();
    }
}
