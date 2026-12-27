<?php

namespace App\Contracts;

/** Por dónde se entera la mesa, en el momento, de lo que pasa en ella. */
interface CanalDeMesa
{
    /** @param  array<string, mixed>  $foto  cómo quedó la mesa */
    public function cambio(string $codigo, array $foto, string $motivo, ?int $quien = null): void;

    public function gesto(string $codigo, int $de, ?int $para, string $tipo): void;
}
