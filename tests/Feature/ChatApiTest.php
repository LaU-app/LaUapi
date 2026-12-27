<?php

namespace Tests\Feature;

use App\Models\ChMessage;
use App\Models\User;
use Chatify\Facades\ChatifyMessenger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\ForoFixtures;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use ForoFixtures, RefreshDatabase;

    private function mensaje(User $de, User $para, string $texto, int $haceMinutos, int $visto = 0): string
    {
        $id = (string) Str::uuid();
        $fecha = now()->startOfSecond()->subMinutes($haceMinutos);
        DB::table('ch_messages')->insert(['id' => $id, 'from_id' => $de->id, 'to_id' => $para->id, 'body' => $texto, 'seen' => $visto, 'created_at' => $fecha, 'updated_at' => $fecha]);

        return $id;
    }

    public function test_una_tercera_cuenta_no_lee_el_hilo_ni_se_suscribe_al_canal(): void
    {
        config(['chatify.pusher.key' => 'k', 'chatify.pusher.secret' => 's', 'chatify.pusher.app_id' => '1']);
        [$ana, $beto, $tercera] = [$this->persona('ana'), $this->persona('beto'), $this->persona('tercera')];
        $id = $this->mensaje($ana, $beto, 'privado', 5);

        $this->como($tercera);
        $this->postJson('/api/chat/messages', ['id' => $ana->id])->assertOk()->assertExactJson([]);
        $this->postJson('/api/chat/messages', ['id' => $beto->id, 'limit' => 10])->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/chat/messages', ['id' => $beto->id, 'limit' => 10, 'before' => $id])->assertNotFound();
        $this->postJson('/api/chat/send', ['id' => $beto->id, 'message' => 'hola', 'client_id' => $id])->assertStatus(409);
        $this->postJson('/api/chat/auth', ['channel_name' => "private-chatify.{$ana->id}", 'socket_id' => '1.1'])->assertForbidden();
        $this->postJson('/api/chat/auth', ['channel_name' => "private-chatify.{$tercera->id}", 'socket_id' => '1.1'])->assertOk();
        $this->assertSame('privado', ChMessage::find($id)->body);
    }

    public function test_el_reintento_no_duplica_y_avisa_una_vez_con_el_mismo_id(): void
    {
        [$ana, $beto] = [$this->persona('ana'), $this->persona('beto')];
        $id = (string) Str::uuid();
        ChatifyMessenger::shouldReceive('push')->once()->withArgs(fn ($canal, $evento, $datos) => $canal === "private-chatify.{$beto->id}" && $evento === 'messaging' && $datos['id'] === $id);
        $this->como($ana);
        $this->postJson('/api/chat/send', ['id' => $beto->id, 'message' => 'hola', 'client_id' => $id])->assertOk()->assertJsonPath('id', $id);
        $this->postJson('/api/chat/send', ['id' => $beto->id, 'message' => 'hola', 'client_id' => $id])->assertOk()->assertJsonPath('id', $id);
        $this->assertDatabaseCount('ch_messages', 1);
    }

    public function test_si_el_tiempo_real_falla_el_mensaje_queda_enviado(): void
    {
        [$ana, $beto] = [$this->persona('ana'), $this->persona('beto')];
        ChatifyMessenger::shouldReceive('push')->andThrow(new \RuntimeException('sin conexión'));
        $this->como($ana)->postJson('/api/chat/send', ['id' => $beto->id, 'message' => 'hola'])->assertOk();
        $this->postJson('/api/chat/send', ['id' => $ana->id, 'message' => 'a mí'])->assertStatus(422);
        $this->postJson('/api/chat/send', ['id' => $beto->id])->assertStatus(422);
        $this->assertDatabaseCount('ch_messages', 1);
    }

    public function test_pagina_hacia_atras_sin_saltos_con_fechas_empatadas(): void
    {
        [$ana, $beto] = [$this->persona('ana'), $this->persona('beto')];
        foreach (range(1, 25) as $i) {
            $this->mensaje($i % 2 ? $ana : $beto, $i % 2 ? $beto : $ana, "m{$i}", intdiv($i, 5));
        }
        $this->como($ana);
        $todos = collect($this->postJson('/api/chat/messages', ['id' => $beto->id])->json())->pluck('id')->all();
        $vistos = [];
        $antes = null;
        do {
            $r = $this->postJson('/api/chat/messages', array_filter(['id' => $beto->id, 'limit' => 10, 'before' => $antes]))->assertOk();
            $vistos = [...collect($r->json('data'))->pluck('id')->all(), ...$vistos];
            $antes = $r->json('data.0.id');
            $this->mensaje($beto, $ana, 'nuevo', 0);
        } while ($r->json('has_more'));
        $this->assertCount(25, $todos);
        $this->assertSame($todos, $vistos);
    }

    public function test_la_bandeja_no_crece_en_consultas_con_las_cuentas_registradas(): void
    {
        $ana = $this->persona('ana');
        foreach (range(1, 12) as $i) {
            $otra = $this->persona("c{$i}");
            if ($i <= 6) {
                $this->mensaje($otra, $ana, "viejo {$i}", 100 + $i, 1);
                $this->mensaje($otra, $ana, "último {$i}", $i);
            }
        }
        $this->como($ana);
        DB::enableQueryLog();
        $r = $this->getJson('/api/chat/contacts')->assertOk()->assertJsonCount(6);
        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
        $r->assertJsonPath('0.last_message', 'último 1')->assertJsonPath('0.unread_count', 1)->assertJsonPath('5.last_message', 'último 6');
        $this->assertStringNotContainsString('@', collect($r->json())->pluck('name')->implode(''));
    }
}
