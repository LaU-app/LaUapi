<?php

namespace App\Services\Foro;

use App\Models\Sticker;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/** Stickers propios de cada persona y los más puestos en los perfiles de LaU. */
class StickerService
{
    public const MAX_POR_PERSONA = 30;

    private const LADO = 480;

    public function __construct(private GiphyStickers $giphy) {}

    /** @return list<array{valor: string, url: string}> */
    public function mios(User $user): array
    {
        return Sticker::where('user_id', $user->id)->latest('id')->pluck('clave')
            ->map(fn (string $clave) => ['valor' => $clave, 'url' => self::url($clave)])->all();
    }

    /** Se vuelve a codificar: la foto pierde su ubicación y demás metadatos. */
    public function crear(User $user, UploadedFile $archivo): array
    {
        $webp = (new ImageManager(new Driver))->read($archivo->getRealPath())->scaleDown(self::LADO, self::LADO)->toWebp(86);
        $clave = Str::lower(Str::random(16));
        File::ensureDirectoryExists(public_path('perfiles'));
        $webp->save(self::ruta($clave));
        Sticker::create(['user_id' => $user->id, 'clave' => $clave]);

        return ['valor' => $clave, 'url' => self::url($clave)];
    }

    /** También sale del rincón: ahí quedaría una imagen rota. */
    public function borrar(User $user, string $clave): void
    {
        $sticker = Sticker::where('user_id', $user->id)->where('clave', $clave)->firstOrFail();
        DB::transaction(function () use ($user, $sticker) {
            $rincon = $user->rincon;
            if ($rincon) {
                $rincon['objetos'] = array_values(array_filter($rincon['objetos'] ?? [], fn ($o) => $o['tipo'] !== 'propio' || $o['valor'] !== $sticker->clave));
                $user->forceFill(['rincon' => $rincon])->save();
            }
            $sticker->delete();
        });
        File::delete(self::ruta($sticker->clave));
    }

    /**
     * Los del catálogo que más personas tienen puestos ahora. Cuenta personas, no repeticiones, y nunca se rellena.
     *
     * @return list<array{valor: string, personas: int}>
     */
    public function masUsados(): array
    {
        return Cache::remember('stickers:mas-usados', now()->addMinutes(10), fn () => User::whereNotNull('rincon')->latest('updated_at')->limit(2000)->pluck('rincon')
            ->flatMap(fn (array $r) => collect($r['objetos'] ?? [])->where('tipo', 'sticker')->pluck('valor')->unique())
            ->countBy()->map(fn (int $n, string $valor) => ['valor' => $valor, 'personas' => $n])
            ->sortBy([['personas', 'desc'], ['valor', 'asc']])->take(24)->values()->all());
    }

    /** ¿Puede esta persona poner esta imagen en su rincón? */
    public function puedeUsar(User $user, string $tipo, string $valor): bool
    {
        if ($tipo === 'propio') {
            return Sticker::where('user_id', $user->id)->where('clave', $valor)->exists();
        }

        // De GIPHY, solo lo que mostramos nosotros (ya filtrado) o lo que ya tenía puesto
        return $this->giphy->conocido($valor) || collect($user->rincon['objetos'] ?? [])->contains(fn ($o) => $o['tipo'] === 'giphy' && $o['valor'] === $valor);
    }

    /** La dirección de cada imagen se arma al leer: no se guarda, así sobrevive a un cambio de dominio. */
    public static function conDirecciones(?array $rincon): ?array
    {
        if ($rincon) {
            $rincon['objetos'] = array_map(fn (array $o) => match ($o['tipo']) {
                'propio' => $o + ['url' => self::url($o['valor'])],
                'giphy' => $o + ['url' => GiphyStickers::url($o['valor'])],
                default => $o,
            }, $rincon['objetos'] ?? []);
        }

        return $rincon;
    }

    public static function url(string $clave): string
    {
        return url("perfiles/stk-{$clave}.webp");
    }

    private static function ruta(string $clave): string
    {
        return public_path("perfiles/stk-{$clave}.webp");
    }
}
