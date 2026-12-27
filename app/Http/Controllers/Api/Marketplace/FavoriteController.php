<?php

namespace App\Http\Controllers\Api\Marketplace;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Productos guardados con el corazón. Son privados: quien vende solo ve cuántos hay, nunca de quién. */
class FavoriteController extends MarketplaceController
{
    /** Lo guardado, lo último primero. Lo pausado o borrado no aparece; lo agotado sí, para saber que se fue. */
    public function index(Request $request)
    {
        return $this->respond(
            Product::with(ProductController::RELATIONS)->visible()
                ->join('product_favorites as f', fn ($join) => $join->on('f.product_id', '=', 'products.id')->where('f.user_id', $request->user()->id))
                ->select('products.*')->orderByDesc('f.id')->paginate(20)
        );
    }

    /** Solo los ids: la app pinta los corazones sin volver privado el catálogo público. */
    public function ids(Request $request)
    {
        return $this->respond(DB::table('product_favorites')->where('user_id', $request->user()->id)->orderByDesc('id')->limit(1000)->pluck('product_id'));
    }

    public function store(Request $request, int $product)
    {
        $record = Product::visible()->findOrFail($product);
        // insertOrIgnore: dos toques seguidos no duplican ni fallan.
        DB::table('product_favorites')->insertOrIgnore([
            'user_id' => $request->user()->id, 'product_id' => $record->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $this->respond($this->state($record->id, true));
    }

    /** Se puede quitar aunque el producto ya no esté a la venta. */
    public function destroy(Request $request, int $product)
    {
        DB::table('product_favorites')->where('user_id', $request->user()->id)->where('product_id', $product)->delete();

        return $this->respond($this->state($product, false));
    }

    private function state(int $productId, bool $favorite): array
    {
        return ['product_id' => $productId, 'is_favorite' => $favorite, 'favorites_count' => DB::table('product_favorites')->where('product_id', $productId)->count()];
    }
}
