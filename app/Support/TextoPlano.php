<?php

namespace App\Support;

/** Texto corto escrito por una persona: una línea, sin etiquetas HTML ni caracteres invisibles. */
final class TextoPlano
{
    public static function limpiar(string $texto): string
    {
        $texto = mb_substr($texto, 0, 400);
        do { // hasta que no cambie: quitar "<b>" de "<<b>b>" no puede armar otra etiqueta
            $antes = $texto;
            $texto = preg_replace('~<[/!?a-z][^>]*>~iu', '', $texto) ?? '';
        } while ($texto !== $antes);
        // Una etiqueta sin cerrar pierde el "<". strip_tags no sirve: se comería todo lo que sigue a un «<3».
        $texto = preg_replace('~<+(?=[/!?a-z])~iu', '', $texto) ?? '';
        // Saltos, controles, invisibles y marcas que invierten el texto (el U+200D se queda: une emojis)
        $texto = preg_replace('/[\p{Cc}\p{Zl}\p{Zp}\x{200B}\x{2060}\x{FEFF}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $texto) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
    }
}
