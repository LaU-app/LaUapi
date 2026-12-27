<?php

namespace App\Services\Foro;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Foto de la ficha de estudiante. Guarda la original (para poder deshacer) y la versión visible,
 * que puede ser un recorte con transparencia hecho en el dispositivo. Nada sale a un tercero.
 */
class RetratoService
{
    /** Retratos 2D que dibuja la app (LaU: public/avatares) */
    public const AVATARES = 12;

    /** Lo que se puede cambiar de un avatar (LaU: src/utils/avatar/rasgos.js). Lista cerrada: termina en un SVG. */
    public const RASGOS = ['pelo', 'colorPelo', 'piel', 'ojos', 'mirada', 'cejas', 'nariz', 'boca', 'mejillas', 'barba', 'pecas', 'lentes', 'aretes', 'adorno', 'ropa', 'colorRopa', 'fondo', 'extra'];

    private const LADO_ORIGINAL = 1024;

    private const LADO_VISIBLE = 720;

    public function guardar(User $user, ?UploadedFile $original, ?UploadedFile $recorte, array $encuadre): User
    {
        $viejos = [];
        if ($original) {
            $viejos[] = $user->imagen_original;
            $user->imagen_original = $this->escribir($original->getRealPath(), self::LADO_ORIGINAL, 'orig');
        } elseif (! $user->imagen_original && $user->imagen && $user->imagen !== 'img.jpg') {
            // Primera edición de una foto subida con una versión anterior: esa foto pasa a ser la original.
            $user->imagen_original = $user->imagen;
        }

        if ($recorte) {
            $viejos[] = $user->imagen;
            $user->imagen = $this->escribir($recorte->getRealPath(), self::LADO_VISIBLE, 'rec');
        } elseif ($original) {
            $viejos[] = $user->imagen;
            $user->imagen = $this->escribir($original->getRealPath(), self::LADO_VISIBLE, 'ver');
        }

        // El avatar elegido se recuerda, con sus rasgos: es lo que se ve si la foto no carga
        $user->retrato = $encuadre + array_intersect_key($user->retrato ?? [], ['avatar' => true, 'rasgos' => true]);
        $user->save();
        $this->borrar($user, $viejos);

        return $user;
    }

    /** @param  ?array<string, string>  $rasgos  null: no vinieron; se conservan los guardados si el avatar es el mismo */
    public function usarAvatar(User $user, int $avatar, ?array $rasgos = null): User
    {
        if ($rasgos === null && ($user->retrato['avatar'] ?? null) === $avatar) {
            $rasgos = $user->retrato['rasgos'] ?? null;
        }
        $visible = $user->imagen;
        if (! $user->imagen_original && $visible && $visible !== 'img.jpg') {
            $user->imagen_original = $visible; // cuenta anterior: su única foto pasa a ser la original
        }
        $user->imagen = null;
        $user->retrato = ['modo' => 'avatar', 'x' => 0, 'y' => 0, 'escala' => 1, 'avatar' => $avatar] + ($rasgos ? ['rasgos' => $rasgos] : []);
        $user->save();
        $this->borrar($user, [$visible]);

        return $user;
    }

    /** Deshacer el recorte: vuelve a mostrarse la foto original en marco. */
    public function deshacer(User $user): User
    {
        if ($user->imagen_original && File::exists($this->ruta($user->imagen_original))) {
            $vieja = $user->imagen;
            $user->imagen = $this->escribir($this->ruta($user->imagen_original), self::LADO_VISIBLE, 'ver');
            $user->retrato = ['modo' => 'marco', 'x' => 0, 'y' => 0, 'escala' => 1] + array_intersect_key($user->retrato ?? [], ['avatar' => 1, 'rasgos' => 1]);
            $user->save();
            $this->borrar($user, [$vieja]);
        }

        return $user;
    }

    public function tieneOriginal(User $user): bool
    {
        return (bool) $user->imagen_original && File::exists($this->ruta($user->imagen_original));
    }

    private function escribir(string $origen, int $lado, string $prefijo): string
    {
        File::ensureDirectoryExists(public_path('perfiles'));
        $imagen = (new ImageManager(new Driver))->read($origen);
        // WebP conserva el alfa y pesa menos que PNG
        $nombre = $prefijo.'-'.Str::uuid().'.webp';
        $imagen->scaleDown($lado, $lado)->toWebp(88)->save($this->ruta($nombre));

        return $nombre;
    }

    private function borrar(User $user, array $nombres): void
    {
        foreach (array_filter(array_unique($nombres)) as $nombre) {
            if ($nombre !== 'img.jpg' && ! in_array($nombre, [$user->imagen, $user->imagen_original], true)) {
                File::delete($this->ruta($nombre));
            }
        }
    }

    private function ruta(string $nombre): string
    {
        return public_path('perfiles/'.basename($nombre));
    }
}
