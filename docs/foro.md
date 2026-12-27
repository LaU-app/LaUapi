# Foro: contratos, «Me sirve» y «Para vos»

## Qué había antes

Se buscó un motor de recomendación o una señal de utilidad en todas las ramas (`git log --all -S`), jobs, eventos,
migraciones, servicios configurados y en las copias `LaU-octubre*` y `Marketplace-LaU`. No existía ninguno para el foro:

| Pista | Qué es en realidad |
|---|---|
| `Api/PostController@index` | `latest()` + `paginate(20)` en todas las ramas |
| `Api/LikeController@toggle` | `POST /posts/{post}/like`, alterna; no influye en el orden |
| `StudyPreference` | minutos de Pomodoro y visibilidad del ranking de estudio |
| `SmartShoppingService`, `ShoppingAgent`, `JevClient` | búsqueda del Marketplace, no lee el foro |

Por eso «Me sirve» es nuevo e independiente. Los likes históricos no se convierten en utilidad y su ruta sigue igual.

## «Me sirve»

| Ruta | Efecto |
|---|---|
| `PUT /api/posts/{post}/utilidad` · `PUT /api/comments/{comentario}/utilidad` | marca |
| `DELETE` en las mismas rutas | quita |

Responden `{success, data: {marcada, utilidades_count}}`. Son idempotentes: repetirlas deja el mismo estado. La unicidad la
garantiza la tabla `utilidades` (`unique(user_id, post_id)` y `unique(user_id, comentario_id)`). No se puede marcar lo propio
(422) ni lo que no se puede ver (404). La primera marca avisa a quien escribió (`type: utilidad`); quitar y volver a marcar no repite el aviso.

## Feed

`GET /api/feed?orden=para_vos|recientes&filtro=preguntas|sin_respuesta|recursos|siguiendo&materia=&cursor=`

- `meta.siguiente` es un cursor opaco; `meta.estrategia` dice qué se usó y `meta.razon` por qué (`sin_historial` o `respaldo`).
- **Recientes**: cursor por `(created_at, id)`. Publicar o borrar no repite ni salta hilos.
- **Para vos**: el orden se guarda 30 minutos y las páginas lo recorren. Si venció, `meta.vencido = true`.
- `GET /api/feed/novedades?desde=<meta.marca>` solo cuenta hilos nuevos. `GET /api/foro/contexto` alimenta la columna lateral.

### «Para vos» es una heurística, no aprendizaje automático

`App\Services\Foro\Feed\ParaVosHeuristica`, con los pesos en `config/foro.php`:

    puntaje = 0,40·afinidad + 0,25·actualidad + 0,20·utilidad + 0,15·vínculo

- **Afinidad**: materias elegidas en el perfil, y materias donde la persona marcó «Me sirve» o guardó.
- **Actualidad**: cae a la mitad cada 36 h.
- **Utilidad**: `marcas / (marcas + lo habitual en el foro, mínimo 5)`. Una sola marca pesa poco.
- **Vínculo**: si sigue a quien publica. Lo propio solo sube cuando alguien respondió.
- Después se separan autores repetidos y 1 de cada 4 lugares queda para preguntas de menos de 96 h sin respuesta.

El filtro de visibilidad (`Post::scopeVisiblePara`) se aplica antes de puntuar y otra vez al armar cada página. Los mensajes
privados nunca son señal. Cada `motivo` corresponde a algo que la persona puede comprobar. No se midió si mejora la lectura:
haría falta evaluarla con uso real. Para cambiarla, implementá `EstrategiaFeed` y apuntá `config('foro.estrategia')` a la clase.

## Portada

`GET /api/foro/portada` (con sesión) → `{success, data: [slides], cancion, meta: {marca}}`. `marca` cambia si cambia algo de lo que se muestra.

- **`clase: hilo`** (una como mucho): `hilo` igual que en `/feed`, `voces` (hasta 4), `personas` (hasta 5, las más recientes primero),
  `conteos {personas, respuestas, sirvio}` de la ventana y `ventana` (`hoy` 48 h, `semana` 7 días, `mes` 30 días: la primera donde haya algo).
- **`clase: anuncio`** (hasta 3): `banners` vigentes para todos o para el campus de la persona. Los no vistos van antes de la conversación y
  los vistos después. Se marcan con `POST /api/banners/{banner}/view`, como siempre.
- `cancion`: lo último con carátula que compartió otra persona en 14 días, o `null`.

Gana la conversación con más gente distinta, no la que más mensajes tiene. Cuentan respuestas, «Me sirve» y likes; quien publicó no cuenta y hacen
falta 2 personas:

    puntaje = Σ por persona (1 + 0,05 · acciones repetidas, máximo 4) · 0,5^(horas desde su última acción / 18)

Los números están en `config('foro.portada')`. Solo entran hilos que la persona puede ver y los mensajes privados nunca son señal.

## Avatar por rasgos

`PUT /api/perfil/retrato/avatar` acepta `{avatar: 0–11, rasgos?: {...}}`. Claves: `pelo`, `colorPelo`, `piel`, `ojos`, `mirada`, `cejas`, `nariz`, `boca`, `mejillas`,
`barba`, `pecas`, `lentes`, `aretes`, `adorno`, `ropa`, `colorRopa`, `fondo`, `extra`. Cada valor cumple `^(#[0-9a-f]{6}|[a-z0-9]{1,16})$`; una clave
desconocida responde 422, porque todo termina en un SVG. `rasgos` reemplaza al anterior completo. Si no viene, se conserva mientras `avatar` sea el mismo.
Subir una foto recuerda `avatar` y `rasgos`.

## Rincón del perfil

`PUT /api/perfil/rincon` guarda el de quien tiene la sesión y devuelve la ficha:

    {"tapa": "cielo", "objetos": [{"id": "o1", "tipo": "sticker|propio|giphy|texto", "valor": "cafe", "x": 0–100, "y": 0–100, "giro": -180–180, "escala": 0.5–2.2, "estilo": "globo"}]}

Hasta 12 objetos con `id` distinto; `estilo` es opcional. `tapa`, `id` y `estilo` usan `[a-z0-9_-]` (24); un sticker, `[a-z0-9]` (20). Los textos
quedan en una línea, sin etiquetas HTML y con 1 a 28 caracteres. Un `propio` tiene que ser de quien guarda y un `giphy`, haber salido de nuestra lista;
al leer, los dos traen `url`, que no se guarda. `rincon` es `null` si nunca se editó: la app arma uno a partir de `piezas`.

## Stickers

- `GET /api/stickers`: `{mios: [{valor, url}], tope: 30, mas_usados: [{valor, personas}], giphy: bool}`. `mas_usados` cuenta personas que lo tienen
  puesto ahora en su perfil (caché de 10 minutos); si nadie decoró, viene vacío.
- `POST /api/stickers` (`imagen`: PNG o WebP, 48 a 1200 px, 4 MB): se vuelve a codificar en WebP de hasta 480 px, sin metadatos. 20 por minuto.
- `DELETE /api/stickers/{valor}`: solo el propio; también sale del rincón.
- `GET /api/stickers/giphy?q=`: tendencia o búsqueda en GIPHY, clasificación G. Sin `GIPHY_API_KEY` responde vacío y la app no muestra la pestaña.
  La clave no sale del servidor.

## Otros contratos nuevos

| Ruta | Uso |
|---|---|
| `PUT/DELETE /api/posts/{post}/guardado`, `GET /api/guardados` | guardados, privados |
| `GET /api/perfil/{usuario\|me}`, `/hilos`, `/respuestas` | ficha y aportes según visibilidad |
| `PATCH /api/perfil` | bio, intereses, piezas y privacidad |
| `POST /api/perfil/retrato`, `DELETE /api/perfil/retrato/recorte` | foto original, recorte con alfa y deshacer |
| `PUT /api/perfil/retrato/avatar` | usa un avatar 2D y deja de publicar la foto; la original se conserva |
| `POST /api/auth/recuperar`, `POST /api/auth/restablecer` | código por correo (15 min, 5 intentos) |
| `POST /api/chat/messages` con `limit` y `before` | página hacia atrás `{data, has_more}`; sin `limit`, el arreglo de siempre |

Reintentos seguros: `client_uuid` en posts, encuestas y respuestas, y `client_id` en `/chat/send` devuelven lo ya guardado.

## Cambios de comportamiento en rutas existentes

- `PUT /user/edit` solo edita la cuenta del token. Antes aceptaba el `id` de cualquiera.
- `POST /posts` guarda la audiencia (`visibility`, o `visibilidad` de versiones anteriores). Antes todo salía público.
- `/posts`, `/posts/{id}`, comentarios, likes y perfiles respetan «solo seguidores» y ya no incluyen correos ajenos.
- Las respuestas admiten 2000 caracteres. La columna era `varchar(255)` y las largas fallaban con error 500.
- `DELETE /notifications/clear-read` funciona (la capturaba `/notifications/{notification}`).
- Quien se registra como aspirante puede no tener carrera; estudiantes y egresados necesitan universidad.

## Migraciones

`2026_12_26_000001` a `000006`. Se revierten con `php artisan migrate:rollback --step=6`. Eso borra marcas, guardados y datos de
la ficha, incluido el rincón. La `000006` solo agrega índices por fecha para la portada. `comentarios.comentario` se queda como `text` a propósito, para no cortar respuestas largas.
Toda respuesta con `imagen_url` de una persona lleva también `retrato` (`modo`, `x`, `y`, `escala` y, si eligió uno, `avatar` y `rasgos`). Incluye comentarios, «Me gusta»,
seguidores, acceso, ranking de estudio y tienda. Sin él, la app no puede repetir el encuadre que esa persona guardó.

Producción: migrá antes de publicar el código nuevo, porque las consultas ya piden `users.retrato`.

## Desarrollo

    php artisan migrate
    php artisan db:seed --class=ForoFixturesSeeder   # solo local/testing; se niega en producción
    node scripts/dev/pusher-local.mjs                # tiempo real sin credenciales de Pusher
    php artisan test
