<?php

return [
    'tope' => 8, // lugares por mesa
    'cuenta_regresiva' => 5, // segundos entre que alguien arranca y todos empiezan
    'ausente_segundos' => 150, // sin señales por este tiempo, su lugar se ve vacío
    'libera_minutos' => 30, // y pasado este, el lugar se libera
    'invitaciones_por_vez' => 8,
    // Lo que se puede mandar en la mesa. Lista cerrada: no hay texto libre que moderar.
    'gestos' => ['cafe', 'aplauso', 'fuerza', 'corazon', 'pupusa', 'risa'],
    'frases' => ['dale', 'yacasi', 'vuelvo', 'metrabe', 'termine', 'shh'],
];
