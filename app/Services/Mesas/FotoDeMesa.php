<?php

namespace App\Services\Mesas;

use App\Models\Mesa;
use App\Models\MesaMiembro;
use Illuminate\Support\Collection;

/** Cómo se cuenta una mesa hacia afuera. Es igual para todos: viaja por el canal compartido. */
class FotoDeMesa
{
    /** @return array<string, mixed> */
    public function completa(Mesa $mesa): array
    {
        $sentados = $mesa->sentados()->with('user:id,name,username,imagen,retrato')->get();
        $sesiones = $mesa->sesiones()->where('status', '!=', 'cancelled')->get(['user_id', 'status', 'duration_seconds', 'started_at', 'ends_at']);
        $porPersona = $sesiones->groupBy('user_id');

        return [
            ...$this->datos($mesa),
            'ritmo' => ['enfoque' => $mesa->enfoque_min, 'corto' => $mesa->corto_min, 'largo' => $mesa->largo_min, 'ciclos' => $mesa->ciclos],
            'tope' => config('mesas.tope'),
            'miembros' => $sentados->map(fn (MesaMiembro $m) => $this->miembro($m, $porPersona->get($m->user_id, collect())))->all(),
            'segundos' => (int) $sesiones->sum('duration_seconds'),
            'bloques' => $sesiones->where('status', 'completed')->count(),
            'hecha_en' => now()->getTimestampMs(), // dos fotos pueden llegar desordenadas: vale la más nueva
        ];
    }

    /** Para la lista de mesas de tus amistades */
    public function resumen(Mesa $mesa): array
    {
        return [...$this->datos($mesa), 'personas' => $mesa->sentados->map(fn (MesaMiembro $m) => $m->user->only(['id', 'name', 'username', 'imagen_url', 'retrato']))->all(), 'tope' => config('mesas.tope'),
            'fase' => RelojDeMesa::de($mesa)?->momento(now()->timestamp)['fase']];
    }

    private function datos(Mesa $mesa): array
    {
        return ['codigo' => $mesa->codigo, 'nombre' => $mesa->nombre, 'anfitrion_id' => $mesa->anfitrion_id, 'visible' => $mesa->visible,
            'empezo_en' => $mesa->empezo_en?->toISOString(), 'cerrada' => $mesa->cerrada_en !== null];
    }

    private function miembro(MesaMiembro $m, Collection $sesiones): array
    {
        $bloque = $sesiones->firstWhere('status', 'running');

        return [
            ...$m->user->only(['id', 'name', 'username', 'imagen_url', 'retrato']),
            'tema' => $m->tema, 'pausa' => $m->pausa, 'visto_en' => $m->visto_en->toISOString(),
            // Con el teléfono bloqueado no hay latidos, pero el bloque sigue: hasta esta hora está en enfoque
            'enfocado_desde' => $bloque?->started_at?->toISOString(), 'enfocado_hasta' => $bloque?->ends_at?->toISOString(),
            'segundos' => (int) $sesiones->sum('duration_seconds'),
        ];
    }
}
