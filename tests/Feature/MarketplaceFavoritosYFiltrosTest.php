<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Universidad;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\MarketplaceSchema;
use Tests\TestCase;

/** Favoritos en la cuenta, filtros reales con conteos, parecidos y números del panel. */
class MarketplaceFavoritosYFiltrosTest extends TestCase
{
    private User $ana;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'app.key' => 'base64:'.base64_encode(str_repeat('x', 32))]);
        DB::purge('sqlite');
        MarketplaceSchema::migrate();
        ProductCategory::create(['name' => 'Libros', 'slug' => 'libros', 'icon' => 'book-outline', 'sort_order' => 1]);
        ProductCategory::create(['name' => 'Ropa', 'slug' => 'ropa', 'icon' => 'shirt-outline', 'sort_order' => 2]);
        $this->ana = $this->user('ana', 'Universidad Uno');
        $this->beto = $this->user('beto', 'Universidad Dos');
    }

    private function user(string $name, string $campus): User
    {
        $user = User::create(['name' => $name, 'username' => $name, 'email' => $name.'@example.test', 'password' => 'testing-password']);
        $user->forceFill(['universidad_id' => Universidad::firstOrCreate(['nombre' => $campus])->id])->save();

        return $user;
    }

    private function product(User $seller, array $data = []): Product
    {
        return $seller->products()->create(['category_id' => 1, 'universidad_id' => $seller->universidad_id, 'name' => 'Libro', 'price' => 10, 'stock' => 3, 'status' => 'active', ...$data]);
    }

    private function names($response): array
    {
        return array_column($response->assertOk()->json('data.data'), 'name');
    }

    public function test_guardar_pide_sesion(): void
    {
        $product = $this->product($this->ana);
        $this->putJson("/api/marketplace/products/{$product->id}/favorite")->assertUnauthorized();
        $this->getJson('/api/marketplace/my/favorites')->assertUnauthorized();
    }

    public function test_guardar_es_idempotente_privado_y_reversible(): void
    {
        $product = $this->product($this->ana);
        Sanctum::actingAs($this->beto);
        $this->putJson("/api/marketplace/products/{$product->id}/favorite")->assertOk()->assertJsonPath('data.favorites_count', 1);
        $this->putJson("/api/marketplace/products/{$product->id}/favorite")->assertOk()->assertJsonPath('data.favorites_count', 1);
        $this->assertSame([$product->id], $this->getJson('/api/marketplace/my/favorites/ids')->assertOk()->json('data'));

        // Otra persona no ve la lista; en el detalle solo está el número, no quién lo guardó.
        Sanctum::actingAs($this->ana);
        $this->assertSame([], $this->getJson('/api/marketplace/my/favorites/ids')->json('data'));
        $this->getJson("/api/marketplace/products/{$product->id}")->assertJsonPath('data.favorites_count', 1)->assertJsonMissingPath('data.favorited_by');

        Sanctum::actingAs($this->beto);
        $this->deleteJson("/api/marketplace/products/{$product->id}/favorite")->assertOk()->assertJsonPath('data.is_favorite', false)->assertJsonPath('data.favorites_count', 0);
        $this->assertSame([], $this->getJson('/api/marketplace/my/favorites/ids')->json('data'));
    }

    public function test_la_lista_trae_lo_ultimo_primero_con_lo_agotado_y_sin_lo_retirado(): void
    {
        $uno = $this->product($this->ana, ['name' => 'Uno']);
        $dos = $this->product($this->ana, ['name' => 'Dos']);
        $agotado = $this->product($this->ana, ['name' => 'Agotado']);
        $pausado = $this->product($this->ana, ['name' => 'Pausado']);
        $borrado = $this->product($this->ana, ['name' => 'Borrado']);
        Sanctum::actingAs($this->beto);
        foreach ([$dos, $uno, $agotado, $pausado, $borrado] as $p) {
            $this->putJson("/api/marketplace/products/{$p->id}/favorite")->assertOk();
        }
        $agotado->update(['stock' => 0]);
        $pausado->update(['status' => 'paused']);
        $borrado->delete();

        $this->assertSame(['Agotado', 'Uno', 'Dos'], $this->names($this->getJson('/api/marketplace/my/favorites')));
        $this->putJson("/api/marketplace/products/{$pausado->id}/favorite")->assertNotFound();
        // Quitar funciona aunque ya no esté a la venta.
        $this->deleteJson("/api/marketplace/products/{$pausado->id}/favorite")->assertOk();
        $this->assertDatabaseMissing('product_favorites', ['product_id' => $pausado->id]);
    }

    public function test_filtra_por_estado_y_busca_por_palabras_en_nombre_y_descripcion(): void
    {
        $this->product($this->ana, ['name' => 'Bata de laboratorio', 'condition' => 'nuevo']);
        $this->product($this->ana, ['name' => 'Kit de química', 'description' => 'Trae bata y lentes', 'condition' => 'como_nuevo']);
        $this->product($this->ana, ['name' => 'Mochila 100%', 'condition' => 'aceptable']);

        $this->assertEqualsCanonicalizing(['Bata de laboratorio', 'Kit de química'], $this->names($this->getJson('/api/marketplace/products?condition=nuevo,como_nuevo')));
        // Lo que coincide en el nombre va primero.
        $this->assertSame(['Bata de laboratorio', 'Kit de química'], $this->names($this->getJson('/api/marketplace/products?search=bata')));
        $this->assertSame(['Bata de laboratorio'], $this->names($this->getJson('/api/marketplace/products?search='.urlencode('laboratorio bata'))));
        $this->getJson('/api/marketplace/products?condition=roto')->assertUnprocessable();
    }

    public function test_los_conteos_cuentan_cada_grupo_sin_su_propio_filtro(): void
    {
        $this->product($this->ana, ['price' => 4, 'condition' => 'nuevo']);
        $this->product($this->ana, ['price' => 12, 'condition' => 'buen_estado']);
        $this->product($this->beto, ['price' => 40, 'condition' => 'nuevo', 'category_id' => 2]);
        $this->product($this->beto, ['price' => 90, 'stock' => 0]);
        $this->product($this->beto, ['price' => 90, 'status' => 'paused']);

        $facets = $this->getJson('/api/marketplace/products/facets?condition=nuevo&max_price=20')->assertOk()->json('data');
        $this->assertSame(1, $facets['total']);
        $this->assertSame(['buen_estado' => 1, 'nuevo' => 1], collect($facets['conditions'])->sortKeys()->all());
        $this->assertEquals([4, 40], [$facets['price']['min'], $facets['price']['max']]);
        $this->assertSame(2, array_sum(array_column($facets['price']['bars'], 'count')));

        $all = $this->getJson('/api/marketplace/products/facets')->json('data');
        $this->assertSame(3, $all['total']);
        $this->assertEquals([1 => 2, 2 => 1], $all['categories']);
        $this->assertEquals([$this->ana->universidad_id => 2, $this->beto->universidad_id => 1], $all['campuses']);
    }

    public function test_parecidos_separa_a_quien_vende_y_prioriza_el_mismo_campus(): void
    {
        $cami = $this->user('cami', 'Universidad Uno');
        $libro = $this->product($this->ana, ['name' => 'Base', 'price' => 10]);
        $this->product($this->ana, ['name' => 'Otro de Ana', 'category_id' => 2]);
        $this->product($this->beto, ['name' => 'Lejos', 'price' => 10]);
        $this->product($cami, ['name' => 'Cerca caro', 'price' => 50]);
        $this->product($cami, ['name' => 'Cerca', 'price' => 11]);
        $this->product($cami, ['name' => 'Otra cosa', 'category_id' => 2]);
        $this->product($cami, ['name' => 'Agotado', 'stock' => 0]);

        $related = $this->getJson("/api/marketplace/products/{$libro->id}/related")->assertOk()->json('data');
        $this->assertSame(['Otro de Ana'], array_column($related['from_seller'], 'name'));
        $this->assertSame(['Cerca', 'Cerca caro', 'Lejos'], array_column($related['similar'], 'name'));
    }

    public function test_el_panel_trae_ocho_semanas_reales_y_lo_mas_entregado(): void
    {
        $libro = $this->product($this->ana, ['name' => 'Libro']);
        $venta = function (string $status, int $units, $deliveredAt) use ($libro) {
            $order = Order::create(['uuid_cliente' => (string) Str::uuid(), 'code' => Order::generateCode(), 'buyer_id' => $this->beto->id, 'seller_id' => $this->ana->id, 'total' => $units * 10, 'status' => $status, 'delivered_at' => $deliveredAt]);
            $order->items()->create(['product_id' => $libro->id, 'product_name' => 'Libro', 'unit_price' => 10, 'quantity' => $units]);
        };
        $venta('delivered', 2, now());
        $venta('delivered', 1, now()->subWeeks(3));
        $venta('delivered', 9, now()->subWeeks(20));
        $venta('pending', 4, null);
        DB::table('product_favorites')->insert(['user_id' => $this->beto->id, 'product_id' => $libro->id]);

        Sanctum::actingAs($this->ana);
        $data = $this->getJson('/api/marketplace/my/dashboard')->assertOk()->json('data');
        $this->assertCount(8, $data['weekly']);
        $this->assertEquals(20, $data['weekly'][7]['total']);
        $this->assertEquals(10, $data['weekly'][4]['total']);
        $this->assertEquals(30, array_sum(array_column($data['weekly'], 'total')));
        $this->assertSame([['product_id' => $libro->id, 'name' => 'Libro', 'units' => 12]], $data['top_products']);
        $this->assertSame(1, $data['metrics']['favorites']);

        $mine = $this->getJson('/api/marketplace/my/products')->assertOk()->json('data.data.0');
        $this->assertSame([1, 1], [$mine['favorites_count'], $mine['pending_count']]);
    }
}
