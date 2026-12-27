<?php

namespace App\Http\Requests;

use App\Support\TextoPlano;
use Illuminate\Foundation\Http\FormRequest;

/** Abrir una mesa (POST) o ajustarla (PATCH, solo lo que venga). */
class MesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nombre'))) {
            $this->merge(['nombre' => TextoPlano::limpiar($this->input('nombre'))]);
        }
    }

    public function rules(): array
    {
        $regla = $this->isMethod('post') ? 'required' : 'sometimes|required';

        return [
            'nombre' => "{$regla}|string|min:2|max:40",
            'visible' => 'sometimes|boolean',
            'enfoque_min' => "{$regla}|integer|between:5,120",
            'corto_min' => "{$regla}|integer|between:1,30",
            'largo_min' => "{$regla}|integer|between:1,60",
            'ciclos' => "{$regla}|integer|between:1,12",
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'nombre de la mesa', 'enfoque_min' => 'enfoque', 'corto_min' => 'descanso corto', 'largo_min' => 'descanso largo'];
    }
}
