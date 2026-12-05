<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Modelo base heredable: borrado suave y auditoría de responsables.
 *
 * - created_by: quién creó el registro.
 * - updated_by: el último usuario que lo actualizó (o restauró).
 * - deleted_by: quién lo envió a la papelera (null si está activo).
 *
 * El usuario sale de la autenticación (sesión web o token de Sanctum); el cliente
 * nunca envía estos campos y no van en $fillable. User no hereda de esta clase.
 * Si un hijo redefine booted(), debe llamar a parent::booted().
 */
abstract class ModelBase extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        // Sin sesión (seeders o consola) se conserva el responsable que asignó el seeder.
        // El cliente nunca puede enviarlo: no está en $fillable ni en los campos que guardan los controladores.
        static::creating(function (ModelBase $model) {
            $model->created_by = Auth::id() ?? $model->created_by;
            $model->updated_by = null;
            $model->deleted_by = null;
            $model->deleted_at = null;
        });

        // Sin save() aquí: provocaría recursión. Se asigna y el guardado original continúa.
        static::updating(function (ModelBase $model) {
            $model->updated_by = Auth::id();
        });

        static::deleting(function (ModelBase $model) {
            if ($model->isForceDeleting()) {
                throw new LogicException('Solo se permite el borrado suave.');
            }

            // El borrado suave no guarda otros atributos: se persiste sin disparar updating.
            $model->deleted_by = Auth::id();
            $model->saveQuietly();
        });

        static::restoring(function (ModelBase $model) {
            $model->deleted_by = null;
        });
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    public function eliminador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by')->withTrashed();
    }
}
