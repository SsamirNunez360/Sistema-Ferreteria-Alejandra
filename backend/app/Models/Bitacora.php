<?php

namespace App\Models;

use App\Models\Concerns\Filtrable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bitacora extends Model
{
    use Filtrable;

    protected array $buscables = ['descripcion', 'modelo', 'accion'];

    protected array $ordenables = ['created_at', 'accion', 'modelo'];

    protected function casts(): array
    {
        return ['antes' => 'array', 'despues' => 'array'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * Guarda una entrada. Si no se indica usuario, usa el autenticado.
     */
    public static function registrar(
        string $accion,
        ?Model $modelo = null,
        ?string $descripcion = null,
        ?array $antes = null,
        ?array $despues = null,
        ?User $usuario = null,
    ): self {
        $entrada = new self;
        $entrada->user_id = $usuario?->id ?? auth()->id();
        $entrada->accion = $accion;
        $entrada->modelo = $modelo?->getTable();
        $entrada->modelo_id = $modelo?->getKey();
        $entrada->descripcion = $descripcion;
        $entrada->antes = $antes;
        $entrada->despues = $despues;
        $entrada->ip = request()?->ip();
        $entrada->save();

        return $entrada;
    }
}
