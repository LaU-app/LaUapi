<?php

namespace Tests\Feature;

use App\Models\Sticker;
use App\Services\Foro\StickerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class StickersTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    private string $publica;

    protected function setUp(): void
    {
        parent::setUp();
        $this->publica = sys_get_temp_dir().'/lau-stickers-'.uniqid();
        $this->app->usePublicPath($this->publica);
        Cache::flush();
        Http::preventStrayRequests();
        config(['services.giphy.api_key' => null]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publica);
        parent::tearDown();
    }

    private function subir(?UploadedFile $archivo = null): \Illuminate\Testing\TestResponse
    {
        return $this->post('/api/stickers', ['imagen' => $archivo ?? UploadedFile::fake()->image('s.png', 600, 500)], ['Accept' => 'application/json']);
    }

    private function poner(string $tipo, string $valor): \Illuminate\Testing\TestResponse
    {
        return $this->putJson('/api/perfil/rincon', ['tapa' => 'azul', 'objetos' => [['id' => 'o1', 'tipo' => $tipo, 'valor' => $valor, 'x' => 10, 'y' => 20, 'giro' => 0, 'escala' => 1]]]);
    }

    public function test_crear_un_sticker_ponerlo_y_que_lo_vea_quien_visita(): void
    {
        $yo = $this->persona('yo');
        $visita = $this->persona('visita');
        $s = $this->como($yo)->subir()->assertCreated()->json('data');
        $archivo = "{$this->publica}/perfiles/stk-{$s['valor']}.webp";
        $this->assertFileExists($archivo);
        $this->assertSame([480, 400], array_slice(getimagesize($archivo), 0, 2));
        $this->getJson('/api/stickers')->assertOk()->assertJsonPath('data.mios', [$s])->assertJsonPath('data.giphy', false);

        $this->poner('propio', $s['valor'])->assertOk()->assertJsonPath('data.rincon.objetos.0.url', $s['url']);
        $this->assertArrayNotHasKey('url', $yo->fresh()->rincon['objetos'][0], 'la dirección se arma al leer');
        $this->como($visita)->getJson('/api/perfil/yo')->assertJsonPath('data.rincon.objetos.0.url', $s['url']);

        // Es de quien lo hizo: nadie más lo pone ni lo borra
        $this->poner('propio', $s['valor'])->assertUnprocessable();
        $this->deleteJson("/api/stickers/{$s['valor']}")->assertNotFound();
        $this->assertFileExists($archivo);

        $this->como($yo)->deleteJson("/api/stickers/{$s['valor']}")->assertOk();
        $this->assertFileDoesNotExist($archivo);
        $this->getJson('/api/perfil/me')->assertJsonPath('data.rincon', ['tapa' => 'azul', 'objetos' => []]);
    }

    public function test_conserva_la_transparencia(): void
    {
        $im = imagecreatetruecolor(100, 100);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
        imagefilledrectangle($im, 40, 40, 60, 60, imagecolorallocate($im, 255, 0, 0));
        $ruta = tempnam(sys_get_temp_dir(), 'stk').'.png';
        imagepng($im, $ruta);
        $s = $this->como($this->persona('yo'))->subir(new UploadedFile($ruta, 's.png', 'image/png', null, true))->assertCreated()->json('data');
        $sale = imagecreatefromwebp("{$this->publica}/perfiles/stk-{$s['valor']}.webp");
        $this->assertGreaterThan(120, imagecolorsforindex($sale, imagecolorat($sale, 5, 5))['alpha']);
        $this->assertLessThan(5, imagecolorsforindex($sale, imagecolorat($sale, 50, 50))['alpha']);
        File::delete($ruta);
    }

    public function test_solo_imagenes_con_medida_y_hasta_el_tope(): void
    {
        $this->getJson('/api/stickers')->assertUnauthorized();
        $yo = $this->persona('yo');
        $this->como($yo);
        foreach ([UploadedFile::fake()->create('a.svg', 4, 'image/svg+xml'), UploadedFile::fake()->create('a.pdf', 4), UploadedFile::fake()->image('a.png', 20, 20), UploadedFile::fake()->image('a.png', 1300, 300), UploadedFile::fake()->image('a.jpg', 300, 300)] as $malo) {
            $this->subir($malo)->assertUnprocessable();
        }
        foreach (range(1, StickerService::MAX_POR_PERSONA) as $i) {
            Sticker::create(['user_id' => $yo->id, 'clave' => str_pad((string) $i, 16, 'a')]);
        }
        $this->subir()->assertUnprocessable()->assertJsonPath('message', 'Ya tenés 30 stickers. Borrá uno para hacer otro.');
    }

    public function test_los_mas_usados_cuentan_personas_y_no_se_inventan(): void
    {
        $o = fn (string $valor, string $tipo = 'sticker') => ['id' => uniqid(), 'tipo' => $tipo, 'valor' => $valor];
        $yo = $this->persona('yo');
        $this->como($yo)->getJson('/api/stickers')->assertJsonPath('data.mas_usados', []);
        Cache::flush();
        $this->persona('ana', ['rincon' => ['tapa' => 'azul', 'objetos' => [$o('pupusa'), $o('pupusa'), $o('pupusa'), $o('hola', 'texto')]]]);
        $this->persona('luz', ['rincon' => ['tapa' => 'azul', 'objetos' => [$o('cafe'), $o('pupusa')]]]);
        $this->persona('leo', ['rincon' => ['tapa' => 'azul', 'objetos' => []]]);
        $this->getJson('/api/stickers')->assertJsonPath('data.mas_usados', [['valor' => 'pupusa', 'personas' => 2], ['valor' => 'cafe', 'personas' => 1]]);
    }

    public function test_giphy_sin_clave_no_llama_a_nadie(): void
    {
        $this->como($this->persona('yo'))->getJson('/api/stickers/giphy')->assertOk()->assertJsonPath('data', []);
        $this->poner('giphy', 'abc123')->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_giphy_con_clave_solo_deja_poner_lo_que_mostro(): void
    {
        config(['services.giphy.api_key' => 'clave-de-prueba']);
        Http::fake(['api.giphy.com/*' => Http::response(['data' => [['id' => 'AbC123', 'title' => 'Gato bailando'], ['id' => '../x', 'title' => 'raro']]])]);
        $this->como($this->persona('yo'))->getJson('/api/stickers/giphy?q=Gato')->assertOk()
            ->assertJsonPath('data', [['valor' => 'AbC123', 'url' => 'https://media.giphy.com/media/AbC123/200w.webp', 'texto' => 'Gato bailando']]);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/stickers/search') && $r['q'] === 'gato' && $r['rating'] === 'g');
        $this->getJson('/api/stickers')->assertJsonPath('data.giphy', true);
        $this->poner('giphy', 'OtroId')->assertUnprocessable();
        $this->poner('giphy', 'AbC123')->assertOk()->assertJsonPath('data.rincon.objetos.0.url', 'https://media.giphy.com/media/AbC123/200w.webp');
        Cache::flush(); // ya no está en la lista, pero esta persona lo tenía puesto
        $this->poner('giphy', 'AbC123')->assertOk();
    }

    public function test_si_giphy_falla_se_avisa_sin_mostrar_la_clave(): void
    {
        config(['services.giphy.api_key' => 'clave-de-prueba']);
        Http::fake(['api.giphy.com/*' => Http::response('no', 500)]);
        $r = $this->como($this->persona('yo'))->getJson('/api/stickers/giphy')->assertStatus(502);
        $this->assertStringNotContainsString('clave-de-prueba', $r->getContent());
    }
}
