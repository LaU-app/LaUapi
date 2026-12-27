<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\User;
use App\Services\Foro\RetratoService;
use Database\Seeders\ForoFixturesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class AvatarYRinconTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    private const RASGOS = ['pelo' => 'colochos', 'colorPelo' => '#8a2be2', 'barba' => 'sin', 'pecas' => 'si', 'extra' => 'estrellas'];

    private function objeto(array $extra = []): array
    {
        return ['id' => 'o1', 'tipo' => 'sticker', 'valor' => 'cafe', 'x' => 10, 'y' => 20, 'giro' => 0, 'escala' => 1, ...$extra];
    }

    private function guardar(array $objetos, string $tapa = 'cielo'): \Illuminate\Testing\TestResponse
    {
        return $this->putJson('/api/perfil/rincon', ['tapa' => $tapa, 'objetos' => $objetos]);
    }

    public function test_el_avatar_guarda_sus_rasgos_y_solo_los_olvida_al_cambiar_de_modelo(): void
    {
        $yo = $this->persona('yo');
        $this->como($yo);
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 3])->assertOk()
            ->assertJsonPath('data.retrato', ['modo' => 'avatar', 'x' => 0, 'y' => 0, 'escala' => 1, 'avatar' => 3]); // no inventa rasgos
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 3, 'rasgos' => self::RASGOS])->assertOk()->assertJsonPath('data.retrato.rasgos', self::RASGOS);
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 3])->assertOk()->assertJsonPath('data.retrato.rasgos', self::RASGOS);
        // Los rasgos nuevos reemplazan a los anteriores, no se mezclan
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 3, 'rasgos' => ['pelo' => 'afro']])->assertOk()->assertJsonPath('data.retrato.rasgos', ['pelo' => 'afro']);
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 4])->assertOk()->assertJsonMissingPath('data.retrato.rasgos');
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 4, 'rasgos' => array_fill_keys(RetratoService::RASGOS, 'sin')])->assertOk()->assertJsonCount(18, 'data.retrato.rasgos');
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 4, 'rasgos' => (object) []])->assertOk()->assertJsonMissingPath('data.retrato.rasgos');
    }

    #[DataProvider('rasgosInvalidos')]
    public function test_rechaza_rasgos_que_no_son_un_nombre_corto_o_un_color(mixed $rasgos): void
    {
        $yo = $this->persona('yo');
        $this->como($yo)->putJson('/api/perfil/retrato/avatar', ['avatar' => 1, 'rasgos' => $rasgos])->assertUnprocessable();
        $this->assertNull($yo->fresh()->retrato);
    }

    public static function rasgosInvalidos(): array
    {
        return [
            'clave desconocida' => [['pelo' => 'afro', 'onclick' => 'x']],
            'lista' => [['afro']],
            'texto' => ['afro'],
            'svg' => [['pelo' => '"/><script>']],
            'color con mayúsculas' => [['fondo' => '#FFAA00']],
            'color corto' => [['fondo' => '#fff']],
            'url' => [['fondo' => 'url(x)']],
            'largo' => [['pelo' => str_repeat('a', 17)]],
            'vacío' => [['pelo' => '']],
            'número' => [['pelo' => 5]],
            'anidado' => [['pelo' => ['a' => 'b']]],
            'salto en medio' => [['pelo' => "afro\nx"]],
        ];
    }

    public function test_subir_una_foto_recuerda_el_avatar_con_sus_rasgos(): void
    {
        $yo = $this->persona('yo');
        $yo->forceFill(['imagen' => null])->save();
        $this->como($yo)->putJson('/api/perfil/retrato/avatar', ['avatar' => 5, 'rasgos' => self::RASGOS])->assertOk();
        $this->post('/api/perfil/retrato', ['original' => UploadedFile::fake()->image('yo.jpg', 300, 300), 'modo' => 'marco', 'x' => 1, 'y' => 2, 'escala' => 1.5], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.retrato', ['modo' => 'marco', 'x' => 1, 'y' => 2, 'escala' => 1.5, 'avatar' => 5, 'rasgos' => self::RASGOS]);
        $this->putJson('/api/perfil/retrato/avatar', ['avatar' => 5])->assertOk()->assertJsonPath('data.retrato.rasgos', self::RASGOS);
        File::delete(public_path('perfiles/'.$yo->fresh()->imagen_original));
    }

    public function test_los_rasgos_llegan_enteros_a_todas_las_respuestas_con_personas(): void
    {
        $retrato = ['modo' => 'avatar', 'x' => 0, 'y' => 0, 'escala' => 1, 'avatar' => 3, 'rasgos' => self::RASGOS];
        $autora = $this->persona('autora', ['retrato' => $retrato, 'password' => Hash::make('campus2026')]);
        $yo = $this->persona('yo');
        $hilo = $this->hilo($autora);
        $this->respuesta($hilo, $autora);
        $this->respuesta($hilo, $this->persona('otra'));
        DB::table('likes')->insert(['user_id' => $autora->id, 'post_id' => $hilo->id, 'created_at' => now()]);
        $this->seguir($autora, $yo);
        $this->seguir($yo, $autora);
        \App\Models\Notification::create(['user_id' => $yo->id, 'from_user_id' => $autora->id, 'type' => 'follow', 'data' => []]);
        DB::table('ch_messages')->insert(['id' => (string) \Illuminate\Support\Str::uuid(), 'from_id' => $autora->id, 'to_id' => $yo->id, 'body' => 'hola', 'seen' => 0, 'created_at' => now(), 'updated_at' => now()]);

        $this->como($yo);
        foreach ([
            '/api/feed', '/api/posts', "/api/posts/{$hilo->id}", "/api/posts/{$hilo->id}/comments", "/api/posts/{$hilo->id}/likes", '/api/perfil/autora', '/api/users?search=autora', '/api/users/autora', '/api/user/autora',
            '/api/users/yo/followers', '/api/users/yo/following', '/api/notifications', '/api/notifications/unread', '/api/notifications/type?type=follow', '/api/chat/contacts',
        ] as $ruta) {
            $encontrados = [];
            $datos = $this->getJson($ruta)->assertOk()->json();
            array_walk_recursive($datos, function ($v, $k) use (&$encontrados) {
                if ($k === 'colorPelo') {
                    $encontrados[] = $v;
                }
            });
            $this->assertContains('#8a2be2', $encontrados, "Faltan los rasgos en {$ruta}");
        }
        $this->postJson('/api/auth/login', ['email' => $autora->email, 'password' => 'campus2026'])->assertOk()->assertJsonPath('data.user.retrato', $retrato);
    }

    public function test_el_rincon_se_guarda_redondeado_y_lo_ve_quien_visita(): void
    {
        $yo = $this->persona('yo', ['piezas' => ['taza']]);
        $visita = $this->persona('visita');
        $this->como($yo)->getJson('/api/perfil/me')->assertJsonPath('data.rincon', null)->assertJsonPath('data.piezas', ['taza']);

        $esperado = ['tapa' => 'cielo', 'objetos' => [
            ['id' => 'o1', 'tipo' => 'sticker', 'valor' => 'cafe', 'x' => 33.3, 'y' => 0, 'giro' => -12.5, 'escala' => 1.23],
            ['id' => 'mi-texto_2', 'tipo' => 'texto', 'valor' => 'Cálculo I <3 👩‍🎓', 'x' => 100, 'y' => 50, 'giro' => 180, 'escala' => 2.2, 'estilo' => 'globo'],
        ]];
        $this->guardar([
            $this->objeto(['x' => 33.333, 'y' => 0, 'giro' => -12.46, 'escala' => 1.234, 'onclick' => 'x']), // lo desconocido no se guarda
            $this->objeto(['id' => 'mi-texto_2', 'tipo' => 'texto', 'valor' => "  Cálculo I\n <3   👩‍🎓 ", 'x' => 100, 'y' => 50, 'giro' => 180, 'escala' => 2.2, 'estilo' => 'globo']),
        ])->assertOk()->assertJsonPath('data.rincon', $esperado)->assertJsonPath('data.piezas', ['taza'])->assertJsonPath('data.es_propio', true);

        $this->como($visita)->getJson('/api/perfil/yo')->assertJsonPath('data.rincon', $esperado);
        // Quien visita solo puede guardar el suyo, aunque mande otro id
        $this->putJson('/api/perfil/rincon', ['id' => $yo->id, 'user_id' => $yo->id, 'tapa' => 'noche', 'objetos' => []])->assertOk()
            ->assertJsonPath('data.username', 'visita')->assertJsonPath('data.rincon', ['tapa' => 'noche', 'objetos' => []]);
        $this->assertEquals($esperado, $yo->fresh()->rincon);
    }

    public function test_el_rincon_pide_sesion(): void
    {
        $this->guardar([])->assertUnauthorized();
    }

    public function test_los_textos_quedan_sin_html(): void
    {
        $this->como($this->persona('yo'));
        foreach ([
            '<b>Hola</b> a todos' => 'Hola a todos',
            '<<b>script>alert(1)' => 'alert(1)',
            'mirá <img src=x onerror=y' => 'mirá img src=x onerror=y',
            '<</b' => '/b',
            'x < y > z' => 'x < y > z',
            "a\u{202E}b\u{200B}c" => 'a b c',
        ] as $entra => $sale) {
            $this->guardar([$this->objeto(['tipo' => 'texto', 'valor' => $entra])])->assertOk()->assertJsonPath('data.rincon.objetos.0.valor', $sale);
        }
        $this->guardar([$this->objeto(['tipo' => 'texto', 'valor' => '<b></b>'])])->assertUnprocessable();
        $this->guardar([$this->objeto(['tipo' => 'texto', 'valor' => str_repeat('ñ', 28)])])->assertOk();
        $this->guardar([$this->objeto(['tipo' => 'texto', 'valor' => str_repeat('ñ', 29)])])->assertUnprocessable();
    }

    public function test_el_rincon_tiene_limites(): void
    {
        $yo = $this->persona('yo');
        $this->como($yo);
        $muchos = fn (int $n) => array_map(fn ($i) => $this->objeto(['id' => "o{$i}"]), range(1, $n));
        $this->guardar($muchos(12))->assertOk()->assertJsonCount(12, 'data.rincon.objetos');
        $this->guardar($muchos(13))->assertUnprocessable()->assertJsonValidationErrors('objetos');

        foreach ([
            ['id' => 'Con Espacios'], ['id' => str_repeat('a', 25)], ['tipo' => 'video'], ['valor' => 'Café!'], ['valor' => str_repeat('a', 21)], ['valor' => ['a']],
            ['x' => -0.1], ['x' => 101], ['y' => 'abajo'], ['giro' => 181], ['escala' => 0.4], ['escala' => 2.3], ['estilo' => 'a"b'],
        ] as $malo) {
            $this->guardar([$this->objeto($malo)])->assertUnprocessable();
        }
        $this->guardar([$this->objeto(), $this->objeto()])->assertUnprocessable(); // ids repetidos
        $this->guardar(['suelto'])->assertUnprocessable();
        $this->guardar([], '<tapa>')->assertUnprocessable();
        $this->putJson('/api/perfil/rincon', ['tapa' => 'cielo'])->assertUnprocessable();
        $this->assertCount(12, $yo->fresh()->rincon['objetos'], 'lo rechazado no pisa lo guardado');
    }

    public function test_las_personas_de_ejemplo_usan_avatares_distintos(): void
    {
        $publica = sys_get_temp_dir().'/lau-publica-'.uniqid();
        $this->app->usePublicPath($publica); // el seeder copia adjuntos: que no toque los de verdad
        try {
            $this->seed(ForoFixturesSeeder::class);
            $this->seed(ForoFixturesSeeder::class);
            $this->assertSame([], File::files("{$publica}/perfiles"));
        } finally {
            File::deleteDirectory($publica);
        }

        $conRetrato = User::whereNotNull('retrato')->get();
        $this->assertCount(6, $conRetrato);
        $this->assertCount(6, $conRetrato->pluck('retrato.avatar')->unique()->filter(fn ($n) => $n >= 0 && $n < RetratoService::AVATARES));
        $this->assertSame(['avatar'], $conRetrato->pluck('retrato.modo')->unique()->all());
        $this->assertSame(0, User::whereNotNull('imagen')->count());
        $this->assertSame(1, Banner::active()->where('type', 'info')->whereNull('universidad_id')->where('action_url', '/tabs/marketplace')->count());
        $this->como(User::where('username', 'lucia_menjivar')->first())->getJson('/api/foro/portada')->assertOk()
            ->assertJsonPath('data.0.clase', 'anuncio')->assertJsonPath('data.1.hilo.titulo', '¿Cómo plantearon el ejercicio 4 de Cálculo I?');
    }
}
