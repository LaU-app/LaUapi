# Mesas de estudio

Estudiar con amigos en tiempo real. Todas las rutas piden sesión y cuelgan de `/api/mesas`. Cada respuesta trae `server_now`.

## Ideas que sostienen el resto

- **El reloj no corre en el servidor.** La mesa guarda `empezo_en` y el ritmo; la fase es una cuenta pura (`RelojDeMesa`). La app hace la misma
  (`src/utils/mesa/reloj.ts`) y las dos se prueban con los mismos casos: `tests/Fixtures/reloj-mesa.json` aquí y `tests/unit/fixtures/reloj-mesa.json`
  en LaU. Si cambia una, cambian las tres cosas.
- **El tiempo es de cada persona.** `POST /pomodoro/start` acepta `mesa`: crea la sesión de siempre con `mesa_id` y `ends_at`, el fin común. Suma a su
  racha, meta, ranking y tareas. Quien llega con menos del 90 % del bloque por delante suma lo estudiado, pero no cuenta un bloque completo.
- **Estar en enfoque no es estar conectado.** Con el teléfono bloqueado no hay latidos, pero hasta `enfocado_hasta` la persona sigue en su bloque.
- **El código es la invitación.** 6 caracteres sin vocales ni parecidos. Quien lo tiene puede sentarse; `visible` solo decide si la ven sus amistades.
- **Amistad** es seguirse mutuamente (`Amistades`). Solo a ellas se puede invitar.

## Rutas

| Ruta | Quién | Qué hace |
|---|---|---|
| `GET /` | | `{mia, amigos}`: tu mesa y las visibles donde hay alguna amistad |
| `POST /` | | abre: `nombre` (2–40), `enfoque_min` 5–120, `corto_min` 1–30, `largo_min` 1–60, `ciclos` 1–12, `visible` |
| `GET /{codigo}` | con el código | cómo está la mesa |
| `POST /{codigo}/sentarse` | con el código | `tema?` (40). 422 si está llena (8), 410 si ya se cerró. Se está en una mesa a la vez |
| `POST /{codigo}/levantarse` | sentada | si era de quien la abrió, pasa a quien llegó primero; vacía, se cierra |
| `POST /{codigo}/arrancar`, `/detener`, `PATCH /{codigo}` | anfitrión | arranca en 5 s para todos; el ritmo solo cambia detenida (409) |
| `POST /{codigo}/pausa`, `/latido` | sentada | `pausa: bool`; señal de vida cada minuto |
| `POST /{codigo}/gesto` | sentada | `tipo` de la lista de `config/mesas.php`, `para?`. No se guarda. No hay texto libre que moderar |
| `GET /{codigo}/amigos`, `POST /{codigo}/invitar` | sentada | `personas: [ids]`, hasta 8. Aviso de tipo `mesa` y push; volver a invitar lo renueva |

A los 150 s sin latido el lugar se ve vacío; a los 30 min se libera, salvo que tenga un bloque corriendo.

## Tiempo real

Canal `private-mesa.{codigo}`; lo firma `/realtime/auth` solo a quien está sentado.

- `mesa.cambio`: `{mesa, motivo, quien}` con la mesa completa. `motivo`: `llego`, `se_fue`, `arranco`, `detuvo`, `ajuste`, `estado`, `bloque`.
  `hecha_en` ordena las fotos: vale la más nueva. Una mesa llena entra en los 10 KB de Pusher (hay una prueba).
- `mesa.gesto`: `{de, para, tipo}`.

Quien emite es `App\Contracts\CanalDeMesa`; hoy, `CanalPusher`. En las pruebas se cambia por uno que anota.
