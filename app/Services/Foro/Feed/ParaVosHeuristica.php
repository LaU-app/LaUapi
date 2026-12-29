<?php

namespace App\Services\Foro\Feed;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Para vos" como heurística explicable (pesos en config/foro.php).
 *
 * puntaje = afinidad por materia + actualidad + utilidad relativa suavizada + vínculo con quien publica
 *
 * Después se reordena para variar autores y se reservan lugares para preguntas nuevas sin respuesta.
 * Señales: intereses elegidos, materias donde se marcó "Me sirve" o se guardó, y a quién se sigue.
 * No usa mensajes privados, ni likes como utilidad.
 */
class ParaVosHeuristica implements EstrategiaFeed
{
    public function ordenar(Builder $visibles, User $viewer): ?array
    {
        $cfg = config('foro.para_vos');
        $intereses = collect($viewer->intereses ?? [])->mapWithKeys(fn ($m) => [$this->clave($m) => $m]);
        $marcadas = $this->materiasMarcadas($viewer);
        $seguidos = DB::table('followers')->where('follower_id', $viewer->id)->pluck('user_id')->flip();

        $candidatos = $visibles
            ->where('posts.created_at', '>=', now()->subDays($cfg['dias']))
            ->select(['posts.id', 'posts.user_id', 'posts.materia', 'posts.es_pregunta', 'posts.created_at'])
            ->withCount([
                'comentarios', 'utilidades',
                'comentarios as respuestas_ajenas' => fn ($q) => $q->whereColumn('comentarios.user_id', '!=', 'posts.user_id'),
            ])
            ->with('user:id,name,username')
            ->orderByDesc('posts.created_at')->orderByDesc('posts.id')
            ->limit($cfg['candidatos'])
            ->get();

        $tienePreguntasRespondidas = $candidatos->contains(fn ($p) => $p->user_id === $viewer->id && $p->es_pregunta && $p->respuestas_ajenas > 0);
        if ($intereses->isEmpty() && $marcadas->isEmpty() && $seguidos->isEmpty() && ! $tienePreguntasRespondidas) {
            return null;
        }

        // Utilidad relativa a lo habitual en el foro y suavizada: con pocas marcas pesa poco.
        $habitual = max($cfg['muestra_minima'], (float) $candidatos->where('utilidades_count', '>', 0)->avg('utilidades_count'));

        $puntuados = $candidatos->map(function ($p) use ($cfg, $intereses, $marcadas, $seguidos, $habitual, $viewer) {
            $materia = $p->materia ? $this->clave($p->materia) : null;
            $marcas = $materia ? ($marcadas[$materia] ?? 0) : 0;
            $afinidad = min(1, ($materia && $intereses->has($materia) ? 0.7 : 0) + $marcas / ($marcas + 2));
            $horas = max(0, $p->created_at->diffInMinutes(now(), true) / 60);
            $utilidad = $p->utilidades_count / ($p->utilidades_count + $habitual);
            $propiaRespondida = $p->user_id === $viewer->id && $p->es_pregunta && $p->respuestas_ajenas > 0;

            $pesos = $cfg['pesos'];
            $puntaje = $pesos['afinidad'] * $afinidad
                + $pesos['actualidad'] * (0.5 ** ($horas / $cfg['vida_media_horas']))
                + $pesos['utilidad'] * $utilidad
                + $pesos['vinculo'] * ($seguidos->has($p->user_id) ? 1 : 0);
            // Lo propio solo sube si alguien respondió: es la duda que la persona vino a revisar.
            if ($p->user_id === $viewer->id) {
                $puntaje = $propiaRespondida ? $puntaje + 0.35 * (0.5 ** ($horas / $cfg['vida_media_horas'])) : $puntaje * 0.5;
            }

            return [
                'id' => $p->id,
                'autor' => $p->user_id,
                'puntaje' => round($puntaje, 6),
                'fecha' => $p->created_at->getTimestamp(),
                'sin_respuesta' => $p->es_pregunta && $p->comentarios_count === 0 && $p->user_id !== $viewer->id && $horas <= $cfg['horas_pregunta_nueva'],
                'motivo' => $this->motivo($p, $propiaRespondida, $materia, $intereses, $marcas, $seguidos),
            ];
        });

        return $this->mezclar($puntuados, $cfg);
    }

    /** Solo motivos que la persona puede comprobar en su cuenta. */
    private function motivo($p, bool $propiaRespondida, ?string $materia, Collection $intereses, int $marcas, Collection $seguidos): ?array
    {
        return match (true) {
            $propiaRespondida => ['tipo' => 'respondida', 'texto' => $p->respuestas_ajenas === 1 ? 'Respondieron tu pregunta' : "Tu pregunta tiene {$p->respuestas_ajenas} respuestas"],
            $materia && $intereses->has($materia) => ['tipo' => 'interes', 'texto' => "Elegiste {$p->materia} en tus intereses"],
            $marcas > 0 => ['tipo' => 'utilidad', 'texto' => "Marcaste «Me sirve» en {$p->materia}"],
            $seguidos->has($p->user_id) => ['tipo' => 'seguido', 'texto' => 'Seguís a '.($p->user?->name ?? 'esta persona')],
            default => null,
        };
    }

    /** Orden determinista: puntaje, fecha, id. Penaliza autores repetidos y reserva lugares a preguntas nuevas. */
    private function mezclar(Collection $puntuados, array $cfg): array
    {
        $comparar = fn ($a, $b) => [$b['puntaje'], $b['fecha'], $b['id']] <=> [$a['puntaje'], $a['fecha'], $a['id']];
        $pendientes = $puntuados->sort($comparar)->values()->all();
        $orden = [];
        $recientes = []; // últimos autores mostrados

        while ($pendientes !== []) {
            $lugar = count($orden) + 1;
            $elegido = null;
            if ($lugar % $cfg['cada_cuantos_pregunta'] === 0) {
                foreach ($pendientes as $i => $p) {
                    if ($p['sin_respuesta'] && ! in_array($p['autor'], array_slice($recientes, -1), true)) {
                        $elegido = $i;
                        $pendientes[$i]['motivo'] ??= ['tipo' => 'sin_respuesta', 'texto' => 'Pregunta nueva, todavía sin respuesta'];
                        break;
                    }
                }
            }
            if ($elegido === null) {
                // La penalización máxima es 3 veces, así que basta con mirar una ventana corta del orden base.
                $mejor = -INF;
                foreach (array_slice($pendientes, 0, 40, true) as $i => $p) {
                    $repetidos = count(array_keys($recientes, $p['autor'], true));
                    $valor = $p['puntaje'] - $cfg['penalizacion_autor'] * $repetidos;
                    if ($valor > $mejor) {
                        [$mejor, $elegido] = [$valor, $i];
                    }
                }
            }
            $p = $pendientes[$elegido];
            array_splice($pendientes, $elegido, 1);
            $orden[$p['id']] = $p['motivo'];
            $recientes = array_slice([...$recientes, $p['autor']], -3);
        }

        return $orden;
    }

    /** materia normalizada => cuántas veces la persona marcó o guardó algo de ella */
    private function materiasMarcadas(User $viewer): Collection
    {
        $desde = now()->subDays(180);
        $posts = DB::table('utilidades')->join('posts', 'posts.id', '=', 'utilidades.post_id')
            ->where('utilidades.user_id', $viewer->id)->where('utilidades.created_at', '>=', $desde)->select('posts.materia');
        $respuestas = DB::table('utilidades')->join('comentarios', 'comentarios.id', '=', 'utilidades.comentario_id')
            ->join('posts', 'posts.id', '=', 'comentarios.post_id')
            ->where('utilidades.user_id', $viewer->id)->where('utilidades.created_at', '>=', $desde)->select('posts.materia');
        $guardados = DB::table('guardados')->join('posts', 'posts.id', '=', 'guardados.post_id')
            ->where('guardados.user_id', $viewer->id)->where('guardados.created_at', '>=', $desde)->select('posts.materia');

        return $posts->unionAll($respuestas)->unionAll($guardados)->get()->pluck('materia')->filter()
            ->countBy(fn ($m) => $this->clave($m));
    }

    private function clave(string $materia): string
    {
        return mb_strtolower(\Illuminate\Support\Str::ascii(trim($materia)));
    }
}
