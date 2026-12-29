<?php

namespace Tests\Feature;

use App\Contracts\CanalDeMesa;
use App\Models\Mesa;
use App\Models\Notification;
use App\Models\User;
use App\Services\Mesas\FotoDeMesa;
use App\Services\Mesas\RelojDeMesa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class MesasTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    private const RITMO = ['enfoque_min' => 25, 'corto_min' => 5, 'largo_min' => 15, 'ciclos' => 4];

    /** @var list<array> lo que se contó por el canal */
    private array $oido = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(CanalDeMesa::class, new class($this->oido) implements CanalDeMesa
        {
            public function __construct(private array &$oido) {}

            public function cambio(string $codigo, array $foto, string $motivo, ?int $quien = null): void
            {
                $this->oido[] = compact('codigo', 'foto', 'motivo', 'quien');
            }

            public function gesto(string $codigo, int $de, ?int $para, string $tipo): void
            {
                $this->oido[] = compact('codigo', 'de', 'para', 'tipo');
            }
        });
        $this->travelTo(now()->startOfSecond());
    }

    private function abrir(User $user, array $extra = []): string
    {
        return $this->como($user)->postJson('/api/mesas', ['nombre' => 'Cálculo', ...self::RITMO, ...$extra])->assertCreated()->json('data.codigo');
    }

    private function en(string $codigo, User $user, string $accion, array $datos = []): TestResponse
    {
        return $this->como($user)->postJson("/api/mesas/{$codigo}/{$accion}", $datos);
    }

    private function amigos(User $a, User $b): void
    {
        $this->seguir($a, $b);
        $this->seguir($b, $a);
    }

    private function motivos(): array
    {
        return array_values(array_filter(array_column($this->oido, 'motivo')));
    }

    public static function casosDelReloj(): array
    {
        return array_map(fn ($c) => [$c], json_decode(file_get_contents(__DIR__.'/../Fixtures/reloj-mesa.json'), true));
    }

    #[DataProvider('casosDelReloj')]
    public function test_el_reloj_da_lo_mismo_que_en_la_app(array $caso): void
    {
        $t0 = 1_800_000_000;
        ['enfoque' => $e, 'corto' => $c, 'largo' => $l, 'ciclos' => $n] = $caso['ritmo'];
        $this->assertSame(['fase' => $caso['fase'], 'bloque' => $caso['bloque'], 'empieza' => $t0 + $caso['empieza'], 'termina' => $t0 + $caso['termina']], (new RelojDeMesa($t0, $e, $c, $l, $n))->momento($t0 + $caso['a_los']));
    }

    public function test_abrir_sentarse_arrancar_y_estudiar_juntos(): void
    {
        [$ana, $leo] = [$this->persona('ana'), $this->persona('leo')];
        $codigo = $this->abrir($ana);
        $this->en($codigo, $leo, 'sentarse', ['tema' => ' <b>Derivadas</b> '])->assertOk()->assertJsonPath('data.miembros.*.username', ['ana', 'leo'])->assertJsonPath('data.miembros.1.tema', 'Derivadas');
        $this->en($codigo, $leo, 'arrancar')->assertForbidden();
        $empieza = $this->en($codigo, $ana, 'arrancar')->assertOk()->json('data.empezo_en');
        $this->assertSame(now()->addSeconds(5)->toISOString(), $empieza, 'todos ven la misma cuenta regresiva');
        $this->en($codigo, $ana, 'arrancar')->assertConflict();

        $iniciar = fn (User $u) => $this->como($u)->postJson('/api/pomodoro/start', ['uuid_cliente' => (string) Str::uuid(), 'mesa' => $codigo]);
        $iniciar($ana)->assertConflict(); // todavía en la cuenta regresiva
        $this->travel(5)->seconds();
        $a = $iniciar($ana)->assertOk()->assertJsonPath('data.target_seconds', 1500)->json('data');
        $this->travel(10)->minutes();
        $l = $iniciar($leo)->assertOk()->assertJsonPath('data.ends_at', $a['ends_at'])->assertJsonPath('data.target_seconds', 1500)->json('data');
        $foto = $this->como($ana)->getJson("/api/mesas/{$codigo}")->json('data');
        $this->assertSame([$a['ends_at'], $a['ends_at']], array_column($foto['miembros'], 'enfocado_hasta'));

        $this->travel(15)->minutes();
        $cerrar = fn (User $u, array $s) => $this->como($u)->postJson('/api/pomodoro/complete', ['session_uuid' => $s['uuid_cliente'], 'status' => 'finished', 'intervals' => [['start' => strtotime($s['started_at']), 'end' => strtotime($s['ends_at'])]]])->assertOk();
        $cerrar($ana, $a)->assertJsonPath('data.status', 'completed');
        $cerrar($leo, $l)->assertJsonPath('data.status', 'finished')->assertJsonPath('data.duration_seconds', 900); // llegó tarde: suma, sin inventar un bloque
        $this->como($leo)->getJson("/api/mesas/{$codigo}")->assertJsonPath('data.segundos', 2400)->assertJsonPath('data.bloques', 1)->assertJsonPath('data.miembros.1.segundos', 900);
        $this->assertSame(['llego', 'arranco', 'estado', 'estado', 'bloque', 'estado'], $this->motivos());
        $iniciar($ana)->assertConflict(); // en el descanso nadie suma
    }

    public function test_llegar_un_ratito_tarde_cuenta_como_bloque_completo(): void
    {
        $ana = $this->persona('ana');
        $codigo = $this->abrir($ana);
        $this->en($codigo, $ana, 'arrancar');
        $this->travel(5 + 60)->seconds();
        $this->como($ana)->postJson('/api/pomodoro/start', ['uuid_cliente' => (string) Str::uuid(), 'mesa' => $codigo])->assertOk()->assertJsonPath('data.target_seconds', 1440);
    }

    public function test_solo_quien_esta_sentado_participa(): void
    {
        [$ana, $eva] = [$this->persona('ana'), $this->persona('eva')];
        $codigo = $this->abrir($ana);
        foreach ([['latido', []], ['pausa', ['pausa' => true]], ['gesto', ['tipo' => 'cafe']], ['invitar', ['personas' => [$ana->id]]]] as [$accion, $datos]) {
            $this->en($codigo, $eva, $accion, $datos)->assertForbidden();
        }
        $this->como($eva)->getJson("/api/mesas/{$codigo}/amigos")->assertForbidden();
        $this->postJson('/api/pomodoro/start', ['uuid_cliente' => (string) Str::uuid(), 'mesa' => $codigo])->assertForbidden();
        $this->patchJson("/api/mesas/{$codigo}", ['nombre' => 'Mía'])->assertForbidden();
        config(['chatify.pusher.key' => 'k', 'chatify.pusher.secret' => 's', 'chatify.pusher.app_id' => '1', 'chatify.pusher.options' => []]);
        $canal = ['socket_id' => '1.2', 'channel_name' => "private-mesa.{$codigo}"];
        $this->postJson('/api/realtime/auth', $canal)->assertUnprocessable();
        $this->como($ana)->postJson('/api/realtime/auth', $canal)->assertOk();
    }

    public function test_se_esta_en_una_mesa_a_la_vez_y_la_vacia_se_cierra(): void
    {
        [$ana, $leo] = [$this->persona('ana'), $this->persona('leo')];
        $una = $this->abrir($ana);
        $this->en($una, $leo, 'sentarse');
        $otra = $this->abrir($ana);
        $this->assertSame($leo->id, Mesa::where('codigo', $una)->value('anfitrion_id'), 'la mesa queda con quien sigue ahí');
        $this->en($otra, $leo, 'sentarse')->assertOk()->assertJsonCount(2, 'data.miembros');
        $this->assertNotNull(Mesa::where('codigo', $una)->value('cerrada_en'));
        $this->en($una, $leo, 'sentarse')->assertStatus(410);
        $this->en($otra, $leo, 'levantarse')->assertOk();
        $this->como($leo)->getJson('/api/mesas')->assertJsonPath('data.mia', null);
        $this->como($ana)->getJson('/api/mesas')->assertJsonPath('data.mia.codigo', $otra);
    }

    public function test_hay_lugar_para_ocho(): void
    {
        $codigo = $this->abrir($this->persona('ana'));
        foreach (range(2, 8) as $i) {
            $this->en($codigo, $this->persona("p{$i}"), 'sentarse')->assertOk();
        }
        $this->en($codigo, $this->persona('p9'), 'sentarse')->assertUnprocessable()->assertJsonPath('message', 'La mesa está llena. Pediles que abran otra.');
        $this->en($codigo, User::where('username', 'p8')->first(), 'sentarse', ['tema' => 'Física'])->assertOk(); // quien ya está puede volver
    }

    public function test_quien_desaparece_libera_su_lugar_salvo_que_este_en_un_bloque(): void
    {
        [$ana, $leo, $eva] = [$this->persona('ana'), $this->persona('leo'), $this->persona('eva')];
        $codigo = $this->abrir($ana, ['enfoque_min' => 60]);
        $this->en($codigo, $leo, 'sentarse');
        $this->en($codigo, $eva, 'sentarse');
        $this->en($codigo, $ana, 'arrancar');
        $this->travel(6)->seconds();
        $this->como($leo)->postJson('/api/pomodoro/start', ['uuid_cliente' => (string) Str::uuid(), 'mesa' => $codigo])->assertOk();
        $this->oido = [];
        $this->travel(1)->minutes();
        $this->en($codigo, $ana, 'latido')->assertOk();
        $this->assertSame([], $this->oido, 'un latido normal no molesta a nadie');
        $this->travel(40)->minutes(); // leo: teléfono bloqueado pero estudiando. eva: se fue sin avisar
        $this->en($codigo, $ana, 'latido')->assertOk()->assertJsonPath('data.miembros.*.username', ['ana', 'leo']);
        $this->assertSame(['estado'], $this->motivos());
    }

    public function test_los_gestos_son_de_una_lista_y_llegan_por_el_canal(): void
    {
        [$ana, $leo, $eva] = [$this->persona('ana'), $this->persona('leo'), $this->persona('eva')];
        $codigo = $this->abrir($ana);
        $this->en($codigo, $leo, 'sentarse');
        $this->oido = [];
        $this->en($codigo, $leo, 'gesto', ['tipo' => 'cafe', 'para' => $ana->id])->assertOk();
        $this->assertSame([['codigo' => $codigo, 'de' => $leo->id, 'para' => $ana->id, 'tipo' => 'cafe']], $this->oido);
        $this->en($codigo, $leo, 'gesto', ['tipo' => 'insulto'])->assertUnprocessable();
        $this->en($codigo, $leo, 'gesto', ['tipo' => 'dale', 'para' => $eva->id])->assertUnprocessable();
    }

    public function test_invitar_solo_a_amistades_y_sin_repetir_el_aviso(): void
    {
        [$ana, $leo, $eva] = [$this->persona('ana'), $this->persona('leo'), $this->persona('eva')];
        $this->amigos($ana, $leo);
        $this->seguir($ana, $eva); // eva no la sigue: no es amistad
        $codigo = $this->abrir($ana);
        $this->como($ana)->getJson("/api/mesas/{$codigo}/amigos")->assertOk()->assertJsonPath('data.*.username', ['leo']);
        foreach ([1, 2] as $_) {
            $this->en($codigo, $ana, 'invitar', ['personas' => [$leo->id, $eva->id]])->assertOk()->assertJsonPath('data.invitados', [$leo->id]);
        }
        $avisos = Notification::where('type', 'mesa')->get();
        $this->assertCount(1, $avisos);
        $this->assertSame([$leo->id, ['mesa' => $codigo, 'nombre' => 'Cálculo']], [$avisos[0]->user_id, $avisos[0]->data]);
        $this->como($leo)->getJson('/api/notifications')->assertOk()->assertJsonFragment(['type' => 'mesa']);
    }

    public function test_solo_se_listan_las_mesas_visibles_de_tus_amistades(): void
    {
        [$ana, $leo, $eva] = [$this->persona('ana'), $this->persona('leo'), $this->persona('eva')];
        $this->amigos($ana, $leo);
        $codigo = $this->abrir($ana);
        $this->como($leo)->getJson('/api/mesas')->assertJsonPath('data.amigos.0.codigo', $codigo)->assertJsonPath('data.amigos.0.personas.0.username', 'ana');
        $this->como($eva)->getJson('/api/mesas')->assertJsonPath('data.amigos', []);
        $this->como($ana)->patchJson("/api/mesas/{$codigo}", ['visible' => false])->assertOk();
        $this->como($leo)->getJson('/api/mesas')->assertJsonPath('data.amigos', []);
        $this->como($ana)->patchJson("/api/mesas/{$codigo}", ['visible' => true]);
        $this->travel(31)->minutes();
        $this->como($leo)->getJson('/api/mesas')->assertJsonPath('data.amigos', []); // abandonada
    }

    public function test_el_ritmo_no_cambia_en_marcha_y_los_datos_tienen_limites(): void
    {
        $ana = $this->persona('ana');
        $codigo = $this->abrir($ana);
        $this->patchJson("/api/mesas/{$codigo}", ['enfoque_min' => 50])->assertOk()->assertJsonPath('data.ritmo.enfoque', 50);
        $this->en($codigo, $ana, 'arrancar');
        $this->patchJson("/api/mesas/{$codigo}", ['enfoque_min' => 25])->assertConflict();
        $this->patchJson("/api/mesas/{$codigo}", ['nombre' => 'Física'])->assertOk();
        $this->en($codigo, $ana, 'detener')->assertOk()->assertJsonPath('data.empezo_en', null);
        foreach ([['nombre' => ''], ['nombre' => str_repeat('a', 41)], ['nombre' => '<b></b>'], ['enfoque_min' => 4], ['ciclos' => 0], ['corto_min' => 31]] as $malo) {
            $this->postJson('/api/mesas', ['nombre' => 'Ok', ...self::RITMO, ...$malo])->assertUnprocessable();
        }
        $this->getJson('/api/mesas/ZZZZZZ')->assertNotFound();
    }

    public function test_una_mesa_llena_cabe_en_un_evento_del_canal(): void
    {
        $rasgos = array_fill_keys(\App\Services\Foro\RetratoService::RASGOS, 'colochoslargos16');
        $ana = $this->persona('ana');
        $codigo = $this->abrir($ana);
        foreach (range(1, 8) as $i) {
            $p = $i === 1 ? $ana : $this->persona("persona_de_nombre_{$i}");
            $p->forceFill(['name' => str_repeat('Ñandú ', 6), 'retrato' => ['modo' => 'avatar', 'x' => 0, 'y' => 0, 'escala' => 1, 'avatar' => 3, 'rasgos' => $rasgos]])->save();
            $this->en($codigo, $p, 'sentarse', ['tema' => str_repeat('é', 40)])->assertOk();
        }
        $foto = app(FotoDeMesa::class)->completa(Mesa::where('codigo', $codigo)->first());
        $this->assertLessThan(10 * 1024, strlen(json_encode(['mesa' => $foto, 'motivo' => 'estado', 'quien' => 1])), 'Pusher corta en 10 KB');
    }
}
