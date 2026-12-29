<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Carrera;
use App\Models\Comentario;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Universidad;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Conversación de ejemplo para DESARROLLO: personas ficticias con avatares 2D.
 * Nunca corre fuera de local/testing, para que en producción no aparezca actividad inventada.
 *
 *   php artisan db:seed --class=ForoFixturesSeeder
 *
 * Todas las cuentas usan la contraseña "campus2026". Las principales son lucia.menjivar (pregunta)
 * y diego.alvarenga (responde). Se puede correr varias veces: borra y recrea solo estas cuentas.
 */
class ForoFixturesSeeder extends Seeder
{
    private const PASSWORD = 'campus2026';

    /** usuario => [nombre, avatar (0-11), universidad, carrera, rol, bio, intereses, piezas] */
    private const PERSONAS = [
        'lucia_menjivar' => ['Lucía Menjívar', 7, 'Universidad de El Salvador', 'Ingeniería en Sistemas Informaticos', 'estudiante', 'Segundo año. Pregunto mucho y comparto lo que me funciona.', ['Cálculo I', 'Programación I', 'Física I'], ['libreta', 'calculadora']],
        'diego_alvarenga' => ['Diego Alvarenga', 0, 'Universidad de El Salvador', 'Ingeniería Civil', 'estudiante', 'Instructor de Cálculo los martes. Si te trabás, escribime.', ['Cálculo I', 'Estática', 'Música'], ['calculadora', 'libreta', 'carne']],
        'andrea_guardado' => ['Andrea Guardado', 1, 'Universidad Centroamericana José Simeón Cañas', 'Licenciatura en Economía', 'estudiante', 'Economía y café. Subo resúmenes cada domingo.', ['Microeconomía', 'Estadística'], ['libreta', 'taza']],
        'rodrigo_caceres' => ['Rodrigo Cáceres', 2, 'Universidad Don Bosco', 'Ingeniería Mecánica', 'egresado', null, ['Termodinámica'], []],
        'fatima_portillo' => ['Fátima Portillo', 3, 'Universidad de El Salvador', 'Arquitectura', 'estudiante', 'Maquetas, transporte público y listas para concentrarse.', ['Dibujo técnico', 'Música'], ['lapiz', 'vinilo']],
        'mafer_villalobos' => ['María Fernanda de los Ángeles Hernández Villalobos', 4, 'Universidad Centroamericana José Simeón Cañas', 'Licenciatura en Ciencias Jurídicas', 'estudiante', 'Derecho. Busco grupo para Romano II.', ['Derecho Romano'], ['libreta']],
        'kevin_ayala' => ['Kevin Ayala', null, 'Universidad de El Salvador', 'Ingeniería en Sistemas Informaticos', 'estudiante', null, ['Programación I'], []],
        'tercera_prueba' => ['Cuenta Sin Permiso', null, null, null, 'aspirante', null, [], []],
    ];

    /** @var array<string, User> */
    private array $u = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('ForoFixturesSeeder solo corre en local o testing: LaU no publica actividad inventada.');
        }

        $this->call([UniversidadSeeder::class, CarreraSeeder::class, CarreraUniversidadSeeder::class, ProductCategorySeeder::class]);
        foreach (['uploads', 'perfiles', 'files'] as $dir) {
            File::ensureDirectoryExists(public_path($dir));
        }

        $this->limpiar();
        $this->personas();
        $this->seguimientos();
        $this->hilos();
        $this->encuesta();
        $this->mensajes();
        $this->anuncio();

        $this->command?->info('Foro de ejemplo listo. Entrá con lucia.menjivar@ues.edu.sv / '.self::PASSWORD);
    }

    private function limpiar(): void
    {
        $ids = User::whereIn('username', array_keys(self::PERSONAS))->pluck('id');
        DB::table('ch_messages')->whereIn('from_id', $ids)->orWhereIn('to_id', $ids)->delete();
        DB::table('ch_favorites')->whereIn('user_id', $ids)->delete();
        // Por partes: MySQL no resuelve en un solo DELETE las cascadas cruzadas entre posts, respuestas y cuentas
        Comentario::whereIn('user_id', $ids)->orWhereIn('post_id', fn ($q) => $q->select('id')->from('posts')->whereIn('user_id', $ids))->update(['parent_id' => null]);
        Comentario::whereIn('user_id', $ids)->orWhereIn('post_id', fn ($q) => $q->select('id')->from('posts')->whereIn('user_id', $ids))->delete();
        Post::whereIn('user_id', $ids)->delete();
        User::whereIn('id', $ids)->delete();
    }

    private function personas(): void
    {
        foreach (self::PERSONAS as $username => [$name, $avatar, $universidad, $carrera, $role, $bio, $intereses, $piezas]) {
            $uni = $universidad ? Universidad::where('nombre', $universidad)->first() : null;
            $user = new User;
            $user->forceFill([
                'name' => $name,
                'username' => $username,
                'email' => str_replace('_', '.', $username).'@'.($uni?->dominio ?? 'example.com'),
                'password' => Hash::make(self::PASSWORD),
                'role' => $role,
                'universidad_id' => $uni?->id,
                'carrera_id' => $carrera ? Carrera::where('nombre', $carrera)->value('id') : null,
                'insignia' => $username === 'diego_alvarenga' ? 'Colaborador' : null,
                'created_at' => now()->subMonths(5),
            ]);
            if (Schema::hasColumn('users', 'bio')) {
                $user->forceFill([
                    'bio' => $bio,
                    'intereses' => $intereses,
                    'piezas' => $piezas,
                    'retrato' => $avatar === null ? null : ['modo' => 'avatar', 'x' => 0, 'y' => 0, 'escala' => 1, 'avatar' => $avatar],
                ]);
            }
            $user->save();
            $this->u[$username] = $user;
        }
    }

    private function seguimientos(): void
    {
        $pares = [
            ['lucia_menjivar', 'diego_alvarenga'], ['diego_alvarenga', 'lucia_menjivar'], ['lucia_menjivar', 'fatima_portillo'],
            ['fatima_portillo', 'lucia_menjivar'], ['kevin_ayala', 'diego_alvarenga'], ['andrea_guardado', 'diego_alvarenga'],
            ['mafer_villalobos', 'andrea_guardado'], ['lucia_menjivar', 'andrea_guardado'],
        ];
        foreach ($pares as [$seguidor, $seguido]) {
            $this->u[$seguido]->followers()->attach($this->u[$seguidor]->id);
        }
    }

    private function hilos(): void
    {
        File::copy(database_path('seeders/foro/adjuntos/cuaderno-ejercicio-4.webp'), public_path('uploads/foro-cuaderno.webp'));
        File::copy(database_path('seeders/foro/adjuntos/Guia-calculo-parcial-2.pdf'), public_path('files/1700000000_Guia-calculo-parcial-2.pdf'));

        $calculo = $this->post('lucia_menjivar', 38, [
            'tipo' => 'texto', 'materia' => 'Cálculo I',
            'titulo' => '¿Cómo plantearon el ejercicio 4 de Cálculo I?',
            'texto' => 'Es el del área bajo la curva de x² + 1 entre 1 y 3. Llego a la integral, pero al evaluar los límites me da negativo y en la guía sale positivo. ¿En qué paso me estoy equivocando?',
        ]);
        $respuesta = $this->comentario($calculo, 'diego_alvarenga', 26, 'Casi siempre es el orden de los límites. Evaluá primero arriba (3) y después restá abajo (1): (9 + 3) − (1/3 + 1) = 32/3. Si te da negativo, es que restaste al revés. Un truco para revisarlo: x² + 1 siempre está arriba del eje, así que el área tiene que salir positiva.');
        $gracias = $this->comentario($calculo, 'lucia_menjivar', 21, '¡Eso era! Estaba restando 3 − 1 con los valores cambiados. Gracias, ya me cuadró.', $respuesta);
        $this->comentario($calculo, 'diego_alvarenga', 19, 'Buenísimo. El 5 sale con la misma idea, solo que ahí la curva cruza el eje y tenés que partir la integral.', $gracias);
        $foto = $this->comentario($calculo, 'fatima_portillo', 14, 'Yo lo dibujé antes de integrar y me ayudó un montón. Subí la foto de mi cuaderno en otro hilo.');
        $this->comentario($calculo, 'kevin_ayala', 9, 'A mí me pasaba igual en el parcial pasado, dibujalo siempre.', $foto);
        $this->util($respuesta, ['fatima_portillo', 'kevin_ayala', 'andrea_guardado']);
        $this->util($foto, ['kevin_ayala']);
        $this->util($calculo, ['kevin_ayala']);
        $this->likes($calculo, ['diego_alvarenga', 'fatima_portillo']);

        $cuaderno = $this->post('fatima_portillo', 95, [
            'tipo' => 'imagen', 'materia' => 'Cálculo I', 'imagen' => 'foro-cuaderno.webp', 'imagen_mini' => 'foro-cuaderno.webp',
            'titulo' => 'Mi dibujo del ejercicio 4, por si les sirve', 'descripcion' => 'Primero la gráfica y después la integral. Así no se pierde el signo.',
        ]);
        $this->comentario($cuaderno, 'lucia_menjivar', 80, 'Qué orden, así sí se entiende.');
        $this->util($cuaderno, ['lucia_menjivar', 'diego_alvarenga', 'kevin_ayala', 'andrea_guardado']);

        $guia = $this->post('diego_alvarenga', 60 * 5, [
            'tipo' => 'archivo', 'materia' => 'Cálculo I', 'archivo' => '1700000000_Guia-calculo-parcial-2.pdf',
            'titulo' => 'Guía para el parcial 2 con ejercicios resueltos', 'descripcion' => 'Sustitución, por partes y área entre curvas. Si ven un error, avísenme y la corrijo.',
        ]);
        $this->comentario($guia, 'kevin_ayala', 60 * 4, '¿Incluye fracciones parciales?');
        $this->util($guia, ['lucia_menjivar', 'kevin_ayala', 'fatima_portillo', 'andrea_guardado', 'mafer_villalobos']);
        $this->likes($guia, ['lucia_menjivar', 'kevin_ayala']);

        $this->post('kevin_ayala', 52, [
            'tipo' => 'texto', 'materia' => 'Programación I',
            'titulo' => '¿Alguien entiende por qué mi ciclo while no termina?',
            'texto' => 'Estoy leyendo números hasta que el usuario escriba 0, pero sigue pidiendo aunque ponga 0. Lo leo antes del while y adentro solo sumo.',
        ]);

        $micro = $this->post('andrea_guardado', 60 * 8, [
            'tipo' => 'texto', 'materia' => 'Microeconomía',
            'titulo' => 'Resumen de elasticidad en cinco líneas',
            'texto' => "1) Mide cuánto cambia la cantidad cuando cambia el precio.\n2) Mayor que 1: elástica.\n3) Menor que 1: inelástica.\n4) Bienes con sustitutos tienden a ser elásticos.\n5) A largo plazo casi todo se vuelve más elástico.",
        ]);
        $this->util($micro, ['mafer_villalobos']);

        $this->post('mafer_villalobos', 60 * 11, [
            'tipo' => 'texto', 'materia' => 'Derecho Romano',
            'texto' => '¿Quién se apunta a un grupo de estudio para Romano II? Puedo martes y jueves después de las 4 en la biblioteca.',
        ]);

        $musica = $this->post('fatima_portillo', 60 * 20, [
            'tipo' => 'musica', 'music_source' => 'itunes', 'itunes_track_id' => '900000001',
            'itunes_track_name' => 'Entrega final', 'itunes_artist_name' => 'Lista de ejemplo', 'itunes_collection_name' => 'Para maquetar de madrugada',
            'descripcion' => 'Lo que suena mientras termino la maqueta.',
        ]);
        $this->likes($musica, ['lucia_menjivar']);

        $bus = $this->post('rodrigo_caceres', 60 * 26, [
            'tipo' => 'texto', 'materia' => 'Termodinámica',
            'titulo' => 'Lo que me hubiera gustado saber antes de llevar Termo',
            'texto' => 'No memoricen tablas: aprendan a interpolar rápido. Hagan todos los problemas del capítulo 4, el parcial sale de ahí. Y lleven calculadora con la que ya practicaron.',
        ]);
        $this->comentario($bus, 'diego_alvarenga', 60 * 25, 'Confirmo lo de interpolar, me salvó.');
        $this->util($bus, ['diego_alvarenga', 'lucia_menjivar']);

        $soloSeguidores = $this->post('andrea_guardado', 60 * 3, [
            'tipo' => 'texto', 'visibility' => 'followers',
            'texto' => 'Solo para quienes me siguen: mañana paso mis apuntes de Estadística antes de las 7.',
        ]);
        $this->comentario($soloSeguidores, 'lucia_menjivar', 60 * 2, '¡Yo quiero! Te escribo.');

        // Volumen para probar paginación, sin copiar el mismo texto.
        $temas = [['Física I', 'vectores'], ['Estadística', 'probabilidad condicional'], ['Química', 'balanceo redox'], ['Estática', 'momentos'], ['Inglés III', 'reported speech'], ['Programación I', 'arreglos'], ['Contabilidad I', 'partida doble'], ['Dibujo técnico', 'escalas']];
        $autores = ['kevin_ayala', 'andrea_guardado', 'rodrigo_caceres', 'fatima_portillo', 'mafer_villalobos', 'diego_alvarenga'];
        for ($i = 0; $i < 32; $i++) {
            [$materia, $tema] = $temas[$i % count($temas)];
            $pregunta = $i % 3 !== 0;
            $this->post($autores[$i % count($autores)], 60 * 30 + $i * 190, [
                'tipo' => 'texto', 'materia' => $materia,
                'titulo' => $pregunta ? "¿Cómo repasan {$tema} para el parcial?" : "Mis notas de {$tema}",
                'texto' => $pregunta ? "Tengo la guía {$i} de {$materia} y me cuesta arrancar. ¿Por dónde empezarían?" : "Ordené lo de {$tema} de la semana ".($i + 1).'. Si algo no cuadra, díganme.',
            ]);
        }
    }

    private function encuesta(): void
    {
        $poll = Poll::create(['user_id' => $this->u['mafer_villalobos']->id, 'question' => '¿Qué día les queda mejor para el grupo de Romano II?', 'visibility' => 'public', 'expires_at' => now()->addDays(2)]);
        $poll->forceFill(['created_at' => now()->subHours(6)])->save();
        foreach (['Martes', 'Jueves', 'Sábado en la mañana'] as $texto) {
            $opcion = $poll->options()->create(['text' => $texto]);
            if ($texto === 'Jueves') {
                foreach (['andrea_guardado', 'kevin_ayala'] as $votante) {
                    DB::table('poll_votes')->insert(['poll_id' => $poll->id, 'option_id' => $opcion->id, 'user_id' => $this->u[$votante]->id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    private function mensajes(): void
    {
        $hilo = [
            ['fatima_portillo', 'lucia_menjivar', 60 * 27, 'Hola, ¿vas a ir a la asesoría de las 3?', 1],
            ['lucia_menjivar', 'fatima_portillo', 60 * 27 - 4, 'Sí, llego como a las 2:50.', 1],
            ['fatima_portillo', 'lucia_menjivar', 47, 'Te guardé lugar en la segunda fila.', 0],
            ['andrea_guardado', 'lucia_menjivar', 60 * 2, 'Te paso los apuntes mañana temprano.', 0],
        ];
        for ($i = 60; $i > 0; $i--) {
            $par = $i % 2 ? ['kevin_ayala', 'lucia_menjivar'] : ['lucia_menjivar', 'kevin_ayala'];
            $hilo[] = [...$par, 60 * 24 * 3 + $i * 6, $i % 2 ? 'Avance '.(61 - $i).' del proyecto: ya compila.' : 'Va, reviso el avance '.(60 - $i).' y te digo.', 1];
        }
        foreach ($hilo as [$de, $para, $minutos, $texto, $visto]) {
            $fecha = now()->subMinutes($minutos);
            DB::table('ch_messages')->insert(['id' => (string) Str::uuid(), 'from_id' => $this->u[$de]->id, 'to_id' => $this->u[$para]->id, 'body' => $texto, 'seen' => $visto, 'created_at' => $fecha, 'updated_at' => $fecha]);
        }
    }

    private function anuncio(): void
    {
        Banner::updateOrCreate(['title' => 'Feria de proyectos este jueves'], [
            'content' => 'De 9 a 3 en la plaza central, con proyectos y emprendimientos de estudiantes. Date una vuelta antes por el Marketplace para ver qué van a llevar.',
            'type' => Banner::TYPE_INFO, 'action_text' => 'Ver el Marketplace', 'action_url' => '/tabs/marketplace', 'is_active' => true,
        ]);
    }

    private function post(string $autor, int $haceMinutos, array $datos): Post
    {
        $fecha = now()->subMinutes($haceMinutos);
        if (Schema::hasColumn('posts', 'es_pregunta')) {
            $datos['es_pregunta'] = str_contains(($datos['titulo'] ?? '').($datos['texto'] ?? ''), '?');
        } else {
            unset($datos['materia']);
        }
        $post = new Post;
        $post->timestamps = false;
        $post->forceFill(['visibility' => 'public', ...$datos, 'user_id' => $this->u[$autor]->id, 'created_at' => $fecha, 'updated_at' => $fecha])->save();

        return $post;
    }

    private function comentario(Post $post, string $autor, int $haceMinutos, string $texto, ?Comentario $padre = null): Comentario
    {
        $fecha = now()->subMinutes($haceMinutos);
        // Antes de la migración del foro la columna era varchar(255)
        $texto = Schema::hasTable('utilidades') ? $texto : Str::limit($texto, 250);
        $comentario = new Comentario;
        $comentario->timestamps = false;
        $comentario->forceFill(['user_id' => $this->u[$autor]->id, 'post_id' => $post->id, 'comentario' => $texto, 'parent_id' => $padre?->id, 'depth' => $padre ? $padre->depth + 1 : 0, 'reply_count' => 0, 'created_at' => $fecha, 'updated_at' => $fecha])->save();
        $padre?->increment('reply_count');

        return $comentario;
    }

    private function util(Post|Comentario $contenido, array $usuarios): void
    {
        if (! Schema::hasTable('utilidades')) {
            return;
        }
        $columna = $contenido instanceof Post ? 'post_id' : 'comentario_id';
        foreach ($usuarios as $i => $usuario) {
            $fecha = Carbon::parse($contenido->created_at)->addMinutes(3 + $i);
            DB::table('utilidades')->insert(['user_id' => $this->u[$usuario]->id, $columna => $contenido->id, 'created_at' => $fecha, 'updated_at' => $fecha]);
        }
    }

    private function likes(Post $post, array $usuarios): void
    {
        foreach ($usuarios as $usuario) {
            DB::table('likes')->insert(['user_id' => $this->u[$usuario]->id, 'post_id' => $post->id, 'created_at' => $post->created_at, 'updated_at' => $post->created_at]);
        }
    }
}
