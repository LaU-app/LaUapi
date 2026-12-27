<?php

namespace Tests\Concerns;

use App\Models\Comentario;
use App\Models\Post;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

trait ForoFixtures
{
    protected function persona(string $usuario, array $extra = []): User
    {
        $user = User::factory()->create(['name' => ucfirst($usuario), 'username' => $usuario]);
        if ($extra) {
            $user->forceFill($extra)->save();
        }

        return $user->fresh();
    }

    protected function hilo(User $autor, array $extra = [], int $haceMinutos = 10): Post
    {
        $post = new Post;
        $post->timestamps = false;
        $fecha = now()->startOfSecond()->subMinutes($haceMinutos);
        $post->forceFill(['user_id' => $autor->id, 'tipo' => 'texto', 'texto' => 'Contenido', 'visibility' => 'public', 'created_at' => $fecha, 'updated_at' => $fecha, ...$extra])->save();

        return $post->fresh();
    }

    protected function respuesta(Post $post, User $autor, string $texto = 'Una respuesta', ?Comentario $padre = null): Comentario
    {
        return Comentario::create(['user_id' => $autor->id, 'post_id' => $post->id, 'comentario' => $texto, 'parent_id' => $padre?->id, 'depth' => $padre ? $padre->depth + 1 : 0, 'reply_count' => 0]);
    }

    protected function seguir(User $seguidor, User $seguido): void
    {
        $seguido->followers()->attach($seguidor->id);
    }

    protected function como(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    protected function ids($respuesta): array
    {
        return collect($respuesta->json('data'))->pluck('id')->all();
    }
}
