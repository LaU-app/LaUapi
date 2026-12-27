<?php

namespace App\Http\Controllers\Api\Marketplace;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreController extends MarketplaceController
{
    private const LOGO_DIRECTORY = 'tiendas';

    /** Umbral de "poco stock" en el panel. */
    private const LOW_STOCK = 5;

    private const WEEKS = 8;

    /** Vitrina pública de una tienda. */
    public function show(Store $store)
    {
        abort_unless($store->is_active, 404);

        return $this->respond([
            // El rincón ya es público en el perfil: la tapa de la tienda usa el mismo color.
            'store' => $store->load('category:id,name,slug,icon', 'user:id,name,username,imagen,retrato,rincon,universidad_id', 'user.universidad:id,nombre,siglas'),
            'products' => $store->products()->with(ProductController::RELATIONS)->visible()->latest()->orderBy('id')->paginate(20),
            'stats' => ['delivered' => Order::where('store_id', $store->id)->where('status', 'delivered')->count(), 'since' => $store->created_at],
        ]);
    }

    public function mine(Request $request)
    {
        return $this->respond($request->user()->store()->with('category:id,name,slug,icon')->first());
    }

    public function store(Request $request)
    {
        // Consulta directa en vez de la relación cacheada del modelo.
        if ($request->user()->store()->exists()) {
            throw ValidationException::withMessages(['name' => 'Ya tenés una tienda. Podés editarla.']);
        }

        $data = $this->validateStore($request, true);
        $logo = $this->storeLogo($request);

        $store = $request->user()->store()->create([
            ...$data,
            'slug' => Store::uniqueSlug($data['name']),
            'logo' => $logo,
        ]);

        // Las publicaciones que ya tenía el estudiante pasan a colgar de su tienda.
        $request->user()->products()->whereNull('store_id')->update(['store_id' => $store->id]);

        return $this->respond($store->load('category:id,name,slug,icon'), '¡Tu tienda está lista!', 201);
    }

    public function update(Request $request)
    {
        $store = $request->user()->store()->first();
        abort_unless($store, 404, 'Todavía no tenés una tienda.');

        $data = $this->validateStore($request, false);

        if (isset($data['name']) && $data['name'] !== $store->name) {
            $data['slug'] = Store::uniqueSlug($data['name'], $store->id);
        }
        if ($logo = $this->storeLogo($request)) {
            if ($store->logo) {
                File::delete(public_path(self::LOGO_DIRECTORY.'/'.$store->logo));
            }
            $data['logo'] = $logo;
        }

        $store->update($data);

        return $this->respond($store->fresh()->load('category:id,name,slug,icon'), 'Tienda actualizada.');
    }

    /** Métricas reales del panel: nada hardcodeado. */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $store = $user->store()->with('category:id,name,slug,icon')->first();

        $startOfMonth = now()->startOfMonth();
        $startOfPreviousMonth = now()->subMonthNoOverflow()->startOfMonth();

        $deliveredThisMonth = (float) $user->sales()->where('status', 'delivered')
            ->where('delivered_at', '>=', $startOfMonth)->sum('total');

        $deliveredPreviousMonth = (float) $user->sales()->where('status', 'delivered')
            ->whereBetween('delivered_at', [$startOfPreviousMonth, $startOfMonth])->sum('total');

        return $this->respond([
            'store' => $store,
            'metrics' => [
                'delivered_this_month' => round($deliveredThisMonth, 2),
                'delivered_previous_month' => round($deliveredPreviousMonth, 2),
                'change_percent' => $deliveredPreviousMonth > 0
                    ? round((($deliveredThisMonth - $deliveredPreviousMonth) / $deliveredPreviousMonth) * 100, 1)
                    : null,
                'pending_orders' => $user->sales()->where('status', 'pending')->count(),
                'published_products' => $user->products()->where('status', 'active')->count(),
                'delivered_total' => $user->sales()->where('status', 'delivered')->count(),
                'favorites' => DB::table('product_favorites')->whereIn('product_id', $user->products()->select('id'))->count(),
            ],
            'weekly' => $this->weekly($user),
            'top_products' => $this->topProducts($user),
            'recent_orders' => $user->sales()->with('items', 'buyer:id,name,username,imagen,retrato')
                ->latest()->limit(5)->get(),
            'low_stock' => $user->products()->with('images')->visible()
                ->where('stock', '<=', self::LOW_STOCK)
                ->orderBy('stock')->limit(5)->get(),
        ]);
    }

    /** Lo entregado en las últimas ocho semanas, semana por semana y sin saltarse las vacías. */
    private function weekly(User $user): array
    {
        $first = now()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $orders = $user->sales()->where('status', 'delivered')->where('delivered_at', '>=', $first)->get(['total', 'delivered_at'])
            ->groupBy(fn ($order) => $order->delivered_at->copy()->startOfWeek()->toDateString());

        return collect(range(0, self::WEEKS - 1))->map(function ($i) use ($first, $orders) {
            $day = $first->copy()->addWeeks($i)->toDateString();
            $week = $orders->get($day, collect());

            return ['week' => $day, 'total' => round((float) $week->sum('total'), 2), 'orders' => $week->count()];
        })->all();
    }

    /** Lo más entregado, contado por unidades de pedidos que sí se entregaron. */
    private function topProducts(User $user)
    {
        return DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.seller_id', $user->id)->where('orders.status', 'delivered')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->selectRaw('order_items.product_id, order_items.product_name as name, sum(order_items.quantity) as units')
            ->orderByDesc('units')->limit(3)->get()->map(fn ($row) => [...(array) $row, 'units' => (int) $row->units]);
    }

    private function validateStore(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes|required';

        return $request->validate([
            'name' => $required.'|string|max:80',
            'category_id' => $required.'|integer|exists:product_categories,id',
            'description' => 'nullable|string|max:2000',
            'instagram' => 'nullable|string|max:60',
            'whatsapp' => 'nullable|string|max:30',
            'is_active' => 'sometimes|boolean',
            'logo' => 'sometimes|file|image|mimes:webp,jpeg,jpg,png|max:5120',
        ]);
    }

    private function storeLogo(Request $request): ?string
    {
        if (! $request->hasFile('logo')) {
            return null;
        }

        $file = $request->file('logo');
        $filename = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: 'webp');
        $directory = public_path(self::LOGO_DIRECTORY);
        File::ensureDirectoryExists($directory, 0755);
        $file->move($directory, $filename);

        return $filename;
    }
}
