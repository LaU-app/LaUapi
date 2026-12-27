<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Universidad;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge([
                'username' => strtolower(trim((string) $this->input('username'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:15|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:aspirante,estudiante,egresado',
            'email' => 'required|email|unique:users',
            // La app ofrece "todavía no sé" a quien va a entrar pronto
            'carrera_id' => 'nullable|required_unless:role,aspirante|exists:carreras,id',
            // Como función no se evaluaba si el campo faltaba: un estudiante podía registrarse sin universidad
            'universidad_id' => 'nullable|required_if:role,estudiante,egresado|exists:universidades,id',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $role = $this->input('role');
            $email = $this->input('email');
            $universidadId = $this->input('universidad_id');

            // VALIDACIÓN 1: Aspirantes NO pueden usar correos .edu.sv
            if ($role === 'aspirante' && str_ends_with(strtolower($email), '.edu.sv')) {
                $validator->errors()->add('email', 'Los aspirantes no pueden usar correos institucionales (.edu.sv)');
                return; // Detener validaciones adicionales
            }

            // VALIDACIÓN 2: Estudiantes/Egresados DEBEN usar correo institucional de su universidad
            if (($role === 'estudiante' || $role === 'egresado') && $universidadId) {
                $universidad = Universidad::find($universidadId);
                if ($universidad && !str_ends_with(strtolower($email), strtolower($universidad->dominio))) {
                    $validator->errors()->add('email', "Solo se aceptan correos institucionales {$universidad->dominio}");
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'universidad_id.required_if' => 'Debes seleccionar una universidad',
            'universidad_id.exists' => 'La universidad seleccionada no existe',
            'carrera_id.required_unless' => 'Debes seleccionar una carrera',
            'carrera_id.exists' => 'La carrera seleccionada no existe',
            'email.unique' => 'Este correo ya está registrado',
            'username.unique' => 'Este nombre de usuario ya está en uso',
            'role.required' => 'Debes seleccionar un rol',
            'role.in' => 'El rol debe ser aspirante, estudiante o egresado',
            'password.confirmed' => 'Las contraseñas no coinciden',
        ];
    }
}
