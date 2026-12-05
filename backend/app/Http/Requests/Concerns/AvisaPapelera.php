<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Validator;

/**
 * Si un valor único choca con un registro que está en la papelera,
 * cambia el mensaje genérico por uno que indique restaurarlo.
 */
trait AvisaPapelera
{
    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelo
     */
    protected function avisarPapelera(Validator $validator, string $modelo, array $campos): void
    {
        foreach ($campos as $campo) {
            if ($validator->errors()->has($campo)
                && $modelo::onlyTrashed()->where($campo, $this->input($campo))->exists()) {
                $validator->errors()->forget($campo);
                $validator->errors()->add($campo, 'Ya existe un registro con ese valor en la papelera; restáurelo.');
            }
        }
    }
}
