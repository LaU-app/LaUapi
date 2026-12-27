<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** La raíz del backend lleva al acceso del panel: la app vive en su propio dominio. */
    public function test_la_raiz_lleva_al_acceso_del_panel(): void
    {
        $this->get('/')->assertRedirect(route('su.us.laulogin'));
    }
}
