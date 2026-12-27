<?php

namespace Tests\Feature;

use App\Services\Foro\Feed\EstrategiaFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class ForoFeedTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    public function test_perfiles_con_intereses_opuestos_reciben_ordenes_distintos_y_reproducibles(): void
    {
        $autores = collect(range(1, 6))->map(fn ($i) => $this->persona("autor{$i}"));
        foreach ($autores as $i => $autor) {
            $this->hilo($autor, ['titulo' => "Cálculo {$i}", 'materia' => 'Cálculo I'], 100 + $i);
            $this->hilo($autor, ['titulo' => "Romano {$i}", 'materia' => 'Derecho Romano'], 100 + $i);
        }
        $mate = $this->persona('mate', ['intereses' => ['Cálculo I']]);
        $derecho = $this->persona('derecho', ['intereses' => ['derecho romano']]); // sin importar mayúsculas

        $feedMate = $this->como($mate)->getJson('/api/feed?orden=para_vos')->assertOk();
        $feedDerecho = $this->como($derecho)->getJson('/api/feed?orden=para_vos')->assertOk();

        $feedMate->assertJsonPath('meta.estrategia', 'para_vos')->assertJsonPath('meta.heuristica', true);
        $this->assertSame(['Cálculo I'], collect($feedMate->json('data'))->take(5)->pluck('materia')->unique()->values()->all());
        $this->assertSame(['Derecho Romano'], collect($feedDerecho->json('data'))->take(5)->pluck('materia')->unique()->values()->all());
        $this->assertSame('Elegiste Cálculo I en tus intereses', $feedMate->json('data.0.motivo.texto'));
        // Mismos datos, mismo orden
        $this->assertSame($this->ids($feedMate), $this->ids($this->como($mate)->getJson('/api/feed?orden=para_vos')));
    }

    public function test_alumno_nuevo_recibe_lo_reciente_con_la_razon(): void
    {
        $autor = $this->persona('autor');
        $viejo = $this->hilo($autor, [], 50);
        $nuevo = $this->hilo($autor, [], 5);

        $r = $this->como($this->persona('nuevo'))->getJson('/api/feed?orden=para_vos')->assertOk();

        $r->assertJsonPath('meta.estrategia', 'recientes')->assertJsonPath('meta.razon', 'sin_historial');
        $this->assertSame([$nuevo->id, $viejo->id], $this->ids($r));
        $this->assertNull($r->json('data.0.motivo'));
    }

    public function test_marcar_utilidad_cambia_la_afinidad_y_el_motivo_es_comprobable(): void
    {
        $lector = $this->persona('lector');
        $util = $this->hilo($this->persona('a'), ['materia' => 'Física I', 'titulo' => 'Vectores'], 300);
        foreach (['b', 'c', 'd'] as $n) {
            $this->hilo($this->persona($n), ['materia' => 'Química', 'titulo' => 'Redox'], 60);
        }
        $fisica = $this->hilo($this->persona('e'), ['materia' => 'Física I', 'titulo' => 'Cinemática'], 200);

        $this->como($lector)->putJson("/api/posts/{$util->id}/utilidad")->assertOk();
        $r = $this->getJson('/api/feed?orden=para_vos')->assertJsonPath('meta.estrategia', 'para_vos');

        $primeros = array_slice($this->ids($r), 0, 2);
        $this->assertEqualsCanonicalizing([$util->id, $fisica->id], $primeros);
        $this->assertSame('Marcaste «Me sirve» en Física I', collect($r->json('data'))->firstWhere('id', $fisica->id)['motivo']['texto']);
    }

    public function test_lo_oculto_no_se_puntua_ni_se_filtra_por_ninguna_ruta(): void
    {
        $autora = $this->persona('autora');
        $oculto = $this->hilo($autora, ['visibility' => 'followers', 'materia' => 'Cálculo I', 'texto' => 'solo seguidores'], 1);
        $this->hilo($autora, ['materia' => 'Cálculo I'], 2);
        $ajena = $this->persona('ajena', ['intereses' => ['Cálculo I']]);
        $seguidora = $this->persona('seguidora', ['intereses' => ['Cálculo I']]);
        $this->seguir($seguidora, $autora);

        foreach (['/api/feed?orden=para_vos', '/api/feed', '/api/feed?materia='.urlencode('Cálculo I')] as $ruta) {
            $this->assertNotContains($oculto->id, $this->ids($this->como($ajena)->getJson($ruta)->assertOk()), $ruta);
            $this->assertContains($oculto->id, $this->ids($this->como($seguidora)->getJson($ruta)->assertOk()), $ruta);
        }
        $this->como($ajena);
        $this->assertNotContains($oculto->id, collect($this->getJson('/api/posts')->json('data.data'))->pluck('id'));
        $this->assertNotContains($oculto->id, collect($this->getJson("/api/users/{$autora->username}/posts")->json('data.data'))->pluck('id'));
        $this->assertNotContains($oculto->id, collect($this->getJson("/api/posts/user/{$autora->id}")->json('data.data'))->pluck('id'));
        $this->getJson("/api/posts/{$oculto->id}")->assertNotFound();
        $this->getJson("/api/posts/{$oculto->id}/comments")->assertNotFound();
        $this->postJson("/api/posts/{$oculto->id}/comments", ['comentario' => 'hola'])->assertNotFound();
        $this->putJson("/api/posts/{$oculto->id}/utilidad")->assertNotFound();
        $this->putJson("/api/posts/{$oculto->id}/guardado")->assertNotFound();
    }

    public function test_sin_sesion_el_feed_publico_no_muestra_lo_de_seguidores(): void
    {
        $autora = $this->persona('autora');
        $oculto = $this->hilo($autora, ['visibility' => 'followers']);
        $publico = $this->hilo($autora);

        $this->assertSame([$publico->id], $this->ids($this->getJson('/api/feed?orden=para_vos')->assertOk()));
        $this->assertSame([$publico->id], collect($this->getJson('/api/posts')->json('data.data'))->pluck('id')->all());
        $this->getJson("/api/posts/{$oculto->id}")->assertNotFound();
    }

    public function test_recientes_es_estable_con_fechas_empatadas_y_publicaciones_nuevas(): void
    {
        $autor = $this->persona('autor');
        $fecha = now()->startOfSecond()->subHour();
        $ids = collect(range(1, 37))->map(fn () => $this->hilo($autor, ['created_at' => $fecha])->id)->sortDesc()->values()->all();

        $vistos = [];
        $cursor = null;
        $paginas = 0;
        do {
            $r = $this->getJson('/api/feed?orden=recientes'.($cursor ? '&cursor='.urlencode($cursor) : ''))->assertOk();
            $vistos = [...$vistos, ...$this->ids($r)];
            $cursor = $r->json('meta.siguiente');
            $this->hilo($autor, ['texto' => 'llegó mientras leía'], 0);
        } while ($cursor && ++$paginas < 10);

        $this->assertSame($ids, $vistos);
    }

    public function test_para_vos_no_repite_ni_salta_entre_paginas_aunque_cambien_las_senales(): void
    {
        $lector = $this->persona('lector', ['intereses' => ['Estática']]);
        $autores = collect(range(1, 5))->map(fn ($i) => $this->persona("p{$i}"));
        foreach (range(1, 40) as $i) {
            $this->hilo($autores[$i % 5], ['materia' => $i % 2 ? 'Estática' : 'Inglés'], $i * 7);
        }
        $this->como($lector);
        $primera = $this->getJson('/api/feed?orden=para_vos')->assertOk();
        $this->putJson('/api/posts/'.$primera->json('data.0.id').'/utilidad')->assertOk();
        $this->hilo($autores[0], ['materia' => 'Estática'], 0);

        $vistos = $this->ids($primera);
        $cursor = $primera->json('meta.siguiente');
        while ($cursor) {
            $r = $this->getJson('/api/feed?orden=para_vos&cursor='.urlencode($cursor))->assertOk();
            $vistos = [...$vistos, ...$this->ids($r)];
            $cursor = $r->json('meta.siguiente');
        }
        $this->assertCount(40, $vistos);
        $this->assertCount(40, array_unique($vistos));
    }

    public function test_instantanea_vencida_se_informa_sin_mezclar_ordenes(): void
    {
        $lector = $this->persona('lector', ['intereses' => ['X1']]);
        foreach (range(1, 20) as $i) {
            $this->hilo($this->persona("q{$i}"), ['materia' => 'X1'], $i);
        }
        $cursor = $this->como($lector)->getJson('/api/feed?orden=para_vos')->json('meta.siguiente');
        Cache::flush();
        $this->getJson('/api/feed?orden=para_vos&cursor='.urlencode($cursor))->assertOk()->assertJsonPath('meta.vencido', true)->assertJsonCount(0, 'data');
        // La instantánea de una persona no le sirve a otra
        $cursor = $this->getJson('/api/feed?orden=para_vos')->json('meta.siguiente');
        $this->como($this->persona('otra', ['intereses' => ['X1']]))->getJson('/api/feed?orden=para_vos&cursor='.urlencode($cursor))->assertJsonPath('meta.vencido', true);
    }

    public function test_si_la_estrategia_falla_hay_feed_reciente(): void
    {
        $post = $this->hilo($this->persona('autor'));
        $this->app->bind(EstrategiaFeed::class, fn () => new class implements EstrategiaFeed
        {
            public function ordenar($visibles, $viewer): ?array
            {
                throw new \RuntimeException('caída simulada');
            }
        });

        $r = $this->como($this->persona('lector', ['intereses' => ['X']]))->getJson('/api/feed?orden=para_vos')->assertOk();
        $r->assertJsonPath('meta.estrategia', 'recientes')->assertJsonPath('meta.razon', 'respaldo');
        $this->assertSame([$post->id], $this->ids($r));
    }

    public function test_reserva_lugar_para_preguntas_nuevas_y_varia_autores(): void
    {
        $lector = $this->persona('lector', ['intereses' => ['Termo']]);
        $prolifico = $this->persona('prolifico');
        foreach (range(1, 12) as $i) {
            $this->hilo($prolifico, ['materia' => 'Termo'], $i);
        }
        $otra = $this->hilo($this->persona('otra'), ['materia' => 'Termo'], 30);
        $pregunta = $this->hilo($this->persona('duda'), ['materia' => 'Biología', 'titulo' => '¿Qué es la mitosis?', 'es_pregunta' => true], 60 * 20);

        $r = $this->como($lector)->getJson('/api/feed?orden=para_vos')->assertOk();
        $ids = $this->ids($r);
        $this->assertSame($pregunta->id, $ids[3], 'el cuarto lugar queda para una pregunta sin respuesta');
        $this->assertSame('sin_respuesta', $r->json('data.3.motivo.tipo'));
        $this->assertLessThan(4, array_search($otra->id, $ids, true));
    }

    public function test_una_sola_marca_no_le_gana_a_utilidad_sostenida(): void
    {
        $lector = $this->persona('lector', ['intereses' => ['Redes']]);
        $gente = collect(range(1, 10))->map(fn ($i) => $this->persona("g{$i}"));
        $sostenido = $this->hilo($this->persona('a1'), ['materia' => 'Redes'], 60);
        $unaMarca = $this->hilo($this->persona('a2'), ['materia' => 'Redes'], 60);
        foreach ($gente->take(8) as $g) {
            DB::table('utilidades')->insert(['user_id' => $g->id, 'post_id' => $sostenido->id]);
        }
        $this->respuesta($sostenido, $gente[8]);
        DB::table('utilidades')->insert(['user_id' => $gente[0]->id, 'post_id' => $unaMarca->id]);

        $this->assertSame([$sostenido->id, $unaMarca->id], $this->ids($this->como($lector)->getJson('/api/feed?orden=para_vos')));
    }

    public function test_mi_pregunta_respondida_vuelve_arriba(): void
    {
        $yo = $this->persona('yo', ['intereses' => ['Cálculo I']]);
        foreach (range(1, 6) as $i) {
            $this->hilo($this->persona("z{$i}"), ['materia' => 'Cálculo I'], $i);
        }
        $mia = $this->hilo($yo, ['titulo' => '¿Ejercicio 4?', 'es_pregunta' => true, 'materia' => 'Cálculo I'], 40);
        $this->respuesta($mia, $this->persona('quien_sabe'));

        $r = $this->como($yo)->getJson('/api/feed?orden=para_vos');
        $this->assertSame($mia->id, $r->json('data.0.id'));
        $this->assertSame('Respondieron tu pregunta', $r->json('data.0.motivo.texto'));
    }

    public function test_novedades_cuenta_solo_lo_visible_y_ajeno(): void
    {
        $yo = $this->persona('yo');
        $autor = $this->persona('autor');
        $this->hilo($autor, [], 30);
        $marca = $this->como($yo)->getJson('/api/feed')->json('meta.marca');
        $this->getJson('/api/feed/novedades?desde='.urlencode($marca))->assertJsonPath('count', 0);
        $this->hilo($autor, [], 0);
        $this->hilo($autor, ['visibility' => 'followers'], 0);
        $this->hilo($yo, [], 0);
        $this->getJson('/api/feed/novedades?desde='.urlencode($marca))->assertJsonPath('count', 1);
    }

    public function test_consultas_constantes_y_filtros(): void
    {
        $yo = $this->persona('yo', ['intereses' => ['M1']]);
        $otros = collect(range(1, 5))->map(fn ($i) => $this->persona("w{$i}"));
        foreach (range(1, 15) as $i) {
            $p = $this->hilo($otros[$i % 5], ['materia' => 'M1', 'es_pregunta' => $i % 2 === 0, 'titulo' => $i % 2 === 0 ? '¿Duda?' : 'Nota'], $i);
            $raiz = $this->respuesta($p, $otros[($i + 1) % 5]);
            $this->respuesta($p, $otros[($i + 2) % 5], 'anidada', $raiz);
        }
        $this->como($yo);
        DB::enableQueryLog();
        $this->getJson('/api/feed?orden=para_vos')->assertOk()->assertJsonCount(15, 'data');
        $this->assertLessThanOrEqual(14, count(DB::getQueryLog()), 'sin N+1');

        $sola = $this->hilo($otros[0], ['es_pregunta' => true, 'titulo' => '¿Sin responder?'], 1);
        $this->assertSame([$sola->id], $this->ids($this->getJson('/api/feed?filtro=sin_respuesta')));
        $this->assertCount(8, $this->ids($this->getJson('/api/feed?filtro=preguntas')));
        $this->getJson('/api/foro/contexto')->assertOk()->assertJsonPath('data.materias.0.nombre', 'M1')->assertJsonPath('data.sin_respuesta.0.id', $sola->id);
    }
}
