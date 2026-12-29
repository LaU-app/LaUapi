<?php

/*
 | Feed del foro. "Para vos" es una HEURÍSTICA explicable, no un modelo de aprendizaje automático:
 | suma señales explícitas con los pesos de abajo. Para cambiar de estrategia, implementá
 | App\Services\Foro\Feed\EstrategiaFeed y cambiá la clase aquí.
 */
return [
    'estrategia' => App\Services\Foro\Feed\ParaVosHeuristica::class,

    'por_pagina' => 15,
    'minutos_instantanea' => 30, // cuánto se conserva el orden para que las páginas no salten

    'para_vos' => [
        'dias' => 60,
        'candidatos' => 400,
        'pesos' => ['afinidad' => 0.40, 'actualidad' => 0.25, 'utilidad' => 0.20, 'vinculo' => 0.15],
        'vida_media_horas' => 36,   // la actualidad cae a la mitad cada 36 h
        'muestra_minima' => 5,      // suavizado: utilidad = marcas / (marcas + lo habitual en el foro, mínimo 5)
        'penalizacion_autor' => 0.18,
        'cada_cuantos_pregunta' => 4, // 1 de cada 4 lugares para preguntas nuevas sin respuesta
        'horas_pregunta_nueva' => 96,
    ],

    'portada' => [
        'ventanas' => ['hoy' => 48, 'semana' => 24 * 7, 'mes' => 24 * 30], // horas; se usa la primera con conversación
        'minimo_personas' => 2,     // sin contar a quien publicó
        'vida_media_horas' => 18,
        'peso_repetida' => 0.05,    // cada persona vale 1; sus acciones repetidas suman esto, hasta el tope
        'repetidas_max' => 4,
        'candidatos' => 200,        // hilos con más gente que se puntúan en cada ventana
        'voces' => 4,
        'personas' => 5,
        'anuncios' => 3,
        'dias_cancion' => 14,
    ],

    'comentario_max' => 2000,
    'recuperacion_minutos' => 15,
];
