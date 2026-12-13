@extends('layouts.app-su')

@section('title', 'Carreras')

@section('view-contenido')
    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER (buscador de carreras + acciones) ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center flex-1 min-w-0">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-3">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <div
                    class="flex items-center gap-3 bg-white dark:bg-gray-800 px-4 h-[50px] rounded-full w-full max-w-[380px]">
                    <i class="fas fa-search text-slate-500 dark:text-gray-400"></i>
                    <input type="text" id="career-search" placeholder="Buscar carrera..."
                        class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                </div>
            </div>

            <div class="flex items-center gap-2 md:gap-3">
                <button type="button" onclick="toggleModal('list-careers-modal')" title="Ver listado"
                    class="h-[46px] px-4 md:px-5 rounded-full bg-white dark:bg-gray-800 text-sm font-medium text-slate-700 dark:text-gray-200 flex items-center gap-2 hover:bg-slate-100 dark:hover:bg-gray-700 transition whitespace-nowrap">
                    <i class="fa-solid fa-clipboard-list"></i><span class="hidden md:inline">Ver listado</span>
                </button>
                <button type="button" onclick="toggleModal('create-career-modal')" title="Nueva carrera"
                    class="btn-g h-[46px] px-4 md:px-5 rounded-full text-sm font-medium text-white border border-app-dark flex items-center gap-2 hover:opacity-90 transition whitespace-nowrap">
                    <i class="fas fa-plus"></i><span class="hidden md:inline">Nueva Carrera</span>
                </button>
            </div>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 min-h-0 flex flex-col overflow-hidden bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            {{-- Título --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pt-1 shrink-0">
                <div>
                    <h1
                        class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                        Carreras</h1>
                    <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2">Mostrando: <span
                            class="font-semibold text-app-mid dark:text-app-light"
                            id="current-uni-label">{{ $universidades->where('id', $activeUniId)->first()->nombre ?? 'Seleccione una' }}</span>
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleUniPanel()"
                        class="xl:hidden h-[46px] px-5 rounded-full bg-white dark:bg-gray-800 text-sm font-medium text-slate-700 dark:text-gray-200 flex items-center gap-2 hover:bg-slate-100 dark:hover:bg-gray-700 transition">
                        <i class="fas fa-filter text-app-mid dark:text-app-light"></i> Universidades
                    </button>
                    <button type="button" onclick="openAssignCareerModal()"
                        class="h-[46px] px-5 rounded-full border border-app-dark/70 dark:border-gray-500 text-sm font-medium text-slate-800 dark:text-gray-200 flex items-center gap-2 hover:bg-white dark:hover:bg-gray-800 transition whitespace-nowrap">
                        <i class="fas fa-link"></i> Vincular Carrera
                    </button>
                </div>
            </div>

            <div class="relative flex flex-1 min-h-0 gap-4 mt-5">

                {{-- Fondo del panel en móvil --}}
                <div id="uni-backdrop" onclick="toggleUniPanel()"
                    class="fixed inset-0 z-[44] bg-gray-900/60 backdrop-blur-sm hidden xl:hidden"></div>

                {{-- Panel de universidades --}}
                <aside id="uni-panel"
                    class="card fixed xl:static inset-y-3 left-3 z-[45] w-[300px] shrink-0 flex flex-col overflow-hidden shadow-2xl xl:shadow-sm -translate-x-[115%] xl:translate-x-0 transition-transform duration-300">

                    <div class="flex items-center justify-between px-5 pt-5 pb-3">
                        <p class="text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">
                            Filtrar por universidad</p>
                        <button type="button" onclick="toggleUniPanel()"
                            class="xl:hidden text-slate-500 dark:text-gray-300"><i class="fas fa-times"></i></button>
                    </div>

                    <div class="px-4 pb-3">
                        <div class="flex items-center gap-2 h-[42px] px-4 rounded-full bg-slate-50 dark:bg-gray-800/60">
                            <i class="text-sm fas fa-search text-slate-400"></i>
                            <input type="text" id="uni-filter" placeholder="Buscar..."
                                class="w-full text-sm bg-transparent outline-none placeholder-slate-400 text-slate-800 dark:text-gray-100">
                        </div>
                    </div>

                    <div class="flex-1 p-2 space-y-1 overflow-y-auto custom-scrollbar">
                        @foreach ($universidades as $uni)
                            @php
                                $isActive = $uni->id == $activeUniId;
                                $color = $uni->color_primario ?? '#4b5563';
                                $btnClasses = $isActive
                                    ? 'bg-indigo-50 dark:bg-indigo-900/30 border-indigo-200 dark:border-indigo-800'
                                    : 'hover:bg-slate-50 dark:hover:bg-gray-700 border-transparent';
                                $textClasses = $isActive
                                    ? 'font-bold text-slate-800 dark:text-gray-200'
                                    : 'font-semibold text-slate-700 dark:text-gray-300';
                                $iconClasses = $isActive ? 'opacity-100' : 'opacity-0 group-hover:opacity-100';
                            @endphp

                            <button type="button" onclick="switchTab(this)" data-id="{{ $uni->id }}"
                                data-nombre="{{ $uni->nombre }}" id="tab-btn-{{ $uni->id }}"
                                class="uni-tab-btn w-full text-left flex items-center p-3 rounded-2xl border transition-colors group {{ $btnClasses }}">

                                <div class="flex items-center justify-center flex-shrink-0 w-10 h-10 mr-3 text-xs font-bold uppercase rounded-xl"
                                    style="background-color: {{ $color }}22; color: {{ $color }};">
                                    {{ substr($uni->siglas ?? $uni->nombre, 0, 3) }}
                                </div>

                                <div class="min-w-0">
                                    <h4 class="text-sm {{ $textClasses }} truncate w-36" id="tab-title-{{ $uni->id }}">
                                        {{ $uni->nombre }}</h4>
                                    <p class="text-xs text-slate-500 dark:text-gray-400">{{ $uni->carreras->count() }}
                                        Carreras</p>
                                </div>
                                <i class="ml-auto text-xs transition-opacity fas fa-chevron-right text-app-mid {{ $iconClasses }}"
                                    id="tab-icon-{{ $uni->id }}"></i>
                            </button>
                        @endforeach
                    </div>
                </aside>

                {{-- Carreras por universidad --}}
                <div class="flex-1 min-w-0 overflow-y-auto custom-scrollbar pr-1">
                    @foreach ($universidades as $uni)
                        <div id="grid-{{ $uni->id }}"
                            class="grid-content {{ $uni->id == $activeUniId ? '' : 'hidden' }} grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4 fade-in">

                            @forelse ($uni->carreras as $carrera)
                                @php
                                    // Colores fijos por ID: se ve variado pero no cambia al recargar
                                    $colores = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ef4444', '#0ea5e9', '#f97316', '#14b8a6', '#ec4899'];
                                    $colorCard = $colores[$carrera->id % count($colores)];
                                @endphp

                                <div class="career-card card p-5 flex flex-col"
                                    data-nombre="{{ strtolower($carrera->nombre) }}">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-center justify-center w-12 h-12 rounded-2xl"
                                            style="background-color: {{ $colorCard }}22; color: {{ $colorCard }};">
                                            <i class="fas fa-graduation-cap fa-lg"></i>
                                        </div>
                                        <button type="button" title="Eliminar"
                                            class="flex items-center justify-center w-9 h-9 text-sm rounded-full border border-slate-200 dark:border-gray-600 text-slate-400 hover:text-red-500 hover:border-red-300 dark:hover:border-red-700 transition-colors">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>

                                    <h4
                                        class="mt-4 text-[17px] font-medium leading-tight text-slate-900 dark:text-white">
                                        {{ $carrera->nombre }}</h4>

                                    <div
                                        class="flex items-center justify-between pt-4 mt-auto border-t border-slate-100 dark:border-gray-700">
                                        <span class="text-xs text-slate-500 dark:text-gray-400">Estudiantes</span>
                                        <span
                                            class="text-[11px] font-semibold text-app-mid dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 px-2.5 py-0.5 rounded-full">{{ $carrera->users_count ?? 0 }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-full py-16 text-center text-slate-500 dark:text-gray-400">
                                    <i class="mb-3 fas fa-folder-open fa-3x text-slate-300 dark:text-gray-600"></i>
                                    <p>No hay carreras registradas en esta universidad aún.</p>
                                </div>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>
        </main>
    </div>

    
    {{-- ===== MODAL: NUEVA CARRERA (CATÁLOGO) ===== --}}
    <div id="create-career-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="create-career-modal-title" role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('create-career-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full sm:max-w-lg bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('create-career-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                <form action="{{ route('su.ca.store') }}" method="POST">
                    @csrf
                    <div class="flex items-center gap-4 px-6 pt-7 pb-5 pr-16">
                        <div
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 text-2xl rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light ring-4 ring-indigo-50 dark:ring-gray-700">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="create-career-modal-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Crear nueva carrera</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">Se agrega al catálogo general, sin universidad asignada.</p>
                        </div>
                    </div>

                    <div class="px-6 pb-2">
                        <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="create_nombre">Nombre de la carrera <span class="text-red-500">*</span></label>
                        <input type="text" id="create_nombre" name="nombre" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition" placeholder="Ej. Arquitectura" required>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="toggleModal('create-career-modal')"
                            class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                            Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== MODAL: VINCULAR CARRERA ===== --}}
    <div id="assign-career-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="assign-career-modal-title" role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('assign-career-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full sm:max-w-lg bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('assign-career-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                <form action="{{ route('su.ca.assign') }}" method="POST">
                    @csrf
                    <div class="flex items-center gap-4 px-6 pt-7 pb-5 pr-16">
                        <div
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 text-2xl rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light ring-4 ring-indigo-50 dark:ring-gray-700">
                            <i class="fas fa-link"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="assign-career-modal-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Vincular carrera</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">Asigna una carrera del catálogo a la universidad activa.</p>
                        </div>
                    </div>

                    <div class="px-6 pb-2">
                        <input type="hidden" name="universidad_id" id="hidden_assign_uni_id" value="">
                        <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400">Carrera del catálogo <span class="text-red-500">*</span></label>
                        <select id="select-carrera" name="carrera_id" placeholder="Busca o elige una carrera..." autocomplete="off" required>
                            <option value="">Busca o elige una carrera...</option>
                            @foreach ($todasLasCarreras as $catCarrera)
                                <option value="{{ $catCarrera->id }}">{{ $catCarrera->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="toggleModal('assign-career-modal')"
                            class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                            Vincular
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== MODAL: CATÁLOGO DE CARRERAS ===== --}}
    <div id="list-careers-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="list-careers-modal-title" role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('list-careers-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full sm:max-w-lg bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('list-careers-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                <div>
                    <div class="flex items-center gap-4 px-6 pt-7 pb-5 pr-16">
                        <div
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 text-2xl rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light ring-4 ring-indigo-50 dark:ring-gray-700">
                            <i class="fa-solid fa-clipboard-list"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="list-careers-modal-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Catálogo de carreras</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">{{ count($todasLasCarreras) }} carreras registradas.</p>
                        </div>
                    </div>

                    <div class="px-6 pb-2">
                    <div class="max-h-96 overflow-y-auto custom-scrollbar space-y-2 pr-1">
                        @forelse ($todasLasCarreras as $catCarrera)
                            <div class="flex items-center justify-between gap-3 p-3 bg-slate-50 dark:bg-gray-800/60 rounded-2xl border border-transparent hover:border-app-mid/40 transition-colors group">
                                <div class="flex items-center min-w-0">
                                    <div class="flex items-center justify-center flex-shrink-0 w-9 h-9 mr-3 rounded-xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                    <span class="text-sm font-medium truncate text-slate-800 dark:text-gray-200">{{ $catCarrera->nombre }}</span>
                                </div>
                                <span class="text-[11px] font-semibold text-slate-500 dark:text-gray-300 bg-white dark:bg-gray-700 px-2 py-0.5 rounded-full flex-shrink-0">ID {{ $catCarrera->id }}</span>
                            </div>
                        @empty
                            <div class="py-8 text-center">
                                <i class="mb-3 text-slate-300 fas fa-box-open fa-3x dark:text-gray-600"></i>
                                <p class="text-sm text-slate-500 dark:text-gray-400">El catálogo está vacío.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                    <div class="px-6 pt-5 pb-6">
                    <button type="button" onclick="toggleModal('list-careers-modal')"
                        class="btn-g w-full h-[50px] rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                        Cerrar
                    </button>
                </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL: AGREGAR CARRERA A UNA UNIVERSIDAD ===== --}}
    <div id="add-career-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="add-career-modal-title" role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('add-career-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full sm:max-w-lg bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('add-career-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                <form action="" method="POST">
                    @csrf
                    <div class="flex items-center gap-4 px-6 pt-7 pb-5 pr-16">
                        <div
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 text-2xl rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light ring-4 ring-indigo-50 dark:ring-gray-700">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="add-career-modal-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Nueva carrera</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">Agrégala directamente a una universidad.</p>
                        </div>
                    </div>

                    <div class="px-6 pb-2 space-y-4">
                        <div>
                            <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400">Agregando a la universidad</label>
                            <input type="hidden" name="universidad_id" id="hidden_universidad_id" value="">
                            <select id="display_universidad_id" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition opacity-70 cursor-not-allowed" disabled>
                                @foreach ($universidades as $uni)
                                    <option value="{{ $uni->id }}">{{ $uni->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="nombre_carrera_input">Nombre de la carrera <span class="text-red-500">*</span></label>
                            <input type="text" id="nombre_carrera_input" name="nombre" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition" placeholder="Ej. Ingeniería en Sistemas" required>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="toggleModal('add-career-modal')"
                            class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                            Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <script>
        let currentActiveUniId = '{{ $activeUniId }}';

        function toggleModal(id) {
            document.getElementById(id).classList.toggle("hidden");
        }

        function openAssignCareerModal() {
            // Asignamos el ID de la universidad activa al input oculto
            document.getElementById('hidden_assign_uni_id').value = currentActiveUniId;
            toggleModal('assign-career-modal');
        }

        // --- CAMBIO DE UNIVERSIDAD Y URL ---
        // Recibe el botón y lee sus data-* (evita romper el JS con comillas en los nombres)
        function switchTab(btn) {
            const uniId = btn.dataset.id;
            const uniName = btn.dataset.nombre;
            currentActiveUniId = uniId;

            // 1. Ocultar todos los grids y mostrar el seleccionado
            document.querySelectorAll('.grid-content').forEach(el => el.classList.add('hidden'));
            const selectedGrid = document.getElementById('grid-' + uniId);
            if (selectedGrid) selectedGrid.classList.remove('hidden');

            // 2. Etiqueta "Mostrando:"
            document.getElementById('current-uni-label').textContent = uniName;

            // 3. Resetear estilos de todos los botones
            document.querySelectorAll('.uni-tab-btn').forEach(b => {
                b.classList.remove('bg-indigo-50', 'dark:bg-indigo-900/30', 'border-indigo-200', 'dark:border-indigo-800');
                b.classList.add('hover:bg-slate-50', 'dark:hover:bg-gray-700', 'border-transparent');

                const h4 = b.querySelector('h4');
                if (h4) {
                    h4.classList.remove('font-bold', 'text-slate-800', 'dark:text-gray-200');
                    h4.classList.add('font-semibold', 'text-slate-700', 'dark:text-gray-300');
                }
                const icon = b.querySelector('i.fa-chevron-right');
                if (icon) {
                    icon.classList.remove('opacity-100');
                    icon.classList.add('opacity-0', 'group-hover:opacity-100');
                }
            });

            // 4. Estilos de "activo" en el seleccionado
            btn.classList.remove('hover:bg-slate-50', 'dark:hover:bg-gray-700', 'border-transparent');
            btn.classList.add('bg-indigo-50', 'dark:bg-indigo-900/30', 'border-indigo-200', 'dark:border-indigo-800');
            const h4Active = btn.querySelector('h4');
            if (h4Active) {
                h4Active.classList.remove('font-semibold', 'text-slate-700', 'dark:text-gray-300');
                h4Active.classList.add('font-bold', 'text-slate-800', 'dark:text-gray-200');
            }
            const iconActive = btn.querySelector('i.fa-chevron-right');
            if (iconActive) {
                iconActive.classList.remove('opacity-0', 'group-hover:opacity-100');
                iconActive.classList.add('opacity-100');
            }

            // 5. Actualizar URL sin recargar
            if (history.pushState) {
                const newUrl = new URL(window.location);
                newUrl.searchParams.set('uni_id', uniId);
                window.history.pushState({
                    path: newUrl.href
                }, '', newUrl.href);
            }

            // 6. Reaplicar el buscador de carreras
            filterCareers();

            // 7. En móvil, cerrar el panel al seleccionar
            if (window.innerWidth < 1280) toggleUniPanel();
        }

        function toggleUniPanel() {
            const panel = document.getElementById('uni-panel');
            const backdrop = document.getElementById('uni-backdrop');
            const closed = '-translate-x-[115%]';

            if (panel.classList.contains(closed)) {
                panel.classList.remove(closed);
                backdrop.classList.remove('hidden');
            } else {
                panel.classList.add(closed);
                backdrop.classList.add('hidden');
            }
        }

        // --- BUSCADORES (en el navegador) ---
        function filterCareers() {
            const q = (document.getElementById('career-search').value || '').trim().toLowerCase();
            document.querySelectorAll('.career-card').forEach(card => {
                card.classList.toggle('hidden', !card.dataset.nombre.includes(q));
            });
        }

        function filterUnis() {
            const q = (document.getElementById('uni-filter').value || '').trim().toLowerCase();
            document.querySelectorAll('.uni-tab-btn').forEach(b => {
                b.classList.toggle('hidden', !b.dataset.nombre.toLowerCase().includes(q));
            });
        }

        document.addEventListener("DOMContentLoaded", function() {
            document.getElementById('career-search').addEventListener('input', filterCareers);
            document.getElementById('uni-filter').addEventListener('input', filterUnis);

            new TomSelect("#select-carrera", {
                create: false, // el usuario no puede inventar carreras que no existen
                sortField: {
                    field: "text",
                    direction: "asc"
                },
                placeholder: "Busca o elige una carrera...",
                dropdownParent: 'body'
            });
        });
    </script>

    <style>
        /* ===== Tom Select con el estilo del panel ===== */
        .ts-wrapper .ts-control {
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.75rem !important;
            padding: 0.7rem 1rem !important;
            min-height: 46px;
            box-shadow: none !important;
            background-color: #f8fafc !important;
            color: #1e293b !important;
            font-size: 0.875rem !important;
        }

        .ts-wrapper.focus .ts-control {
            border-color: #4f46e5 !important;
            box-shadow: 0 0 0 2px rgba(79, 70, 229, .35) !important;
        }

        .ts-dropdown {
            z-index: 99999 !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.75rem !important;
            margin-top: 4px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, .15) !important;
            background-color: #ffffff !important;
            color: #334155 !important;
            font-size: 0.875rem !important;
        }

        .ts-dropdown .ts-dropdown-content {
            max-height: 350px !important;
        }

        .ts-dropdown .option:hover,
        .ts-dropdown .active {
            background-color: #eef2ff !important;
            color: #4f46e5 !important;
        }

        /* Modo oscuro */
        .dark .ts-wrapper .ts-control {
            border-color: #4b5563 !important;
            background-color: rgba(31, 41, 55, .6) !important;
            color: #f3f4f6 !important;
        }

        .dark .ts-wrapper .ts-control>input {
            color: #ffffff !important;
        }

        .dark .ts-dropdown {
            border-color: #4b5563 !important;
            background-color: #1f2937 !important;
            color: #e5e7eb !important;
        }

        .dark .ts-dropdown .option:hover,
        .dark .ts-dropdown .active {
            background-color: #1e2235 !important;
            color: #818cf8 !important;
        }
    </style>
@endsection