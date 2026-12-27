<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Comentario;
use App\Models\Post;
use App\Models\Universidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class PortadaTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    /** Respuesta con la antigüedad que haga falta */
    private function responde(Post $post, User $quien, float $haceHoras = 1, string $texto = 'Una respuesta'): Comentario
    {
        $c = $this->respuesta($post, $quien, $texto);
        DB::table('comentarios')->where('id', $c->id)->update(['created_at' => now()->subMinutes((int) ($haceHoras * 60))]);

        return $c->fresh();
    }

    private function sirve(User $quien, Post|Comentario $que, float $haceHoras = 1): void
    {
        DB::table('utilidades')->insert(['user_id' => $quien->id, $que instanceof Post ? 'post_id' : 'comentario_id' => $que->id, 'created_at' => now()->subMinutes((int) ($haceHoras * 60))]);
    }

    private function gusta(User $quien, Post $post, float $haceHoras = 1): void
    {
        DB::table('likes')->insert(['user_id' => $quien->id, 'post_id' => $post->id, 'created_at' => now()->subMinutes((int) ($haceHoras * 60))]);
    }

    /** @return array<int, User> */
    private function gente(int $n, string $prefijo = 'g'): array
    {
        return array_map(fn ($i) => $this->persona("{$prefijo}{$i}"), range(1, $n));
    }

    private function anuncio(array $extra = []): Banner
    {
        return Banner::create(['title' => 'Feria', 'content' => 'El jueves', 'type' => 'info', 'is_active' => true, ...$extra]);
    }

    private function portada(User $quien): \Illuminate\Testing\TestResponse
    {
        return $this->como($quien)->getJson('/api/foro/portada')->assertOk()->assertJsonPath('success', true);
    }

    private function hiloDe($respuesta): ?array
    {
        return collect($respuesta->json('data'))->firstWhere('clase', 'hilo');
    }

    public function test_pide_sesion_y_sin_actividad_no_inventa_nada(): void
    {
        $this->getJson('/api/foro/portada')->assertUnauthorized();
        $this->hilo($this->persona('autora'));

        $r = $this->portada($this->persona('yo'))->assertJsonPath('data', [])->assertJsonPath('cancion', null);
        $this->assertNotEmpty($r->json('meta.marca'));
    }

    public function test_mas_gente_distinta_le_gana_a_una_persona_que_comenta_mucho(): void
    {
        [$a, $b, $c, $d, $e] = $this->gente(5);
        $autora = $this->persona('autora');
        $charla = $this->hilo($autora, ['titulo' => 'De a muchos'], 60 * 20);
        foreach ([$a, $b, $c] as $quien) {
            $this->responde($charla, $quien, 3);
        }
        // Dos personas, treinta respuestas y además más nuevas: no alcanza
        $insistente = $this->hilo($this->persona('otro'), ['titulo' => 'De a dos'], 60 * 20);
        foreach (range(1, 30) as $i) {
            $this->responde($insistente, $d, 2);
        }
        $this->responde($insistente, $e, 2);
        // Una sola persona, o la propia autora, no hacen una conversación
        $monologo = $this->hilo($autora, ['titulo' => 'Monólogo']);
        foreach (range(1, 10) as $i) {
            $this->responde($monologo, $autora, 0.1);
            $this->responde($monologo, $a, 0.1);
        }

        $r = $this->portada($this->persona('yo'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.clase', 'hilo')
            ->assertJsonPath('data.0.hilo.id', $charla->id)->assertJsonPath('data.0.ventana', 'hoy')
            ->assertJsonPath('data.0.conteos', ['personas' => 3, 'respuestas' => 3, 'sirvio' => 0]);
        // Misma forma que en el feed
        $enFeed = collect($this->getJson('/api/feed')->json('data'))->firstWhere('id', $charla->id);
        $this->assertSame($enFeed, $r->json('data.0.hilo'));
    }

    public function test_la_actividad_pierde_peso_con_el_tiempo(): void
    {
        $gente = $this->gente(5);
        $viejo = $this->hilo($this->persona('a1'), [], 60 * 47);
        foreach (array_slice($gente, 0, 3) as $quien) {
            $this->responde($viejo, $quien, 46);
        }
        $fresco = $this->hilo($this->persona('a2'), [], 60 * 47);
        foreach (array_slice($gente, 3) as $quien) {
            $this->responde($fresco, $quien, 1);
        }

        $this->assertSame($fresco->id, $this->hiloDe($this->portada($this->persona('yo')))['hilo']['id']);
    }

    public function test_si_hoy_no_hay_conversacion_busca_en_la_semana_y_en_el_mes(): void
    {
        [$a, $b] = $this->gente(2);
        $yo = $this->persona('yo');
        $antiguo = $this->hilo($this->persona('a0'), [], 60 * 24 * 50);
        $this->responde($antiguo, $a, 24 * 40);
        $this->responde($antiguo, $b, 24 * 40);
        $this->assertNull($this->hiloDe($this->portada($yo)), 'más de 30 días no es reciente');

        // Con decaimientos muy chicos el más reciente sigue ganando
        $delMes = $this->hilo($this->persona('a1'), [], 60 * 24 * 29);
        $masViejo = $this->hilo($this->persona('a2'), [], 60 * 24 * 29);
        foreach ([$a, $b] as $quien) {
            $this->responde($delMes, $quien, 24 * 20);
            $this->responde($masViejo, $quien, 24 * 28);
        }
        $this->gusta($yo, $masViejo, 24 * 28);
        $slide = $this->hiloDe($this->portada($yo));
        $this->assertSame([$delMes->id, 'mes'], [$slide['hilo']['id'], $slide['ventana']]);

        $deLaSemana = $this->hilo($this->persona('a3'), [], 60 * 24 * 6);
        $this->responde($deLaSemana, $a, 24 * 5);
        $this->gusta($b, $deLaSemana, 24 * 5);
        $slide = $this->hiloDe($this->portada($yo));
        $this->assertSame([$deLaSemana->id, 'semana'], [$slide['hilo']['id'], $slide['ventana']]);
    }

    public function test_un_hilo_de_solo_seguidores_no_se_filtra(): void
    {
        [$a, $b, $c] = $this->gente(3);
        $autora = $this->persona('autora');
        $oculto = $this->hilo($autora, ['visibility' => 'followers', 'texto' => 'esto es privado']);
        foreach ([$a, $b, $c] as $quien) {
            $this->responde($oculto, $quien, 1, 'respuesta privada');
        }
        $publico = $this->hilo($autora);
        $this->responde($publico, $a, 5);
        $this->responde($publico, $b, 5);
        $this->hilo($autora, ['visibility' => 'followers', 'tipo' => 'musica', 'itunes_track_name' => 'Secreta', 'itunes_artwork_url' => 'https://example.com/a.jpg']);

        $r = $this->portada($this->persona('ajena'))->assertJsonPath('data.0.hilo.id', $publico->id)->assertJsonPath('cancion', null);
        $this->assertStringNotContainsString('privad', $r->getContent());

        $seguidora = $this->persona('seguidora');
        $this->seguir($seguidora, $autora);
        $this->portada($seguidora)->assertJsonPath('data.0.hilo.id', $oculto->id)->assertJsonPath('cancion.itunes_track_name', 'Secreta');
    }

    public function test_voces_personas_y_conteos(): void
    {
        [$a, $b, $c, $d, $e, $f, $g] = $this->gente(7);
        $autora = $this->persona('autora');
        $hilo = $this->hilo($autora, ['titulo' => '¿Ejercicio 4?', 'es_pregunta' => true], 60 * 30);
        $util = $this->responde($hilo, $a, 20, 'La que más sirvió');
        $this->responde($hilo, $a, 2, 'Otra de la misma persona');
        $this->responde($hilo, $b, 10, 'Primera de b');
        $this->responde($hilo, $b, 9, 'Última de b');
        $this->responde($hilo, $c, 8, 'De c');
        $this->responde($hilo, $autora, 7, 'De la autora');
        Comentario::create(['user_id' => $d->id, 'post_id' => $hilo->id, 'gif_url' => 'https://example.com/x.gif', 'depth' => 0, 'reply_count' => 0]); // sin texto
        $this->sirve($autora, $util, 6);
        $this->sirve($e, $util, 5);
        $this->sirve($f, $hilo, 4);
        $this->gusta($g, $hilo, 3);
        $this->gusta($autora, $hilo, 0.1); // lo propio no cuenta como participación

        $slide = $this->hiloDe($this->portada($this->persona('yo')));
        $this->assertSame(['La que más sirvió', 'De la autora', 'De c', 'Última de b'], array_column($slide['voces'], 'comentario'));
        $this->assertSame(['id', 'comentario', 'created_at', 'utilidades_count', 'user'], array_keys($slide['voces'][0]));
        $this->assertSame(2, $slide['voces'][0]['utilidades_count']);
        // e y f solo marcaron «Me sirve»: cuentan, pero no se dice quiénes son
        $this->assertSame(['g4', 'g1', 'g7', 'g3', 'g2'], array_column($slide['personas'], 'username'));
        $this->assertSame(['personas' => 7, 'respuestas' => 7, 'sirvio' => 3], $slide['conteos']);
        // Las personas llevan la misma forma que en la respuesta destacada, sin datos privados
        $destacada = $slide['hilo']['respuesta_destacada']['user'];
        $this->assertSame($destacada, $slide['voces'][0]['user']);
        $this->assertSame(array_keys($destacada), array_keys($slide['personas'][0]));
        $this->assertStringNotContainsString('email', json_encode($slide));
    }

    public function test_los_mensajes_privados_no_son_senal(): void
    {
        [$a, $b] = $this->gente(2);
        $autora = $this->persona('autora');
        $this->hilo($autora);
        foreach ([$a, $b] as $quien) {
            DB::table('ch_messages')->insert(['id' => (string) Str::uuid(), 'from_id' => $quien->id, 'to_id' => $autora->id, 'body' => 'hola', 'seen' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->portada($this->persona('yo'))->assertJsonPath('data', []);
    }

    public function test_un_anuncio_nuevo_va_antes_de_la_conversacion_y_despues_de_verlo_pasa_atras(): void
    {
        [$a, $b] = $this->gente(2);
        $hilo = $this->hilo($this->persona('autora'));
        $this->responde($hilo, $a);
        $this->responde($hilo, $b);
        $anuncio = $this->anuncio(['type' => 'feature', 'action_text' => 'Ver', 'action_url' => '/tabs/marketplace', 'image_url' => 'https://example.com/f.jpg']);
        $yo = $this->persona('yo');

        $antes = $this->portada($yo);
        $this->assertSame(['anuncio', 'hilo'], array_column($antes->json('data'), 'clase'));
        $this->assertSame([
            'clase' => 'anuncio', 'id' => $anuncio->id, 'titulo' => 'Feria', 'contenido' => 'El jueves', 'tipo' => 'feature', 'imagen_url' => 'https://example.com/f.jpg',
            'accion_texto' => 'Ver', 'accion_url' => '/tabs/marketplace', 'visto' => false, 'desde' => $anuncio->fresh()->toArray()['created_at'],
        ], $antes->json('data.0'));
        $this->assertSame($antes->json('meta.marca'), $this->portada($yo)->json('meta.marca'), 'sin cambios, misma marca');

        $this->postJson("/api/banners/{$anuncio->id}/view")->assertOk();
        $despues = $this->portada($yo);
        $this->assertSame(['hilo', 'anuncio'], array_column($despues->json('data'), 'clase'));
        $this->assertTrue($despues->json('data.1.visto'));
        $this->assertNotSame($antes->json('meta.marca'), $despues->json('meta.marca'));
        // Verlo es de cada persona
        $this->assertFalse($this->portada($a)->json('data.0.visto'));
    }

    public function test_solo_anuncios_vigentes_de_mi_campus_y_hasta_tres(): void
    {
        $ues = Universidad::create(['nombre' => 'UES', 'siglas' => 'UES', 'dominio' => 'ues.edu.sv']);
        $udb = Universidad::create(['nombre' => 'UDB', 'siglas' => 'UDB', 'dominio' => 'udb.edu.sv']);
        $this->anuncio(['title' => 'De otro campus', 'universidad_id' => $udb->id]);
        $this->anuncio(['title' => 'Apagado', 'is_active' => false]);
        $this->anuncio(['title' => 'Vencido', 'end_date' => now()->subDay()]);
        $this->anuncio(['title' => 'Futuro', 'start_date' => now()->addDay()]);
        $this->anuncio(['title' => 'Mi campus', 'universidad_id' => $ues->id]);
        $yo = $this->persona('yo', ['universidad_id' => $ues->id]);

        $this->assertSame(['Mi campus'], array_column($this->portada($yo)->json('data'), 'titulo'));
        $this->assertSame([], $this->portada($this->persona('aspirante'))->json('data'), 'sin universidad solo ve los que son para todos');

        // Con el cupo lleno, lo no visto desplaza a lo visto
        $vistos = collect(['V1', 'V2', 'V3'])->map(fn ($t) => $this->anuncio(['title' => $t]))->each->markAsViewedBy($yo->id);
        $this->assertCount(3, $vistos);
        $this->assertSame(['Mi campus', 'V3', 'V2'], array_column($this->portada($yo)->json('data'), 'titulo'));
    }

    public function test_la_cancion_es_la_ultima_de_otra_persona_con_caratula(): void
    {
        $yo = $this->persona('yo');
        $otra = $this->persona('otra');
        $musica = fn (User $quien, string $nombre, int $minutos, ?string $caratula = 'https://example.com/c.jpg') => $this->hilo($quien, ['tipo' => 'musica', 'itunes_track_name' => $nombre, 'itunes_artwork_url' => $caratula], $minutos);
        $musica($otra, 'Vieja', 60 * 24 * 15);
        $this->portada($yo)->assertJsonPath('cancion', null);

        $buena = $musica($otra, 'La buena', 60);
        $musica($otra, 'Anterior', 90);
        $musica($otra, 'Sin carátula', 5, null);
        $musica($yo, 'Mía', 1);

        $r = $this->portada($yo)->assertJsonPath('cancion.id', $buena->id)->assertJsonPath('data', []);
        $this->assertSame(collect($this->getJson('/api/feed')->json('data'))->firstWhere('id', $buena->id), $r->json('cancion'));
    }

    public function test_la_cantidad_de_consultas_no_crece_con_el_foro(): void
    {
        $gente = $this->gente(8);
        $yo = $this->persona('yo');
        $contar = function () use ($yo) {
            $this->como($yo);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->portada($yo);

            return count(DB::getQueryLog());
        };
        $poblar = function (int $hilos) use ($gente) {
            foreach (range(1, $hilos) as $i) {
                $p = $this->hilo($gente[$i % 8], ['es_pregunta' => true], 60);
                foreach (range(1, 6) as $j) {
                    $this->sirve($gente[($i + $j + 1) % 8], $this->responde($p, $gente[($i + $j) % 8]));
                }
            }
            $this->anuncio();
        };
        $poblar(2);
        $pocas = $contar();
        $poblar(25);
        $this->assertSame($pocas, $contar());
        $this->assertLessThanOrEqual(20, $pocas);
    }
}
