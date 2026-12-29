<?php

namespace App\Http\Requests;

use App\Services\Foro\StickerService;
use App\Support\TextoPlano;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Rincón del perfil: la tapa y los stickers o textos que flotan alrededor del retrato. */
class RinconRequest extends FormRequest
{
    public const MAX_OBJETOS = 12;

    /** Qué puede valer cada clase de objeto. «propio» y «giphy» además se comprueban: terminan en una imagen. */
    private const VALORES = [
        'sticker' => '/^[a-z0-9]{1,20}$/D',
        'propio' => '/^[a-z0-9]{16}$/D',
        'giphy' => '/^[A-Za-z0-9]{1,40}$/D',
        'texto' => '/^.{1,28}$/uD',
    ];

    private const SLUG = 'regex:/^[a-z0-9_-]{1,24}$/D';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $objetos = $this->input('objetos');
        if (! is_array($objetos)) {
            return;
        }
        // Uno de más alcanza para que falle el límite sin validar una lista enorme
        $this->merge(['objetos' => array_map(
            fn ($o) => is_array($o) && ($o['tipo'] ?? null) === 'texto' && is_string($o['valor'] ?? null)
                ? [...$o, 'valor' => TextoPlano::limpiar($o['valor'])] : $o,
            array_slice(array_values($objetos), 0, self::MAX_OBJETOS + 1),
        )]);
    }

    public function rules(): array
    {
        return [
            'tapa' => ['required', 'string', self::SLUG],
            'objetos' => ['present', 'array', 'max:'.self::MAX_OBJETOS],
            'objetos.*' => ['array'],
            'objetos.*.id' => ['required', 'string', self::SLUG, 'distinct:strict'],
            'objetos.*.tipo' => ['required', 'string', 'in:'.implode(',', array_keys(self::VALORES))],
            'objetos.*.valor' => ['bail', 'required', 'string', function (string $atributo, string $valor, \Closure $fail) {
                $tipo = $this->input(Str::replaceLast('valor', 'tipo', $atributo));
                if (! is_string($tipo) || ! isset(self::VALORES[$tipo])) {
                    return; // ya lo rechaza la regla del tipo
                }
                if (! preg_match(self::VALORES[$tipo], $valor)) {
                    $fail($tipo === 'texto' ? 'El texto puede tener hasta 28 caracteres.' : 'Ese sticker no es válido.');
                } elseif (in_array($tipo, ['propio', 'giphy'], true) && ! app(StickerService::class)->puedeUsar($this->user(), $tipo, $valor)) {
                    $fail('Ese sticker ya no está disponible. Quitalo y probá de nuevo.');
                }
            }],
            'objetos.*.x' => ['required', 'numeric', 'between:0,100'],
            'objetos.*.y' => ['required', 'numeric', 'between:0,100'],
            'objetos.*.giro' => ['required', 'numeric', 'between:-180,180'],
            'objetos.*.escala' => ['required', 'numeric', 'between:0.5,2.2'],
            'objetos.*.estilo' => ['nullable', 'string', self::SLUG],
        ];
    }

    /** Solo las claves conocidas y redondeadas: es lo que se guarda. */
    public function rincon(): array
    {
        $datos = $this->validated();

        return ['tapa' => $datos['tapa'], 'objetos' => array_map(fn (array $o) => [
            'id' => $o['id'],
            'tipo' => $o['tipo'],
            'valor' => $o['valor'],
            'x' => round((float) $o['x'], 1),
            'y' => round((float) $o['y'], 1),
            'giro' => round((float) $o['giro'], 1),
            'escala' => round((float) $o['escala'], 2),
        ] + (isset($o['estilo']) ? ['estilo' => $o['estilo']] : []), array_values($datos['objetos'] ?? []))];
    }
}
