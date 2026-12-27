<?php

namespace App\Services\Mesas;

use App\Models\Mesa;
use Carbon\CarbonImmutable;

/**
 * El reloj de una mesa. No corre en ningún lado: dada la hora de inicio y el ritmo, en qué fase están todos es una cuenta.
 * La app hace exactamente la misma (LaU: src/utils/mesa/reloj.ts) y las dos se prueban con los mismos casos.
 */
final class RelojDeMesa
{
    public const CUENTA = 'cuenta';

    public const ENFOQUE = 'enfoque';

    public const CORTO = 'corto';

    public const LARGO = 'largo';

    /** Quien llega con al menos esta parte del bloque por delante, lo cuenta como completo */
    private const LLEGO_A_TIEMPO = 0.9;

    public function __construct(private int $empezo, private int $enfoque, private int $corto, private int $largo, private int $ciclos) {}

    public static function de(Mesa $mesa): ?self
    {
        return $mesa->empezo_en ? new self($mesa->empezo_en->timestamp, $mesa->enfoque_min * 60, $mesa->corto_min * 60, $mesa->largo_min * 60, $mesa->ciclos) : null;
    }

    /**
     * @return array{fase: string, bloque: int, empieza: int, termina: int} bloque: cuál enfoque es (o cuál acaba de terminar, en un descanso)
     */
    public function momento(int $ahora): array
    {
        if ($ahora < $this->empezo) {
            return ['fase' => self::CUENTA, 'bloque' => 0, 'empieza' => $ahora, 'termina' => $this->empezo];
        }
        $vuelta = $this->ciclos * $this->enfoque + ($this->ciclos - 1) * $this->corto + $this->largo;
        $vueltas = intdiv($ahora - $this->empezo, $vuelta);
        $desde = $this->empezo + $vueltas * $vuelta;
        for ($i = 1; ; $i++) {
            foreach ([[self::ENFOQUE, $this->enfoque], $i < $this->ciclos ? [self::CORTO, $this->corto] : [self::LARGO, $this->largo]] as [$fase, $dura]) {
                if ($ahora < $desde + $dura) {
                    return ['fase' => $fase, 'bloque' => $vueltas * $this->ciclos + $i, 'empieza' => $desde, 'termina' => $desde + $dura];
                }
                $desde += $dura;
            }
        }
    }

    /**
     * El bloque al que alguien se suma ahora, o null si no están en enfoque.
     *
     * @return ?array{termina: CarbonImmutable, segundos: int}
     */
    public function bloque(int $ahora): ?array
    {
        $m = $this->momento($ahora);
        if ($m['fase'] !== self::ENFOQUE) {
            return null;
        }
        $queda = $m['termina'] - $ahora;

        // Quien llega tarde suma lo que estudie, pero no completa un bloque que no hizo
        return ['termina' => CarbonImmutable::createFromTimestampUTC($m['termina']), 'segundos' => $queda >= $this->enfoque * self::LLEGO_A_TIEMPO ? $queda : $this->enfoque];
    }
}
