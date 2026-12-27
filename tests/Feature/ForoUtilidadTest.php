<?php

namespace Tests\Feature;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class ForoUtilidadTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    public function test_marcar_dos_veces_deja_una_marca_y_un_aviso(): void
    {
        $autora = $this->persona('autora');
        $lector = $this->persona('lector');
        $post = $this->hilo($autora);
        $respuesta = $this->respuesta($post, $autora);

        $this->como($lector);
        foreach (["/api/posts/{$post->id}/utilidad", "/api/comments/{$respuesta->id}/utilidad"] as $ruta) {
            foreach (range(1, 2) as $_) {
                $this->putJson($ruta)->assertOk()->assertExactJson(['success' => true, 'data' => ['marcada' => true, 'utilidades_count' => 1]]);
            }
            foreach (range(1, 2) as $_) {
                $this->deleteJson($ruta)->assertOk()->assertExactJson(['success' => true, 'data' => ['marcada' => false, 'utilidades_count' => 0]]);
            }
            $this->putJson($ruta)->assertJsonPath('data.utilidades_count', 1);
        }
        $this->assertSame(2, Notification::where('user_id', $autora->id)->where('type', 'utilidad')->count(), 'uno por aporte, no por toque');
    }

    public function test_no_se_puede_marcar_lo_propio_ni_sin_sesion(): void
    {
        $autora = $this->persona('autora');
        $post = $this->hilo($autora);
        $this->putJson("/api/posts/{$post->id}/utilidad")->assertUnauthorized();
        $this->como($autora)->putJson("/api/posts/{$post->id}/utilidad")->assertStatus(422);
        $this->assertDatabaseCount('utilidades', 0);
    }

    public function test_el_like_anterior_sigue_igual_y_no_cuenta_como_utilidad(): void
    {
        $post = $this->hilo($this->persona('autora'));
        $this->como($this->persona('lector'));
        $this->postJson("/api/posts/{$post->id}/like")->assertCreated()->assertJson(['liked' => true, 'likes_count' => 1]);
        $this->getJson("/api/posts/{$post->id}")->assertJsonPath('data.utilidades_count', 0)->assertJsonPath('data.user_marco_util', false)
            ->assertJsonPath('data.user_has_liked', true)->assertJsonPath('data.likes_count', 1);
        $this->postJson("/api/posts/{$post->id}/like")->assertOk()->assertJson(['liked' => false, 'likes_count' => 0]);
    }

    public function test_el_estado_viene_del_servidor_en_cualquier_dispositivo(): void
    {
        $autora = $this->persona('autora');
        $lector = $this->persona('lector');
        $post = $this->hilo($autora, ['es_pregunta' => true, 'titulo' => '¿Cómo?']);
        $raiz = $this->respuesta($post, $autora, 'Explicación');
        $hija = $this->respuesta($post, $lector, 'Gracias', $raiz);
        $nieta = $this->respuesta($post, $autora, 'De nada', $hija);
        $this->como($lector)->putJson("/api/comments/{$nieta->id}/utilidad")->assertOk();

        DB::enableQueryLog();
        $r = $this->getJson("/api/posts/{$post->id}")->assertOk();
        $this->assertLessThanOrEqual(12, count(DB::getQueryLog()), 'el árbol se arma con una consulta');
        $r->assertJsonPath('data.comentarios.0.children.0.children.0.user_marco_util', true)
            ->assertJsonPath('data.comentarios.0.children.0.children.0.utilidades_count', 1)
            ->assertJsonPath('data.comentarios.0.user_marco_util', false);
        $this->assertStringNotContainsString($autora->email, $r->getContent(), 'no expone correos');
        $this->getJson('/api/feed')->assertJsonPath('data.0.respuesta_destacada.id', $nieta->id);
    }

    public function test_guardados_son_privados_e_idempotentes(): void
    {
        $post = $this->hilo($this->persona('autora'));
        $yo = $this->persona('yo');
        $this->como($yo);
        $this->putJson("/api/posts/{$post->id}/guardado")->assertOk();
        $this->putJson("/api/posts/{$post->id}/guardado")->assertOk();
        $this->assertDatabaseCount('guardados', 1);
        $this->getJson('/api/guardados')->assertJsonPath('data.0.id', $post->id)->assertJsonPath('data.0.user_guardo', true);
        $this->como($this->persona('otra'))->getJson('/api/guardados')->assertJsonCount(0, 'data');
        $this->como($yo)->deleteJson("/api/posts/{$post->id}/guardado")->assertOk();
        $this->assertDatabaseCount('guardados', 0);
    }

    public function test_publicar_es_idempotente_y_respeta_la_audiencia(): void
    {
        $this->como($this->persona('yo'));
        $uuid = (string) Str::uuid();
        $datos = ['tipo' => 'texto', 'titulo' => '¿Cómo plantearon el ejercicio 4?', 'texto' => 'No me sale', 'materia' => ' Cálculo I ', 'visibility' => 'followers', 'client_uuid' => $uuid];
        $primero = $this->postJson('/api/posts', $datos)->assertCreated()->assertJsonPath('data.materia', 'Cálculo I')->assertJsonPath('data.es_pregunta', true)->assertJsonPath('data.visibility', 'followers');
        $this->postJson('/api/posts', $datos)->assertOk()->assertJsonPath('data.id', $primero->json('data.id'));
        $this->assertDatabaseCount('posts', 1);
        // Versiones anteriores de la app mandan "visibilidad"
        $this->postJson('/api/posts', ['tipo' => 'texto', 'texto' => 'x', 'visibilidad' => 'seguidores'])->assertJsonPath('data.visibility', 'followers');
        $this->postJson('/api/posts', ['tipo' => 'texto', 'texto' => 'x', 'visibilidad' => 'publico'])->assertJsonPath('data.visibility', 'public');
    }

    public function test_una_explicacion_larga_se_guarda_y_el_reintento_no_la_duplica(): void
    {
        $post = $this->hilo($this->persona('autora'));
        $this->como($this->persona('yo'));
        $datos = ['comentario' => str_repeat('explicación ', 100), 'client_uuid' => (string) Str::uuid()];
        $id = $this->postJson("/api/posts/{$post->id}/comments", $datos)->assertCreated()->json('data.id');
        $this->postJson("/api/posts/{$post->id}/comments", $datos)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('comentarios', 1);
        $this->assertDatabaseHas('notifications', ['type' => 'comment']);
    }
}
