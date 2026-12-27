<?php

namespace Tests\Feature;

use App\Models\Carrera;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class PerfilYCuentaTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    public function test_nadie_edita_la_cuenta_de_otra_persona(): void
    {
        $victima = $this->persona('victima');
        $this->como($this->persona('atacante'))->putJson('/api/user/edit', ['id' => $victima->id, 'name' => 'X', 'username' => 'victima', 'email' => 'robado@example.com'])->assertForbidden();
        $this->assertSame($victima->email, $victima->fresh()->email);
    }

    public function test_la_ficha_respeta_privacidad_y_solo_destaca_lo_que_sirvio(): void
    {
        $carrera = Carrera::create(['nombre' => 'Ingeniería Civil']);
        $diego = $this->persona('diego', ['carrera_id' => $carrera->id, 'bio' => 'Instructor', 'intereses' => ['Cálculo I'], 'oculta_carrera' => true]);
        $lucia = $this->persona('lucia');
        $sirvio = $this->hilo($diego, ['titulo' => 'Guía']);
        $this->hilo($diego, ['titulo' => 'Sin marcas']);
        $this->hilo($diego, ['visibility' => 'followers']);
        $this->como($lucia)->putJson("/api/posts/{$sirvio->id}/utilidad");

        $r = $this->getJson('/api/perfil/diego')->assertOk()
            ->assertJsonPath('data.carrera', null)->assertJsonPath('data.bio', 'Instructor')->assertJsonPath('data.es_propio', false)
            ->assertJsonPath('data.conteos.hilos', 2)->assertJsonPath('data.conteos.sirvio', 1)
            ->assertJsonCount(1, 'data.destacados')->assertJsonPath('data.destacados.0.id', $sirvio->id);
        $this->assertStringNotContainsString($diego->email, $r->getContent());
        foreach (['/api/users?search=diego', '/api/user/diego', '/api/users/diego/stats', "/api/users/{$diego->id}"] as $ruta) {
            $contenido = $this->getJson($ruta)->assertOk()->getContent();
            $this->assertStringNotContainsString($diego->email, $contenido, $ruta);
            $this->assertStringNotContainsString('Civil', json_encode(json_decode($contenido), JSON_UNESCAPED_UNICODE), $ruta);
        }
        $this->getJson('/api/users?search=civil')->assertJsonCount(0, 'data.data');
        $this->como($diego)->getJson('/api/perfil/me')->assertJsonPath('data.carrera.nombre', 'Ingeniería Civil')->assertJsonPath('data.email', $diego->email);
    }

    public function test_busca_por_carrera_y_prioriza_el_usuario(): void
    {
        $carrera = Carrera::create(['nombre' => 'Arquitectura']);
        $this->persona('fatima', ['carrera_id' => $carrera->id]);
        $this->persona('xarqui');
        $arqui = $this->persona('arquiluz');
        $this->como($this->persona('yo'));
        $r = $this->getJson('/api/users?search=arqui')->assertJsonCount(3, 'data.data');
        $this->assertSame($arqui->id, $r->json('data.data.0.id'));
        $this->getJson('/api/users?search=%25')->assertJsonCount(0, 'data.data');
    }

    public function test_actualiza_bio_intereses_y_piezas_con_limites(): void
    {
        $this->como($this->persona('yo'));
        $this->patchJson('/api/perfil', ['bio' => 'Hola', 'intereses' => ['Física I'], 'piezas' => ['calculadora', 'libreta']])->assertOk()
            ->assertJsonPath('data.piezas', ['calculadora', 'libreta'])->assertJsonPath('data.intereses.0', 'Física I');
        $this->patchJson('/api/perfil', ['piezas' => ['calculadora', 'libreta', 'carne', 'taza']])->assertStatus(422);
        $this->patchJson('/api/perfil', ['piezas' => ['espada']])->assertStatus(422);
        $this->patchJson('/api/perfil', ['bio' => str_repeat('a', 161)])->assertStatus(422);
    }

    public function test_el_recorte_conserva_el_alfa_y_se_puede_deshacer(): void
    {
        $yo = $this->persona('yo');
        $yo->forceFill(['imagen' => null])->save();
        $png = imagecreatetruecolor(300, 360);
        imagesavealpha($png, true);
        imagefill($png, 0, 0, imagecolorallocatealpha($png, 0, 0, 0, 127));
        imagefilledellipse($png, 150, 180, 160, 200, imagecolorallocate($png, 200, 120, 90));
        $ruta = tempnam(sys_get_temp_dir(), 'rec').'.png';
        imagepng($png, $ruta);

        $datos = ['original' => UploadedFile::fake()->image('yo.jpg', 900, 1100), 'recorte' => new UploadedFile($ruta, 'recorte.png', 'image/png', null, true), 'modo' => 'recorte', 'x' => 4, 'y' => -3, 'escala' => 1.2];
        $this->como($yo)->post('/api/perfil/retrato', $datos, ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.retrato.modo', 'recorte')->assertJsonPath('data.tiene_original', true);
        $guardada = User::find($yo->id);
        $img = imagecreatefromwebp(public_path('perfiles/'.$guardada->imagen));
        $this->assertSame(127, (imagecolorat($img, 1, 1) >> 24) & 0x7F, 'la esquina sigue transparente');
        $recorte = $guardada->imagen;

        $this->deleteJson('/api/perfil/retrato/recorte')->assertOk()->assertJsonPath('data.retrato.modo', 'marco');
        $final = $guardada->fresh();
        $this->assertFileDoesNotExist(public_path('perfiles/'.$recorte));
        $this->assertFileExists(public_path('perfiles/'.$final->imagen_original));
        File::delete([public_path('perfiles/'.$final->imagen), public_path('perfiles/'.$final->imagen_original)]);
    }

    public function test_toda_respuesta_con_personas_lleva_el_mismo_encuadre(): void
    {
        $encuadre = ['modo' => 'recorte', 'x' => 14, 'y' => -60, 'escala' => 1.6];
        $autor = $this->persona('autora', ['retrato' => $encuadre, 'imagen' => 'rec-prueba.webp', 'password' => Hash::make('campus2026')]);
        $lector = $this->persona('lectora');
        $hilo = $this->hilo($autor);
        $this->respuesta($hilo, $autor, 'Así lo resolví');
        $this->seguir($autor, $lector);
        $this->seguir($lector, $autor);

        $this->como($lector);
        foreach ([
            '/api/feed?vista=recientes' => 'data.0.user', "/api/posts/{$hilo->id}" => 'data.user', "/api/posts/{$hilo->id}/comments" => 'data.0.user',
            "/api/perfil/{$autor->username}" => 'data', "/api/users/{$lector->username}/followers" => 'data.0', "/api/users/{$lector->username}/following" => 'data.0',
        ] as $ruta => $donde) {
            $respuesta = $this->getJson($ruta)->assertOk();
            $datos = $respuesta->json($donde) ?? $respuesta->json(str_replace('data.', 'data.data.', $donde));
            $this->assertEquals($encuadre, $datos['retrato'] ?? null, "Falta el encuadre en {$ruta}: ".substr($respuesta->getContent(), 0, 300));
            $this->assertStringEndsWith('perfiles/rec-prueba.webp', $datos['imagen_url']);
        }
        $this->postJson('/api/auth/login', ['email' => $autor->email, 'password' => 'campus2026'])->assertOk()->assertJsonPath('data.user.retrato.escala', 1.6);
    }

    public function test_un_avatar_deja_de_publicar_la_foto_y_la_original_vuelve(): void
    {
        $yo = $this->persona('yo');
        $yo->forceFill(['imagen' => null])->save();
        $this->como($yo)->post('/api/perfil/retrato', ['original' => UploadedFile::fake()->image('yo.jpg', 400, 500), 'modo' => 'marco', 'x' => 0, 'y' => 0, 'escala' => 1], ['Accept' => 'application/json'])->assertOk();
        $visible = $yo->fresh()->imagen;

        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 12])->assertUnprocessable();
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 7])->assertOk()->assertJsonPath('data.retrato.avatar', 7)->assertJsonPath('data.tiene_original', true);
        $this->assertStringNotContainsString($visible, $this->getJson('/api/perfil/me')->getContent());
        $this->assertFileDoesNotExist(public_path("perfiles/{$visible}"));

        $this->deleteJson('/api/perfil/retrato/recorte')->assertOk()->assertJsonPath('data.retrato.modo', 'marco');
        $this->assertNotNull($yo->fresh()->imagen);
        foreach ([$yo->fresh()->imagen, $yo->fresh()->imagen_original] as $archivo) {
            File::delete(public_path("perfiles/{$archivo}"));
        }
    }

    public function test_recupera_la_contrasena_con_codigo_y_limita_intentos(): void
    {
        Mail::fake();
        $yo = $this->persona('yo');
        $codigo = null;
        Mail::shouldReceive('send')->andReturnUsing(function ($vista, $datos) use (&$codigo) {
            $codigo = $datos['codigo'];
        });
        $igual = $this->postJson('/api/auth/recuperar', ['email' => 'nadie@example.com'])->assertOk()->json('message');
        $this->assertNull($codigo);
        $this->postJson('/api/auth/recuperar', ['email' => $yo->email])->assertOk()->assertJsonPath('message', $igual);
        $yo->createToken('viejo');
        $nueva = ['email' => $yo->email, 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'];
        $this->postJson('/api/auth/restablecer', [...$nueva, 'codigo' => $codigo === '000000' ? '111111' : '000000'])->assertStatus(422);
        $this->postJson('/api/auth/restablecer', [...$nueva, 'codigo' => $codigo])->assertOk();
        $this->assertTrue(Hash::check('nueva-clave-1', $yo->fresh()->password));
        $this->assertSame(0, $yo->tokens()->count());
        $this->postJson('/api/auth/restablecer', [...$nueva, 'codigo' => $codigo])->assertStatus(422);
    }

    public function test_las_encuestas_recuerdan_mi_voto_y_dicen_cuanto_falta(): void
    {
        $autora = $this->persona('autora');
        $yo = $this->persona('yo');
        $poll = Poll::create(['user_id' => $autora->id, 'question' => '¿Cuándo?', 'visibility' => 'public', 'expires_at' => now()->addDays(2)]);
        $opcion = $poll->options()->create(['text' => 'Hoy']);
        DB::table('poll_votes')->insert(['poll_id' => $poll->id, 'option_id' => $opcion->id, 'user_id' => $yo->id]);
        $token = $yo->createToken('t')->plainTextToken;
        $this->getJson('/api/polls', ['Authorization' => "Bearer {$token}"])->assertJsonPath('data.data.0.user_has_voted', true)
            ->assertJsonPath('data.data.0.options.0.vote_count', 1)->assertJsonPath('data.data.0.is_closed', false);
        $this->assertStringNotContainsString('segundos', $poll->fresh()->time_remaining);
    }

    public function test_quien_va_a_entrar_pronto_se_registra_sin_carrera(): void
    {
        $datos = ['name' => 'Rosa', 'username' => 'rosa', 'email' => 'rosa@example.com', 'password' => 'segura-123', 'password_confirmation' => 'segura-123'];
        $this->postJson('/api/auth/register', [...$datos, 'role' => 'estudiante'])->assertStatus(422)->assertJsonValidationErrors(['carrera_id', 'universidad_id']);
        $this->postJson('/api/auth/register', [...$datos, 'role' => 'aspirante'])->assertCreated();
    }

    public function test_limpiar_avisos_leidos_y_filtrar_respuestas(): void
    {
        $yo = $this->persona('yo');
        $otra = $this->persona('otra');
        $post = $this->hilo($yo);
        foreach (['comment', 'reply_comment', 'utilidad', 'follow'] as $tipo) {
            \App\Models\Notification::create(['user_id' => $yo->id, 'from_user_id' => $otra->id, 'type' => $tipo, 'post_id' => $post->id, 'data' => [], 'read_at' => $tipo === 'follow' ? now() : null]);
        }
        $this->como($yo);
        $this->assertCount(2, $this->getJson('/api/notifications/type?type=respuestas')->assertOk()->json('data.data'));
        $this->assertCount(1, $this->getJson('/api/notifications/type?type=utilidad')->assertOk()->json('data.data'));
        // Antes esta ruta la capturaba /notifications/{notification} y respondía 404
        $this->deleteJson('/api/notifications/clear-read')->assertOk()->assertJsonPath('deleted_count', 1);
    }

    public function test_un_aviso_con_tildes_en_el_corte_no_se_pierde(): void
    {
        $post = $this->hilo($this->persona('autora'));
        $this->como($this->persona('yo'))->postJson("/api/posts/{$post->id}/comments", ['comentario' => str_repeat('a', 99).'ñandú y más texto para pasar del límite'])->assertCreated();
        $this->assertDatabaseCount('notifications', 1);
    }
}
