<?php

namespace App\Http\Controllers\Api\Marketplace;

use App\Models\Product;
use App\Models\Universidad;
use App\Services\Marketplace\CampusGeo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends MarketplaceController
{
    /**
     * El filename viene del cliente y se concatena a una ruta de disco:
     * sin esta whitelist hay path traversal (../../.env).
     */
    private const FILENAME_PATTERN = '/^[A-Za-z0-9\-]+\.(webp|jpe?g|png)$/';

    private const CONDITIONS = ['nuevo', 'como_nuevo', 'buen_estado', 'aceptable'];

    /** Tramos con números redondos, más finos donde hay más cosas (casi todo cuesta menos de $30). */
    private const PRICE_STEPS = [0, 2, 5, 10, 15, 20, 30, 50, 80, 120, 200];

    public const RELATIONS = [
        'images', 'category:id,name,slug,icon', 'user:id,name,username,imagen,retrato', 'store:'.\App\Models\Store::CARD_COLUMNS,
        'universidad:id,nombre,siglas,color_primario,latitud,longitud,radio_entrega_m',
    ];

    /**
     * Todo se entrega dentro de un campus: el producto necesita un campus y, si trae un punto
     * exacto de entrega, ese punto tiene que estar dentro del área de ese campus.
     */
    private function assertDeliveryInsideCampus(?int $campusId, array $data): void
    {
        if (! $campusId) {
            throw ValidationException::withMessages(['universidad_id' => 'Elegí el campus donde vas a entregar.']);
        }
        if (! isset($data['delivery_lat'], $data['delivery_lng'])) {
            return;
        }

        $campus = Universidad::find($campusId);
        if (CampusGeo::located($campus) && ! CampusGeo::contains($campus, (float) $data['delivery_lat'], (float) $data['delivery_lng'])) {
            throw ValidationException::withMessages([
                'delivery_lat' => 'El punto de entrega tiene que estar dentro de '.CampusGeo::label($campus).'.',
            ]);
        }
    }

    private function validateProduct(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes|required';

        return $request->validate([
            'name' => $required.'|string|max:120',
            'description' => 'nullable|string|max:5000',
            'price' => $required.'|numeric|min:0|max:99999999.99',
            'stock' => $required.'|integer|min:0|max:100000',
            'category_id' => $required.'|integer|exists:product_categories,id',
            'status' => ['sometimes', Rule::in(['active', 'paused'])],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'delivery_point' => 'nullable|string|max:120',
            // Campus donde se entrega (por defecto, el del vendedor) y punto exacto dentro de él.
            'universidad_id' => 'sometimes|nullable|integer|exists:universidades,id',
            'delivery_lat' => 'nullable|numeric|between:-90,90|required_with:delivery_lng',
            'delivery_lng' => 'nullable|numeric|between:-180,180|required_with:delivery_lat',
            'images' => 'sometimes|array|max:'.ProductImageController::MAX_PER_PRODUCT,
            'images.*' => ['required', 'string', 'max:255', 'regex:'.self::FILENAME_PATTERN],
        ]);
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'search' => 'sometimes|string|max:255',
            'category' => 'sometimes|string|max:80',
            'category_id' => 'sometimes|integer',
            'store_id' => 'sometimes|integer',
            'seller_id' => 'sometimes|integer',
            'universidad_id' => 'sometimes|integer',
            'min_price' => 'sometimes|numeric|min:0',
            'max_price' => 'sometimes|numeric|min:0',
            // Uno o varios estados separados por coma: «nuevo,como_nuevo».
            'condition' => ['sometimes', 'string', 'max:80', 'regex:/^('.implode('|', self::CONDITIONS).')(,('.implode('|', self::CONDITIONS).'))*$/'],
            'only_available' => 'sometimes|in:true,false,1,0',
            'sort_by' => ['sometimes', Rule::in(['created_at', 'price'])],
            'sort_order' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => 'sometimes|integer|min:1',
        ]);
    }

    /** El catálogo con los filtros puestos. `$except` deja uno afuera, para contar sus propias opciones. */
    private function filtered(Request $request, array $data, array $except = [])
    {
        $data = array_diff_key($data, array_flip($except));
        $query = Product::query()->visible();

        if ($request->boolean('only_available', true)) {
            $query->where('stock', '>', 0);
        }
        // Cada palabra tiene que aparecer en el nombre o en la descripción, en cualquier orden.
        foreach (array_slice(preg_split('/\s+/u', trim($data['search'] ?? ''), -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like));
        }
        if (isset($data['category'])) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $data['category']));
        }
        foreach (['category_id' => 'category_id', 'store_id' => 'store_id', 'seller_id' => 'user_id', 'universidad_id' => 'universidad_id'] as $param => $column) {
            if (isset($data[$param])) {
                $query->where($column, $data[$param]);
            }
        }
        if (isset($data['condition'])) {
            $query->whereIn('condition', explode(',', $data['condition']));
        }
        if (isset($data['min_price'])) {
            $query->where('price', '>=', $data['min_price']);
        }
        if (isset($data['max_price'])) {
            $query->where('price', '<=', $data['max_price']);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $data = $this->validateFilters($request);
        $query = $this->filtered($request, $data)->with(self::RELATIONS);

        // Lo que coincide en el nombre va antes que lo que solo coincide en la descripción.
        if (filled($data['search'] ?? null) && ! isset($data['sort_by'])) {
            $query->orderByRaw('case when name like ? then 0 else 1 end', ['%'.addcslashes(trim($data['search']), '%_\\').'%']);
        }

        return $this->respond(
            $query->orderBy($data['sort_by'] ?? 'created_at', $data['sort_order'] ?? 'desc')->orderBy('id')->paginate(20)
        );
    }

    /**
     * Cuántos hay de cada cosa con los filtros puestos, para que la hoja de filtros cuente en vivo.
     * Cada grupo se cuenta sin su propio filtro: así se ve qué pasaría al cambiarlo.
     */
    public function facets(Request $request)
    {
        $data = $this->validateFilters($request);
        $count = fn (array $except, string $column) => $this->filtered($request, $data, $except)
            ->whereNotNull($column)->groupBy($column)->select($column)->selectRaw('count(*) as n')->pluck('n', $column)->map(fn ($n) => (int) $n);
        $prices = $this->filtered($request, $data, ['min_price', 'max_price'])->orderBy('price')->limit(2000)->pluck('price')->map(fn ($p) => (float) $p);

        return $this->respond([
            'total' => $this->filtered($request, $data)->count(),
            'conditions' => (object) $count(['condition'], 'condition')->all(),
            'categories' => (object) $count(['category', 'category_id'], 'category_id')->all(),
            'campuses' => (object) $count(['universidad_id'], 'universidad_id')->all(),
            'price' => ['min' => $prices->first(), 'max' => $prices->last(), 'bars' => $this->priceBars($prices)],
        ]);
    }

    private function priceBars($prices): array
    {
        $bars = [];
        foreach (self::PRICE_STEPS as $i => $from) {
            $to = self::PRICE_STEPS[$i + 1] ?? null;
            $bars[] = ['from' => $from, 'to' => $to, 'count' => $prices->filter(fn ($p) => $p >= $from && ($to === null || $p < $to))->count()];
        }

        return $bars;
    }

    public function show(Request $request, int $product)
    {
        return $this->respond(Product::with(self::RELATIONS)->withCount('favoritedBy as favorites_count')->visible()->findOrFail($product));
    }

    /** Más de la misma persona y cosas parecidas de otra gente, primero las del mismo campus y de precio cercano. */
    public function related(int $product)
    {
        $record = Product::visible()->findOrFail($product);
        $base = fn () => Product::with(self::RELATIONS)->available()->whereKeyNot($record->id);

        return $this->respond([
            'from_seller' => $base()->where('user_id', $record->user_id)->latest()->orderBy('id')->limit(8)->get(),
            'similar' => $base()->where('user_id', '!=', $record->user_id)->where('category_id', $record->category_id)
                ->orderByRaw('case when universidad_id = ? then 0 else 1 end', [$record->universidad_id ?? 0])
                ->orderByRaw('abs(price - ?)', [(float) $record->price])->orderBy('id')->limit(8)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateProduct($request, true);
        $images = $this->resolveImages($data);
        $campusId = $data['universidad_id'] ?? $request->user()->universidad_id;
        $this->assertDeliveryInsideCampus($campusId, $data);

        $product = DB::transaction(function () use ($request, $data, $images, $campusId) {
            $record = $request->user()->products()->create([
                ...$data,
                'universidad_id' => $campusId,
                'store_id' => $request->user()->store()->value('id'),
            ]);
            // Al crear, "sin images" significa simplemente que no trae fotos.
            $this->syncImages($record, $images ?? []);

            return $record;
        });

        return $this->respond($product->fresh()->load(self::RELATIONS), 'Producto publicado.', 201);
    }

    public function update(Request $request, int $product)
    {
        $data = $this->validateProduct($request, false);
        $images = $this->resolveImages($data);

        $record = DB::transaction(function () use ($request, $product, $data, $images) {
            // Scoping por relación: si no es tuyo, 404. Nunca se compara un id del cliente.
            $record = $request->user()->products()->findOrFail($product);
            if (array_key_exists('universidad_id', $data) || isset($data['delivery_lat'])) {
                $campusId = array_key_exists('universidad_id', $data) ? $data['universidad_id'] : $record->universidad_id;
                // Cambiar de campus sin traer un punto nuevo borra el punto anterior (era del otro campus).
                if ($campusId !== $record->universidad_id && ! isset($data['delivery_lat'])) {
                    $data['delivery_lat'] = $data['delivery_lng'] = null;
                }
                $this->assertDeliveryInsideCampus($campusId ?? $request->user()->universidad_id, $data);
                $data['universidad_id'] = $campusId ?? $request->user()->universidad_id;
            }
            $record->update($data);
            if ($images !== null) {
                $this->syncImages($record, $images);
            }

            return $record;
        });

        return $this->respond($record->fresh()->load(self::RELATIONS), 'Producto actualizado.');
    }

    public function destroy(Request $request, int $product)
    {
        // Soft delete: los pedidos históricos deben seguir resolviendo el producto.
        $request->user()->products()->findOrFail($product)->delete();

        return $this->respond(null, 'Producto eliminado.');
    }

    /** Mis publicaciones, incluidas las pausadas y sin stock. */
    public function mine(Request $request)
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['active', 'paused'])],
            'page' => 'sometimes|integer|min:1',
        ]);

        $query = $request->user()->products()->with(self::RELATIONS)
            ->withCount(['favoritedBy as favorites_count', 'orderItems as pending_count' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', 'pending'))]);
        if (isset($data['status'])) {
            $query->where('status', $data['status']);
        }

        return $this->respond($query->latest()->orderBy('id')->paginate(20));
    }

    /**
     * Devuelve los filenames validados, o null si la petición no trae la clave
     * (en un update, "sin images" significa "no tocar las imágenes").
     */
    private function resolveImages(array &$data): ?array
    {
        if (! array_key_exists('images', $data)) {
            return null;
        }

        $images = $data['images'];
        unset($data['images']);

        foreach ($images as $filename) {
            // Segunda barrera tras la regex: el fichero tiene que existir de verdad.
            if (! is_file(public_path(ProductImageController::DIRECTORY.'/'.$filename))) {
                throw ValidationException::withMessages([
                    'images' => 'Alguna de las imágenes no se subió correctamente. Vuelve a intentarlo.',
                ]);
            }
        }

        return array_values($images);
    }

    /** El orden del array ES el orden; la portada es position 0. */
    private function syncImages(Product $product, array $filenames): void
    {
        $product->images()->delete();
        foreach ($filenames as $position => $filename) {
            $product->images()->create(['filename' => $filename, 'position' => $position]);
        }
    }
}
