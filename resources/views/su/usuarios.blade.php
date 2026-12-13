@extends('layouts.app-su')

@section('title', 'Perfiles')

@section('view-contenido')
    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER (buscador + total) ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center flex-1 min-w-0">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-3">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <div
                    class="flex items-center gap-3 bg-white dark:bg-gray-800 px-4 h-[50px] rounded-full w-full max-w-[380px]">
                    <i class="fas fa-search text-slate-500 dark:text-gray-400"></i>
                    <input type="text" id="search-input" data-url="{{ route('su.user.buscar') }}"
                        placeholder="Buscar por nombre o correo..."
                        class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                </div>
            </div>
            <span
                class="hidden md:inline-block px-4 py-2 text-xs font-semibold text-white rounded-full btn-g whitespace-nowrap">Total:
                {{ $totalUsers }}</span>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            <div class="pt-1">
                <h1 class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                    Directorio de Usuarios</h1>
                <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2">Todos los estudiantes de Lau, su actividad y
                    su estado.</p>
            </div>

            {{-- Filtros --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mt-6 mb-4">
                <div id="filter-group" class="inline-flex p-1.5 bg-white dark:bg-gray-800 rounded-full">
                    <button type="button" data-filter="all" onclick="setFilter('all')"
                        class="filter-pill px-4 py-1.5 text-sm font-medium rounded-full btn-g text-white transition">Todos</button>
                    <button type="button" data-filter="activos" onclick="setFilter('activos')"
                        class="filter-pill px-4 py-1.5 text-sm font-medium rounded-full text-slate-600 dark:text-gray-300 transition">Activos</button>
                    <button type="button" data-filter="reportados" onclick="setFilter('reportados')"
                        class="filter-pill px-4 py-1.5 text-sm font-medium rounded-full text-slate-600 dark:text-gray-300 transition">Reportados</button>
                </div>
                <p class="text-sm text-slate-500 dark:text-gray-400"><span id="visible-count"
                        class="font-semibold text-slate-800 dark:text-gray-100">0</span> usuarios</p>
            </div>

            {{-- Rejilla de tarjetas (la búsqueda AJAX reemplaza este contenedor) --}}
            <div id="users-list-container"
                class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4 transition-opacity">
                @include('components.listar-perfiles-su', ['users' => $users])
            </div>
        </main>
    </div>

    {{-- ===== PANEL LATERAL DE PERFIL ===== --}}
    <div id="profile-backdrop"
        class="fixed inset-0 z-[44] bg-gray-900/60 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-300"
        onclick="closeProfile()"></div>

    <aside id="profile-drawer"
        class="fixed top-3 bottom-3 right-3 z-[45] w-[calc(100%-1.5rem)] sm:w-[440px] bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl translate-x-[115%] transition-transform duration-300 flex flex-col overflow-hidden">

        <button type="button" onclick="closeProfile()" title="Cerrar"
            class="absolute z-10 flex items-center justify-center w-11 h-11 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
            <i class="fas fa-times"></i>
        </button>

        @foreach ($users as $user)
            @php
                $reportes = $user->reportes_recibidos_count ?? 0;
                $avatar = $user->imagen
                    ? asset('perfiles/' . $user->imagen)
                    : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&size=128&background=random';
                $verificado = $user->insignias->contains('slug', 'verificado');
            @endphp

            <div id="detail-{{ $user->id }}" class="user-detail hidden flex-col h-full min-h-0">

                {{-- Cuerpo con scroll --}}
                <div class="profile-body flex-1 min-h-0 overflow-y-auto custom-scrollbar px-6 pt-8 pb-4 fade-in">

                    {{-- Cabecera --}}
                    <div class="text-center">
                        <img src="{{ $avatar }}" alt="{{ $user->name }}"
                            class="object-cover w-24 h-24 mx-auto rounded-full ring-4 ring-indigo-50 dark:ring-gray-700">
                        <h2 class="mt-3 text-2xl font-medium text-slate-900 dark:text-white">
                            {{ $user->name }}
                            @if ($verificado)
                                <i title="Estudiante Verificado"
                                    class="text-xl align-middle bx bxs-badge-check text-app-mid dark:text-app-light"></i>
                            @endif
                        </h2>
                        <p class="font-medium text-app-mid dark:text-app-light">{{ '@' . $user->username }}</p>

                        <div
                            class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 mt-2 text-xs text-slate-500 dark:text-gray-400">
                            <span class="flex items-center gap-1.5"><i
                                    class="fas fa-university"></i>{{ $user->universidad?->nombre ?? 'No registrada' }}</span>
                            <span class="flex items-center gap-1.5">
                                <i class="inline-block w-2 h-2 rounded-full {{ $reportes > 0 ? 'bg-red-500' : 'bg-green-500' }}"></i>
                                {{ $reportes > 0 ? 'Reportado' : 'Activo' }}
                            </span>
                        </div>
                    </div>

                    {{-- Métricas --}}
                    <div class="grid grid-cols-3 gap-3 mt-6">
                        <div class="py-3 text-center bg-slate-50 dark:bg-gray-800/60 rounded-2xl">
                            <span
                                class="block text-xl font-semibold text-slate-900 dark:text-white">{{ $user->posts_count ?? 0 }}</span>
                            <span class="text-xs text-slate-500 dark:text-gray-400">Posts</span>
                        </div>
                        <div class="py-3 text-center bg-slate-50 dark:bg-gray-800/60 rounded-2xl">
                            <span
                                class="block text-xl font-semibold text-slate-900 dark:text-white">{{ $user->followers_count ?? 0 }}</span>
                            <span class="text-xs text-slate-500 dark:text-gray-400">Seguidores</span>
                        </div>
                        <div
                            class="py-3 text-center rounded-2xl {{ $reportes > 0 ? 'bg-red-100 dark:bg-red-900/30' : 'bg-slate-50 dark:bg-gray-800/60' }}">
                            <span
                                class="block text-xl font-semibold {{ $reportes > 0 ? 'text-red-700 dark:text-red-300' : 'text-slate-900 dark:text-white' }}">{{ $reportes }}</span>
                            <span
                                class="text-xs {{ $reportes > 0 ? 'text-red-600 dark:text-red-300' : 'text-slate-500 dark:text-gray-400' }}">Reportes</span>
                        </div>
                    </div>

                    @if ($reportes > 0)
                        <div class="flex gap-3 p-3 mt-4 border-l-4 border-red-500 rounded-r-xl bg-red-50 dark:bg-red-900/20">
                            <i class="mt-0.5 text-red-500 fas fa-info-circle"></i>
                            <p class="text-sm text-red-700 dark:text-red-300">Este usuario ha recibido
                                <strong>{{ $reportes }} {{ $reportes == 1 ? 'reporte' : 'reportes' }}</strong>.</p>
                        </div>
                    @endif

                    {{-- Información académica --}}
                    <h4 class="mt-6 mb-2 text-sm font-medium text-slate-900 dark:text-white">Información académica</h4>
                    <div class="p-4 space-y-3 bg-slate-50 dark:bg-gray-800/60 rounded-2xl">
                        <div>
                            <p class="text-xs text-slate-500 dark:text-gray-400">Universidad</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-gray-200">
                                {{ $user->universidad?->nombre ?? 'No registrada' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500 dark:text-gray-400">Carrera</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-gray-200">
                                {{ $user->carrera?->nombre ?? 'No registrada' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500 dark:text-gray-400">Correo institucional</p>
                            <p class="text-sm font-medium break-all text-app-mid dark:text-app-light">{{ $user->email }}
                            </p>
                        </div>
                    </div>

                    {{-- Insignias --}}
                    <h4 class="mt-6 mb-2 text-sm font-medium text-slate-900 dark:text-white">Insignias</h4>
                    <div class="flex flex-wrap gap-3 text-xl">
                        @foreach ($user->insignias as $badge)
                            <div class="h-10 w-10 rounded-full flex items-center justify-center shadow-sm {{ $badge->bgicon }}"
                                title="{{ $badge->nombre }}">
                                <i class="{{ $badge->icono }}"></i>
                            </div>
                        @endforeach

                        <button type="button"
                            onclick="openBadgeModal({{ $user->id }}, {{ $user->insignias->pluck('id') }})"
                            class="flex items-center justify-center w-10 h-10 text-slate-500 dark:text-gray-400 transition border-2 border-gray-400 border-dashed rounded-full hover:border-app-mid hover:text-app-mid">
                            <i class="bi bi-patch-plus"></i>
                        </button>
                    </div>

                    {{-- Estado disciplinario --}}
                    <div class="flex items-center justify-between mt-6 mb-5">
                        <h4 class="text-sm font-medium text-slate-900 dark:text-white">Estado disciplinario</h4>
                        <span
                            class="px-2 py-0.5 text-[11px] font-semibold text-green-700 bg-green-50 border border-green-600 rounded dark:bg-green-900/30 dark:text-green-400 dark:border-green-700">Comportamiento
                            bueno</span>
                    </div>

                    <div class="relative flex items-center justify-between px-2 mb-8">
                        <div class="absolute left-0 w-full h-1 rounded-full bg-slate-100 top-1/2 dark:bg-gray-700"></div>

                        <div class="relative z-10 flex flex-col items-center group">
                            <div
                                class="flex items-center justify-center w-8 h-8 text-yellow-600 bg-yellow-100 border-2 border-yellow-400 rounded-full shadow-sm">
                                <i class="fas fa-exclamation"></i></div>
                            <span
                                class="absolute -bottom-6 text-[10px] font-semibold text-slate-500 dark:text-gray-400 whitespace-nowrap">Aviso</span>
                        </div>
                        @foreach (['1' => '1ª Falta', '2' => '2ª Falta', '3' => '3ª Falta'] as $n => $lbl)
                            <div class="relative z-10 flex flex-col items-center group">
                                <div
                                    class="flex items-center justify-center w-8 h-8 text-gray-300 bg-white border-2 border-gray-200 rounded-full dark:bg-gray-800 dark:border-gray-600">
                                    <span class="text-xs font-bold">{{ $n }}</span></div>
                                <span
                                    class="absolute -bottom-6 text-[10px] font-medium text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">{{ $lbl }}</span>
                            </div>
                        @endforeach
                        <div class="relative z-10 flex flex-col items-center group">
                            <div
                                class="flex items-center justify-center w-8 h-8 text-gray-300 bg-white border-2 border-gray-200 rounded-full dark:bg-gray-800 dark:border-gray-600">
                                <i class="fas fa-ban"></i></div>
                            <span
                                class="absolute -bottom-6 text-[10px] font-medium text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">Expulsión</span>
                        </div>
                    </div>

                    <div
                        class="flex items-start gap-3 p-3 border border-slate-100 bg-slate-50 dark:bg-gray-800/60 rounded-2xl dark:border-gray-700">
                        <div class="mt-0.5 text-xl text-yellow-500"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-slate-800 dark:text-white">Advertencia reciente</p>
                            <p class="text-[13px] leading-tight text-slate-500 dark:text-gray-300">Se detectó lenguaje
                                inapropiado en los comentarios del post "Matemáticas I".</p>
                            <p class="mt-1.5 text-[11px] text-slate-400">Hace 2 días • Por Admin</p>
                        </div>
                    </div>

                    <button type="button"
                        class="w-full py-2 mt-3 text-xs font-medium transition rounded-xl text-app-mid dark:text-app-light hover:bg-indigo-50 dark:hover:bg-indigo-900/20">
                        Ver historial completo
                    </button>

                    {{-- Actividad reciente --}}
                    <h4 class="mt-6 mb-3 text-sm font-medium text-slate-900 dark:text-white">Actividad reciente</h4>
                    <div class="relative pl-6 ml-2 space-y-5 border-l-2 border-slate-100 dark:border-gray-700 pb-2">
                        <div class="relative">
                            <span
                                class="absolute -left-[31px] top-1 h-4 w-4 rounded-full bg-app-mid border-2 border-white dark:border-[#1e2235]"></span>
                            <p class="text-xs text-slate-500">Hace 2 horas</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-gray-200">Publicó un nuevo material de
                                estudio: <span class="text-app-mid dark:text-app-light">"Guía de Cálculo II"</span></p>
                        </div>
                        <div class="relative">
                            <span
                                class="absolute -left-[31px] top-1 h-4 w-4 rounded-full bg-green-500 border-2 border-white dark:border-[#1e2235]"></span>
                            <p class="text-xs text-slate-500">Ayer</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-gray-200">Se le otorgó la insignia de:
                                <span class="font-bold">"Comunidad"</span></p>
                        </div>
                        <div class="relative">
                            <span
                                class="absolute -left-[31px] top-1 h-4 w-4 rounded-full bg-gray-300 border-2 border-white dark:border-[#1e2235]"></span>
                            <p class="text-xs text-slate-500">20 Oct, 2025</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-gray-200">Actualizó su foto de perfil.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Acciones fijas abajo --}}
                <div id="actions-{{ $user->id }}"
                    class="flex gap-3 px-6 py-4 border-t shrink-0 border-slate-100 dark:border-gray-700">

                    <div class="relative inline-block text-left">
                        <button type="button" onclick="toggleDropdown('dropdown-{{ $user->id }}')"
                            class="h-[48px] px-5 flex items-center gap-2 text-sm font-medium text-slate-800 dark:text-gray-200 bg-white dark:bg-gray-800 border border-app-dark/70 dark:border-gray-500 rounded-full hover:bg-slate-50 dark:hover:bg-gray-700 transition focus:outline-none">
                            <i class="fas fa-ellipsis-v"></i> Opciones
                        </button>

                        <div id="dropdown-{{ $user->id }}"
                            class="hidden absolute bottom-full left-0 mb-2 w-52 rounded-xl shadow-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 ring-1 ring-black ring-opacity-5 z-[100] transition-all duration-200 opacity-0 scale-95 origin-bottom-left">
                            <div class="py-1" role="menu" aria-orientation="vertical">
                                <button type="button"
                                    class="w-full text-left flex items-center px-4 py-2.5 text-sm text-yellow-600 dark:text-yellow-500 hover:bg-yellow-50 dark:hover:bg-yellow-900/30 transition-colors font-medium"
                                    role="menuitem">
                                    <i class="w-4 mr-3 text-center fas fa-user-slash"></i> Suspender cuenta
                                </button>
                                <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>
                                <button type="button"
                                    onclick="confirmDelete('{{ route('su.user.destroy', $user->id) }}')"
                                    class="w-full text-left flex items-center px-4 py-2.5 text-sm text-red-600 dark:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors font-bold"
                                    role="menuitem">
                                    <i class="w-4 mr-3 text-center fas fa-trash-alt"></i> Eliminar cuenta
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="button"
                        class="flex-1 h-[48px] btn-g text-white text-base font-medium rounded-full flex items-center justify-center gap-2 border border-app-dark hover:opacity-90 transition">
                        <i class="fas fa-edit"></i> Editar
                    </button>
                </div>
            </div>
        @endforeach
    </aside>

    {{-- ===== MODAL INSIGNIAS (sin cambios de lógica) ===== --}}
    <div id="badge-modal"
        class="fixed inset-0 z-50 hidden overflow-y-auto transition-opacity duration-300 backdrop-blur-sm"
        aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center items-end justify-center min-h-screen px-4 py-4 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-900 bg-opacity-75" aria-hidden="true"
                onclick="toggleModal('badge-modal')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div
                class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-[1.5rem] text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
                <form id="assignBadgesForm" action="{{ route('su.add.insig') }}" method="POST">
                    @csrf

                    <input type="hidden" name="user_id" id="modal-user-id" value="">
                    <div class="px-4 pt-5 pb-4 bg-white dark:bg-gray-800 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div
                                class="flex items-center justify-center flex-shrink-0 w-12 h-12 mx-auto bg-indigo-100 rounded-full dark:bg-indigo-900 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="text-indigo-600 bi bi-patch-plus dark:text-indigo-400"></i>
                            </div>
                            <div class="w-full mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white" id="modal-title">
                                    Administrar Insignias</h3>

                                <div class="mt-4 space-y-4">
                                    <div>
                                        <label class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">Seleccionar
                                            Insignia</label>
                                        <div class="flex gap-2">
                                            <select id="badge-select"
                                                class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm dark:border-gray-600 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white sm:text-sm">
                                                <option value="" disabled selected>Selecciona una insignia</option>
                                                @foreach ($insignia as $badge)
                                                    <option value="{{ $badge->id }}">{{ $badge->nombre }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" onclick="addBadge()"
                                                class="inline-flex justify-center px-4 py-3 text-base font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none sm:text-sm">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">Insignias
                                            Asignadas</label>
                                        <div id="badge-list" class="flex flex-col space-y-2 p-1 min-h-[80px]">
                                            <p id="empty-badges-msg" class="w-full py-4 text-xs text-center text-gray-400">
                                                No hay insignias asignadas aún.</p>
                                        </div>
                                    </div>

                                    <input type="hidden" name="badges" id="badges-input" value="">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="gap-2 px-4 py-3 bg-gray-50 dark:bg-gray-700 sm:px-6 sm:flex sm:flex-row-reverse sm:px-8">
                        <button type="submit"
                            class="inline-flex justify-center w-full px-4 py-2 text-base font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                            Guardar Cambios
                        </button>
                        <button type="button"
                            class="inline-flex justify-center w-full px-4 py-2 mt-3 text-base font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
                            onclick="toggleModal('badge-modal')">
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== MODAL ELIMINAR USUARIO (sin cambios de lógica) ===== --}}
    <div id="delete-modal" class="fixed relative inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog"
        aria-modal="true">
        <div id="delete-backdrop" class="fixed inset-0 transition-opacity opacity-0 bg-gray-900/75 backdrop-blur-sm">
        </div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex items-end justify-center min-h-full p-4 text-center sm:items-center sm:p-4">

                <div id="delete-card"
                    class="relative transform overflow-hidden bg-white dark:bg-gray-800 text-left shadow-2xl rounded-2xl transition-all w-full sm:max-w-lg rounded-t-[2rem] sm:rounded-[1.5rem] translate-y-full sm:translate-y-0 sm:scale-95 opacity-0 sm:opacity-100"
                    style="touch-action: none;">

                    <div id="delete-drag-handle"
                        class="flex justify-center w-full pt-3 pb-1 sm:hidden cursor-grab active:cursor-grabbing">
                        <div class="w-12 h-1.5 bg-gray-300 dark:bg-gray-600 rounded-full"></div>
                    </div>

                    <div class="px-6 pt-5 pb-4 bg-white dark:bg-gray-800 sm:p-8">
                        <div class="sm:flex sm:items-start">
                            <div
                                class="flex items-center justify-center flex-shrink-0 w-12 h-12 mx-auto bg-red-100 rounded-full dark:bg-red-900/30 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="text-red-600 fas fa-exclamation-triangle dark:text-red-400"></i>
                            </div>

                            <div class="w-full mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                <h3 class="text-xl font-bold leading-6 text-gray-900 dark:text-white" id="modal-title">
                                    ¿Eliminar permanentemente?
                                </h3>

                                <div class="mt-2 mb-4">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        Estás a punto de eliminar la cuenta de este usuario. Todos sus datos, publicaciones
                                        y registros serán borrados de "Lau". <strong
                                            class="text-red-600 dark:text-red-400">Esta acción es irreversible.</strong>
                                    </p>
                                </div>

                                <form id="delete-form" action="" method="POST" class="mt-4">
                                    @csrf
                                    @method('DELETE')

                                    <div
                                        class="p-4 mb-4 border border-gray-200 bg-gray-50 dark:bg-gray-900/50 dark:border-gray-700 rounded-xl">
                                        <label for="password_verific_modify"
                                            class="block mb-2 text-xs font-bold tracking-wide text-gray-700 uppercase dark:text-gray-300">
                                            Confirma tu identidad
                                        </label>
                                        <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
                                            Ingresa tu contraseña de administrador para autorizar esta acción.
                                        </p>

                                        <div class="relative">
                                            <div
                                                class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                                <i class="text-gray-400 fas fa-lock"></i>
                                            </div>
                                            <input type="password" id="password_verific_modify"
                                                name="password_verific_modify"
                                                class="block w-full pl-10 pr-10 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent sm:text-sm transition-all"
                                                placeholder="Tu contraseña de admin" required>

                                            <button type="button" onclick="toggleDeletePassword()"
                                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 focus:outline-none">
                                                <i class="fas fa-eye" id="eye-icon-delete"></i>
                                            </button>
                                        </div>

                                        @error('password_verific_modify')
                                            <p class="mt-1 mt-2 text-xs italic text-red-500"><i
                                                    class="mr-1 fas fa-info-circle"></i>{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="gap-2 mt-5 sm:flex sm:flex-row-reverse">
                                        <button type="submit"
                                            class="w-full inline-flex justify-center items-center rounded-xl border border-transparent bg-red-600 text-white px-4 py-2.5 text-base font-bold hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 sm:mt-0 sm:w-auto sm:text-sm transition-all active:scale-95 shadow-sm">
                                            <i class="mr-2 fas fa-trash-alt"></i> Eliminar Usuario
                                        </button>
                                        <button type="button" onclick="closeModal('delete')"
                                            class="mt-3 w-full inline-flex justify-center rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-4 py-2.5 text-base font-medium text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none sm:mt-0 sm:w-auto sm:text-sm sm:mr-auto transition-colors">
                                            Cancelar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== SCRIPTS: modal eliminar ===== --}}
    <script>
        function openModal(idName) {
            const modal = document.getElementById(`${idName}-modal`);
            const backdrop = document.getElementById(`${idName}-backdrop`);
            const card = document.getElementById(`${idName}-card`);
            if (!modal || !backdrop || !card) return;

            modal.classList.remove('hidden');
            setTimeout(() => {
                backdrop.classList.remove('opacity-0');
                card.classList.remove('translate-y-full', 'opacity-0', 'sm:scale-95');
                card.classList.add('sm:scale-100', 'opacity-100');
            }, 10);
        }

        function confirmDelete(deleteUrl) {
            document.querySelectorAll('[id^="dropdown-"]').forEach(dd => {
                dd.classList.add('hidden');
                dd.classList.remove('opacity-100', 'scale-100');
            });

            const form = document.getElementById('delete-form');
            if (form) form.action = deleteUrl;

            const passInput = document.getElementById('password_verific_modify');
            if (passInput) passInput.value = '';

            openModal('delete');
        }

        function toggleDeletePassword() {
            const input = document.getElementById('password_verific_modify');
            const icon = document.getElementById('eye-icon-delete');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        function enableSwipeDown(cardId, handleId, closeCallback) {
            const card = document.getElementById(cardId);
            const handle = document.getElementById(handleId);
            let startY = 0,
                currentY = 0,
                isDragging = false;
            if (!handle || !card) return;

            handle.addEventListener('touchstart', (e) => {
                startY = e.touches[0].clientY;
                isDragging = true;
                card.style.transition = 'none';
            }, {
                passive: true
            });

            handle.addEventListener('touchmove', (e) => {
                if (!isDragging) return;
                currentY = e.touches[0].clientY;
                const diff = currentY - startY;
                if (diff > 0) card.style.transform = `translateY(${diff}px)`;
            }, {
                passive: true
            });

            handle.addEventListener('touchend', () => {
                isDragging = false;
                const diff = currentY - startY;
                card.style.transition = 'transform 0.3s ease-out, opacity 0.3s ease-out';
                if (diff > 100) {
                    card.style.transform = `translateY(100%)`;
                    setTimeout(() => {
                        closeCallback();
                        setTimeout(() => {
                            card.style.transform = '';
                        }, 50);
                    }, 300);
                } else {
                    card.style.transform = '';
                }
                startY = 0;
                currentY = 0;
            });
        }

        function closeModal(idName) {
            const modal = document.getElementById(`${idName}-modal`);
            const backdrop = document.getElementById(`${idName}-backdrop`);
            const card = document.getElementById(`${idName}-card`);
            if (!modal || !backdrop || !card) return;

            backdrop.classList.add('opacity-0');
            card.classList.add('translate-y-full', 'opacity-0', 'sm:scale-95');
            card.classList.remove('sm:scale-100');

            setTimeout(() => {
                modal.classList.add('hidden');
                card.style.transform = '';
            }, 300);
        }

        document.addEventListener("DOMContentLoaded", function() {
            enableSwipeDown('delete-card', 'delete-drag-handle', () => closeModal('delete'));
        });
    </script>

    {{-- ===== SCRIPTS: dropdown de opciones ===== --}}
    <script>
        function toggleDropdown(id) {
            const dropdown = document.getElementById(id);
            document.querySelectorAll('[id^="dropdown-"]').forEach(dd => {
                if (dd.id !== id && !dd.classList.contains('hidden')) closeDropdownEl(dd);
            });

            if (dropdown.classList.contains('hidden')) {
                dropdown.classList.remove('hidden');
                setTimeout(() => {
                    dropdown.classList.remove('opacity-0', 'scale-95');
                    dropdown.classList.add('opacity-100', 'scale-100');
                }, 10);
            } else {
                closeDropdownEl(dropdown);
            }
        }

        function closeDropdownEl(dropdown) {
            dropdown.classList.remove('opacity-100', 'scale-100');
            dropdown.classList.add('opacity-0', 'scale-95');
            setTimeout(() => dropdown.classList.add('hidden'), 200);
        }

        document.addEventListener('click', (event) => {
            const isDropdownButton = event.target.closest('button[onclick^="toggleDropdown"]');
            const isDropdownMenu = event.target.closest('[id^="dropdown-"]');
            if (!isDropdownButton && !isDropdownMenu) {
                document.querySelectorAll('[id^="dropdown-"]').forEach(dd => {
                    if (!dd.classList.contains('hidden')) closeDropdownEl(dd);
                });
            }
        });
    </script>

    {{-- ===== SCRIPTS: insignias, búsqueda, filtros y panel de perfil ===== --}}
    <script>
        function toggleModal(modalID) {
            document.getElementById(modalID).classList.toggle("hidden");
        }

        // ---------- Insignias ----------
        const badgeConfig = {};

        @foreach ($insignia as $badge)
            badgeConfig["{{ $badge->id }}"] = {
                label: "{{ $badge->nombre }}",
                desc: "{{ $badge->descripcion ?? 'Sin descripción' }}",
                icon: "{{ $badge->icono }}",
                bgIcon: "{{ $badge->bgicon }}",
                bgCard: "bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-600"
            };
        @endforeach

        let selectedBadges = [];

        function openBadgeModal(userId, currentBadgesIds) {
            document.getElementById('modal-user-id').value = userId;
            selectedBadges = Array.isArray(currentBadgesIds) ? currentBadgesIds.map(id => id.toString()) : [];
            renderBadges();
            toggleModal('badge-modal');
        }

        function addBadge() {
            const select = document.getElementById('badge-select');
            const badgeKey = select.value;
            if (!badgeKey) return;
            if (selectedBadges.includes(badgeKey)) return;
            selectedBadges.push(badgeKey);
            renderBadges();
            select.value = "";
        }

        function removeBadge(badgeKey) {
            selectedBadges = selectedBadges.filter(b => b !== badgeKey);
            renderBadges();
        }

        function renderBadges() {
            const container = document.getElementById('badge-list');
            const emptyMsg = document.getElementById('empty-badges-msg');
            const input = document.getElementById('badges-input');

            container.innerHTML = '';
            container.appendChild(emptyMsg);

            if (selectedBadges.length === 0) {
                emptyMsg.classList.remove('hidden');
            } else {
                emptyMsg.classList.add('hidden');
                selectedBadges.forEach(key => {
                    if (!badgeConfig[key]) return;
                    const config = badgeConfig[key];
                    const badgeEl = document.createElement('div');
                    badgeEl.className =
                        `flex items-center justify-between w-full p-3 rounded-xl border shadow-sm mb-2 transition-all animate-fade-in-up ${config.bgCard}`;
                    badgeEl.innerHTML = `
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-full flex items-center justify-center ${config.bgIcon}">
                                <i class="${config.icon} text-xl"></i>
                            </div>
                            <div class="text-left">
                                <p class="text-sm font-bold leading-none text-gray-800 dark:text-white">${config.label}</p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">${config.desc}</p>
                            </div>
                        </div>
                        <button type="button" onclick="removeBadge('${key}')" class="p-2 text-gray-400 transition-colors rounded-lg hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    `;
                    container.appendChild(badgeEl);
                });
            }
            input.value = JSON.stringify(selectedBadges);
        }

        // ---------- Filtros de la rejilla ----------
        let currentFilter = 'all';

        function applyFilter() {
            let visibles = 0;
            document.querySelectorAll('#users-list-container .user-card').forEach(card => {
                const r = parseInt(card.dataset.reportes || 0);
                const show = currentFilter === 'all' ||
                    (currentFilter === 'activos' && r === 0) ||
                    (currentFilter === 'reportados' && r > 0);
                card.classList.toggle('hidden', !show);
                if (show) visibles++;
            });
            document.getElementById('visible-count').textContent = visibles;
        }

        function setFilter(filter) {
            currentFilter = filter;
            document.querySelectorAll('.filter-pill').forEach(btn => {
                const active = btn.dataset.filter === filter;
                btn.classList.toggle('btn-g', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-slate-600', !active);
                btn.classList.toggle('dark:text-gray-300', !active);
            });
            applyFilter();
        }

        // ---------- Panel lateral de perfil ----------
        function showUser(userId) {
            const detail = document.getElementById('detail-' + userId);
            if (!detail) return;

            document.querySelectorAll('.user-detail').forEach(el => {
                el.classList.add('hidden');
                el.classList.remove('flex');
            });
            detail.classList.remove('hidden');
            detail.classList.add('flex');
            const body = detail.querySelector('.profile-body');
            if (body) body.scrollTop = 0;

            // resaltar la tarjeta seleccionada
            document.querySelectorAll('.user-card').forEach(c => c.classList.remove('ring-2', 'ring-app-mid'));
            const card = document.getElementById('btn-' + userId);
            if (card) card.classList.add('ring-2', 'ring-app-mid');

            // abrir panel
            const drawer = document.getElementById('profile-drawer');
            drawer.classList.remove('translate-x-[115%]');
            drawer.classList.add('translate-x-0');
            const backdrop = document.getElementById('profile-backdrop');
            backdrop.classList.remove('opacity-0', 'pointer-events-none');

            if (history.pushState) {
                const newUrl = new URL(window.location);
                newUrl.searchParams.set('user_id', userId);
                window.history.pushState({
                    path: newUrl.href
                }, '', newUrl.href);
            }
        }

        function closeProfile() {
            const drawer = document.getElementById('profile-drawer');
            drawer.classList.add('translate-x-[115%]');
            drawer.classList.remove('translate-x-0');
            document.getElementById('profile-backdrop').classList.add('opacity-0', 'pointer-events-none');
            document.querySelectorAll('.user-card').forEach(c => c.classList.remove('ring-2', 'ring-app-mid'));
            document.querySelectorAll('[id^="dropdown-"]').forEach(dd => dd.classList.add('hidden'));

            if (history.replaceState) {
                const newUrl = new URL(window.location);
                newUrl.searchParams.delete('user_id');
                window.history.replaceState({}, '', newUrl.href);
            }
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeProfile();
        });

        // ---------- Inicio + búsqueda AJAX ----------
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const resultsContainer = document.getElementById('users-list-container');

            applyFilter();

            @if (request('user_id'))
                showUser({{ (int) request('user_id') }});
            @endif

            if (searchInput && resultsContainer) {
                const urlDestino = searchInput.dataset.url;
                let debounceTimer;
                let currentController = null;

                searchInput.addEventListener('keyup', function() {
                    const query = this.value;
                    clearTimeout(debounceTimer);
                    if (currentController) currentController.abort();

                    debounceTimer = setTimeout(() => {
                        currentController = new AbortController();
                        const signal = currentController.signal;
                        resultsContainer.style.opacity = '0.5';

                        fetch(`${urlDestino}?buscar=${encodeURIComponent(query)}`, {
                                signal: signal
                            })
                            .then(response => response.text())
                            .then(html => {
                                resultsContainer.innerHTML = html;
                                resultsContainer.style.opacity = '1';
                                applyFilter();
                            })
                            .catch(error => {
                                if (error.name === 'AbortError') {
                                    console.log('Búsqueda anterior cancelada');
                                } else {
                                    console.error('Error:', error);
                                    resultsContainer.style.opacity = '1';
                                }
                            });
                    }, 300);
                });
            }
        });
    </script>
@endsection