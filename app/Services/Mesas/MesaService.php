<?php

namespace App\Services\Mesas;

use App\Contracts\CanalDeMesa;
use App\Models\Mesa;
use App\Models\MesaMiembro;
use App\Models\StudySession;
use App\Models\User;
use App\Services\Amistades;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Lo que se puede hacer con una mesa. Cada cambio se cuenta por el canal; quién escucha no es asunto de esta clase. */
class MesaService
{
    /** Sin 0/O, 1/I/L ni vocales: se dicta por teléfono y no arma palabras */
    private const LETRAS = 'BCDFGHJKMNPQRSTVWXYZ23456789';

    public function __construct(private CanalDeMesa $canal, private FotoDeMesa $foto, private Amistades $amistades) {}

    public function abrir(User $user, array $datos): Mesa
    {
        return DB::transaction(function () use ($user, $datos) {
            $this->dejarOtras($user);
            $mesa = Mesa::create([...$datos, 'anfitrion_id' => $user->id, 'codigo' => $this->codigoNuevo()]);
            $this->darLugar($mesa, $user, null);

            return $mesa;
        });
    }

    public function sentar(Mesa $mesa, User $user, ?string $tema): void
    {
        DB::transaction(function () use ($mesa, $user, $tema) {
            Mesa::whereKey($mesa->id)->lockForUpdate()->firstOrFail(); // dos a la vez no pasan del tope
            abort_if($mesa->fresh()->cerrada_en !== null, 410, 'Esa mesa ya se levantó.');
            $ocupa = $mesa->sentados()->where('user_id', $user->id)->exists();
            abort_if(! $ocupa && $mesa->sentados()->count() >= config('mesas.tope'), 422, 'La mesa está llena. Pediles que abran otra.');
            $this->dejarOtras($user, $mesa);
            $this->darLugar($mesa, $user, $tema);
        });
        $this->avisar($mesa, 'llego', $user);
    }

    public function levantar(Mesa $mesa, User $user): void
    {
        $this->quitarLugar($mesa, $user->id);
        $this->avisar($mesa, 'se_fue', $user);
    }

    public function arrancar(Mesa $mesa, User $user): void
    {
        abort_if($mesa->empezo_en !== null, 409, 'La mesa ya arrancó.');
        $mesa->update(['empezo_en' => now()->startOfSecond()->addSeconds(config('mesas.cuenta_regresiva'))]);
        $this->avisar($mesa, 'arranco', $user);
    }

    public function detener(Mesa $mesa, User $user): void
    {
        $mesa->update(['empezo_en' => null]);
        $this->avisar($mesa, 'detuvo', $user);
    }

    public function ajustar(Mesa $mesa, User $user, array $datos): void
    {
        $ritmo = array_intersect_key($datos, array_flip(['enfoque_min', 'corto_min', 'largo_min', 'ciclos']));
        abort_if($ritmo && $mesa->empezo_en !== null, 409, 'El ritmo se cambia con la mesa detenida.');
        $mesa->update($datos);
        $this->avisar($mesa, 'ajuste', $user);
    }

    public function pausar(Mesa $mesa, User $user, bool $pausa): void
    {
        $this->lugar($mesa, $user)->update(['pausa' => $pausa, 'visto_en' => now()]);
        $this->avisar($mesa, 'estado', $user);
    }

    /** Señal de vida. Solo se cuenta si su lugar se veía vacío: si no, sería ruido para toda la mesa. */
    public function latir(Mesa $mesa, User $user): void
    {
        $lugar = $this->lugar($mesa, $user);
        $faltaba = $lugar->visto_en->diffInSeconds(now()) > config('mesas.ausente_segundos');
        $lugar->update(['visto_en' => now()]);
        $seFueron = $this->liberarLugares($mesa);
        if ($faltaba || $seFueron) {
            $this->avisar($mesa, 'estado', $user);
        }
    }

    public function gesto(Mesa $mesa, User $user, string $tipo, ?int $para): void
    {
        $this->lugar($mesa, $user);
        abort_if($para !== null && ! $mesa->sentados()->where('user_id', $para)->exists(), 422, 'Esa persona ya no está en la mesa.');
        $this->canal->gesto($mesa->codigo, $user->id, $para, $tipo);
    }

    /** Alguien empezó o cerró su bloque: cambian los estados y crece el árbol. */
    public function alCambiarSesion(StudySession $sesion): void
    {
        if ($sesion->mesa_id && $mesa = Mesa::find($sesion->mesa_id)) {
            $this->avisar($mesa, $sesion->status === 'completed' ? 'bloque' : 'estado', $sesion->user_id);
        }
    }

    public function actual(User $user): ?Mesa
    {
        $mesa = Mesa::whereNull('cerrada_en')->whereHas('sentados', fn ($q) => $q->where('user_id', $user->id))->latest('id')->first();
        if ($mesa) {
            $this->liberarLugares($mesa, $user->id);
        }

        return $mesa;
    }

    /** Mesas abiertas donde hay alguien que se sigue mutuamente con esta persona. */
    public function deAmistades(User $user): Collection
    {
        $amigos = $this->amistades->de($user)->select('users.id');

        return Mesa::whereNull('cerrada_en')->where('visible', true)
            ->whereHas('sentados', fn ($q) => $q->whereIn('user_id', $amigos))
            ->whereHas('sentados', fn ($q) => $this->conVida($q))
            ->whereDoesntHave('sentados', fn ($q) => $q->where('user_id', $user->id))
            ->with('sentados.user:id,name,username,imagen,retrato')->latest('id')->limit(12)->get();
    }

    public function lugar(Mesa $mesa, User $user): MesaMiembro
    {
        return $mesa->sentados()->where('user_id', $user->id)->first() ?? abort(403, 'Sentate en la mesa para hacer eso.');
    }

    /* ---- Por dentro ---- */

    private function avisar(Mesa $mesa, string $motivo, User|int|null $quien): void
    {
        $this->canal->cambio($mesa->codigo, $this->foto->completa($mesa->refresh()), $motivo, $quien instanceof User ? $quien->id : $quien);
    }

    private function darLugar(Mesa $mesa, User $user, ?string $tema): void
    {
        $lugar = MesaMiembro::firstOrNew(['mesa_id' => $mesa->id, 'user_id' => $user->id]);
        if (! $lugar->exists || $lugar->se_fue_en) {
            $lugar->sentado_en = now();
        }
        $lugar->fill(['tema' => $tema ?? $lugar->tema, 'pausa' => false, 'visto_en' => now(), 'se_fue_en' => null])->save();
    }

    private function quitarLugar(Mesa $mesa, int $userId): void
    {
        DB::transaction(function () use ($mesa, $userId) {
            $mesa->sentados()->where('user_id', $userId)->update(['se_fue_en' => now()]);
            $siguiente = $mesa->sentados()->first();
            if (! $siguiente) {
                $mesa->update(['cerrada_en' => now(), 'empezo_en' => null]);
            } elseif ($mesa->anfitrion_id === $userId) {
                $mesa->update(['anfitrion_id' => $siguiente->user_id]); // la mesa sigue con quien llegó primero
            }
        });
    }

    /** Se está en una mesa a la vez */
    private function dejarOtras(User $user, ?Mesa $menos = null): void
    {
        $otras = Mesa::whereNull('cerrada_en')->when($menos, fn ($q) => $q->whereKeyNot($menos->id))->whereHas('sentados', fn ($q) => $q->where('user_id', $user->id))->get();
        foreach ($otras as $otra) {
            $this->levantar($otra, $user);
        }
    }

    /** Suelta los lugares de quienes no dan señales hace rato y no tienen un bloque corriendo. */
    private function liberarLugares(Mesa $mesa, ?int $menos = null): bool
    {
        $idos = $mesa->sentados()->when($menos, fn ($q) => $q->where('user_id', '!=', $menos))->whereNotIn('id', $this->conVida($mesa->sentados()->getQuery())->select('mesa_miembros.id'))->pluck('user_id');
        $idos->each(fn (int $id) => $this->quitarLugar($mesa, $id));

        return $idos->isNotEmpty();
    }

    private function conVida(Builder $lugares): Builder
    {
        return $lugares->where(fn ($q) => $q->where('visto_en', '>', now()->subMinutes(config('mesas.libera_minutos')))
            ->orWhereExists(fn ($s) => $s->from('study_sessions')->whereColumn('study_sessions.mesa_id', 'mesa_miembros.mesa_id')->whereColumn('study_sessions.user_id', 'mesa_miembros.user_id')
                ->where('study_sessions.status', 'running')->where('study_sessions.ends_at', '>', now())));
    }

    private function codigoNuevo(): string
    {
        do {
            $codigo = implode('', array_map(fn () => self::LETRAS[random_int(0, strlen(self::LETRAS) - 1)], range(1, 6)));
        } while (Mesa::where('codigo', $codigo)->exists());

        return $codigo;
    }
}
