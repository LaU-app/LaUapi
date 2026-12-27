<?php

namespace App\Services\Foro;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Stickers en tendencia de GIPHY. Sin GIPHY_API_KEY queda apagado y la app no muestra la sección.
 * La clave no sale del servidor y a GIPHY solo le llega lo que se busca, sin datos de quien busca.
 */
class GiphyStickers
{
    public function disponible(): bool
    {
        return ! in_array(config('services.giphy.api_key'), [null, '', 'tu_api_key'], true);
    }

    /** @return list<array{valor: string, url: string, texto: string}> */
    public function buscar(string $busca = ''): array
    {
        if (! $this->disponible()) {
            return [];
        }
        $busca = Str::lower(trim($busca));

        return Cache::remember('giphy:lista:'.md5($busca), now()->addMinutes(30), function () use ($busca) {
            $lista = Http::timeout(6)->get('https://api.giphy.com/v1/stickers/'.($busca === '' ? 'trending' : 'search'), array_filter([
                'api_key' => config('services.giphy.api_key'), 'q' => $busca, 'limit' => 30, 'rating' => 'g', 'lang' => $busca === '' ? null : 'es',
            ]))->throw()->json('data') ?? [];

            return collect($lista)->filter(fn ($g) => preg_match('/^[A-Za-z0-9]{1,40}$/D', $g['id'] ?? ''))->map(function ($g) {
                Cache::put("giphy:id:{$g['id']}", true, now()->addDays(7));

                return ['valor' => $g['id'], 'url' => self::url($g['id']), 'texto' => Str::limit(trim($g['title'] ?? '') ?: 'Sticker de GIPHY', 60)];
            })->values()->all();
        });
    }

    public function conocido(string $id): bool
    {
        return Cache::has("giphy:id:{$id}");
    }

    public static function url(string $id): string
    {
        return "https://media.giphy.com/media/{$id}/200w.webp";
    }
}
