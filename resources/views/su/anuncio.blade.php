@extends('layouts.app-su')

@section('title', 'Anuncios / Banner')

@section('view-contenido')
    @php
        $inp = 'block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition';
        $lbl = 'block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400';
        $oldType = old('type', 'feature');
        // [valor, id, icono, color, texto]
        $tipos = [
            ['feature', 'hasimgbt', 'fa-solid fa-image', 'purple', 'Feature'],
            ['update', 'radio-update', 'fa-solid fa-arrows-rotate', 'green', 'Update'],
            ['info', 'hasinfobt', 'fas fa-info-circle', 'blue', 'Info'],
        ];
    @endphp

    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ==========================================
             VISTA 1: LISTA DE ANUNCIOS (INDEX)
             ========================================== --}}
        <div id="view-index" class="flex flex-col flex-1 min-h-0 gap-4 view-transition">

            <header
                class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
                <div class="flex items-center flex-1 min-w-0">
                    <button id="open-sidebar-button"
                        class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-3">
                        <i class="fas fa-bars fa-2x"></i>
                    </button>
                    <div
                        class="flex items-center gap-3 bg-white dark:bg-gray-800 px-4 h-[50px] rounded-full w-full max-w-[380px]">
                        <i class="fas fa-search text-slate-500 dark:text-gray-400"></i>
                        <input type="text" id="banner-search" placeholder="Buscar anuncio..."
                            class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                    </div>
                </div>

                <div class="flex items-center gap-2 md:gap-3">
                    <span
                        class="hidden md:inline-block px-4 py-2 text-xs font-semibold text-app-mid dark:text-indigo-300 bg-white dark:bg-gray-800 rounded-full whitespace-nowrap">{{ $activeCount }}
                        Activos</span>
                    <button type="button" onclick="toggleView('create')"
                        class="btn-g h-[46px] px-4 md:px-5 rounded-full text-sm font-medium text-white border border-app-dark flex items-center gap-2 hover:opacity-90 transition whitespace-nowrap">
                        <i class="fas fa-plus"></i><span class="hidden md:inline">Nuevo Anuncio</span><span
                            class="md:hidden">Nuevo</span>
                    </button>
                </div>
            </header>

            <main
                class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

                <div class="pt-1">
                    <h1
                        class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                        Gestión de Anuncios</h1>
                    <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2">Los avisos y banners que ven los
                        estudiantes dentro de Lau.</p>
                </div>

                {{-- Filtros con contadores --}}
                <div class="flex flex-wrap items-center gap-3 mt-6 mb-4">
                    <div class="inline-flex p-1.5 bg-white dark:bg-gray-800 rounded-full">
                        <button type="button" onclick="filterBanners('all')" id="btn-filter-all"
                            class="filter-btn px-4 py-1.5 rounded-full text-sm font-medium transition btn-g text-white">
                            Todos {{ $banners->count() }}
                        </button>
                        <button type="button" onclick="filterBanners('active')" id="btn-filter-active"
                            class="filter-btn px-4 py-1.5 rounded-full text-sm font-medium transition text-slate-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700">
                            Activos {{ $activeCount }}
                        </button>
                        <button type="button" onclick="filterBanners('draft')" id="btn-filter-draft"
                            class="filter-btn px-4 py-1.5 rounded-full text-sm font-medium transition text-slate-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700">
                            Borradores {{ $banners->count() - $activeCount }}
                        </button>
                    </div>
                </div>

                {{-- Contenedor de carga --}}
                <div id="loading-body" class="flex flex-col items-center justify-center min-h-[400px]">
                    <div class="text-center text-slate-500">
                        <i class="mb-4 fa-solid fa-inbox fa-3x text-slate-300 dark:text-gray-600 animate-pulse"></i>
                        <p class="text-lg font-medium">Cargando banners...</p>
                    </div>
                </div>

                {{-- Grilla de banners --}}
                <div id="banners-grid" class="hidden grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4 fade-in">

                    @forelse ($banners as $banner)
                        @php
                            switch ($banner->type) {
                                case 'feature':
                                    $style = ['icon_bg' => 'bg-purple-100 dark:bg-purple-900/30', 'icon_text' => 'text-purple-600 dark:text-purple-400', 'icon' => 'fas fa-image'];
                                    break;
                                case 'update':
                                    $style = ['icon_bg' => 'bg-green-100 dark:bg-green-900/30', 'icon_text' => 'text-green-600 dark:text-green-400', 'icon' => 'fas fa-sync-alt'];
                                    break;
                                case 'warning':
                                    $style = ['icon_bg' => 'bg-yellow-100 dark:bg-yellow-900/30', 'icon_text' => 'text-yellow-600 dark:text-yellow-400', 'icon' => 'fas fa-exclamation-triangle'];
                                    break;
                                case 'info':
                                default:
                                    $style = ['icon_bg' => 'bg-blue-100 dark:bg-blue-900/30', 'icon_text' => 'text-blue-600 dark:text-blue-400', 'icon' => 'fas fa-info-circle'];
                                    break;
                            }
                        @endphp

                        {{-- Los datos viajan en data-* (JSON escapado por Blade) para no romper el JS con comillas --}}
                        <div class="banner-item card p-5 flex flex-col"
                            data-status="{{ $banner->is_active ? 'active' : 'draft' }}"
                            data-search="{{ strtolower($banner->title . ' ' . $banner->content) }}"
                            data-banner="{{ json_encode($banner) }}"
                            data-viewers="{{ json_encode($banner->viewedByUsers) }}">

                            <div class="flex items-start justify-between mb-4">
                                <div
                                    class="{{ $style['icon_bg'] }} {{ $style['icon_text'] }} h-12 w-12 rounded-2xl flex items-center justify-center text-lg">
                                    <i class="{{ $style['icon'] }}"></i>
                                </div>

                                <div class="flex gap-2">
                                    <button type="button" onclick="openViewsFromCard(this)" title="Ver visualizaciones"
                                        class="flex items-center justify-center w-9 h-9 text-sm rounded-full border border-slate-200 dark:border-gray-600 text-slate-400 hover:text-blue-500 hover:border-blue-300 dark:hover:border-blue-700 transition-colors">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" onclick="openEditFromCard(this)" title="Editar"
                                        class="flex items-center justify-center w-9 h-9 text-sm rounded-full border border-slate-200 dark:border-gray-600 text-slate-400 hover:text-app-mid hover:border-app-mid/50 transition-colors">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button"
                                        onclick="confirmDelete('{{ route('su.ads.delete', $banner->id) }}')"
                                        title="Eliminar"
                                        class="flex items-center justify-center w-9 h-9 text-sm rounded-full border border-slate-200 dark:border-gray-600 text-slate-400 hover:text-red-500 hover:border-red-300 dark:hover:border-red-700 transition-colors">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <h3 class="text-[17px] font-medium text-slate-900 dark:text-white mb-1 truncate"
                                title="{{ $banner->title }}">{{ $banner->title }}</h3>
                            <p class="mb-4 text-sm text-slate-500 dark:text-gray-400 line-clamp-2 flex-1">
                                {{ $banner->content }}</p>

                            <div
                                class="flex items-center justify-between pt-4 mt-auto text-xs border-t border-slate-100 dark:border-gray-700">
                                @if ($banner->is_active)
                                    <span
                                        class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-green-700 dark:text-green-400 bg-green-50 dark:bg-green-900/30 border border-green-600 dark:border-green-700 px-2 py-0.5 rounded">
                                        <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> Activo
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-gray-300 bg-slate-100 dark:bg-gray-700 border border-slate-300 dark:border-gray-600 px-2 py-0.5 rounded">
                                        <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span> Borrador
                                    </span>
                                @endif
                                <span class="text-slate-400" title="{{ $banner->created_at }}">
                                    {{ $banner->created_at->diffForHumans() }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div
                            class="col-span-full flex flex-col items-center justify-center p-10 text-slate-400 border-2 border-dashed border-slate-200 dark:border-gray-700 rounded-3xl">
                            <i class="mb-4 fas fa-folder-open fa-3x opacity-50"></i>
                            <p>No hay banners creados aún.</p>
                        </div>
                    @endforelse

                    <div id="no-filter-results" class="hidden col-span-full py-10 text-center text-slate-500">
                        <p>No se encontraron banners con este filtro.</p>
                    </div>
                </div>
            </main>
        </div>


        {{-- ==========================================
             VISTA 2: CREAR / EDITAR ANUNCIO (CREATE)
             ========================================== --}}
        <div id="view-create" class="flex-col flex-1 min-h-0 gap-4 hidden view-transition">

            <header
                class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="attemptGoBack()" title="Volver"
                        class="flex items-center justify-center flex-shrink-0 w-[46px] h-[46px] rounded-full bg-white dark:bg-gray-800 text-slate-600 dark:text-gray-300 hover:text-app-mid transition">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <h2 id="formTitle" class="text-xl font-medium truncate text-slate-900 dark:text-white">Crear nuevo
                        anuncio</h2>
                </div>
                <div class="flex items-center gap-2 md:gap-3">
                    <button type="button" onclick="resetForm()"
                        class="hidden md:block h-[46px] px-5 rounded-full text-sm font-medium text-slate-600 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-800 transition">Limpiar</button>
                    <button type="button" onclick="submitForm(1)"
                        class="btn-g h-[46px] px-4 md:px-6 rounded-full text-sm font-medium text-white border border-app-dark flex items-center gap-2 hover:opacity-90 transition">
                        <i class="fas fa-paper-plane"></i><span class="hidden md:inline">Publicar</span>
                    </button>
                </div>
            </header>

            <div class="flex flex-1 min-h-0 gap-4">

                {{-- Columna izquierda: formulario --}}
                <div
                    class="w-full md:w-1/2 lg:w-5/12 overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-5 md:p-7 transition-colors duration-300">
                    <form id="announcementForm" action="{{ route('su.ads.create') }}"
                        data-create-url="{{ route('su.ads.create') }}"
                        data-update-url="{{ route('su.ads.update', 'REPLACE_ID') }}" method="POST"
                        enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        <div id="method-spoof"></div>
                        <input type="hidden" name="_method" id="methodInput" value="PUT" disabled>
                        <input type="hidden" name="is_active" id="isActiveInput" value="{{ old('is_active', 1) }}">

                        {{-- Tipos --}}
                        <div>
                            <label class="{{ $lbl }}">Tipo de aviso</label>
                            <div class="grid grid-cols-3 gap-3">
                                @foreach ($tipos as [$valor, $idRadio, $icono, $color, $texto])
                                    <label class="cursor-pointer">
                                        <input type="radio" id="{{ $idRadio }}" name="type"
                                            value="{{ $valor }}" class="sr-only peer"
                                            {{ $oldType == $valor ? 'checked' : '' }} onchange="updatePreview()">
                                        <div
                                            class="h-14 rounded-2xl border-2 border-slate-200 dark:border-gray-700 bg-white dark:bg-gray-800 peer-checked:border-{{ $color }}-500 peer-checked:bg-{{ $color }}-50 dark:peer-checked:bg-{{ $color }}-900/20 flex items-center justify-center text-slate-400 peer-checked:text-{{ $color }}-500 transition-all">
                                            <i class="{{ $icono }}"></i>
                                        </div>
                                        <span
                                            class="block mt-1 text-xs text-center text-slate-500 dark:text-gray-400">{{ $texto }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Imagen URL --}}
                        <div id="buttonImg"
                            class="transition-opacity duration-300 {{ $oldType == 'feature' ? '' : 'hidden opacity-0' }}">
                            <label for="image_url" class="{{ $lbl }}">Imagen URL</label>
                            <input type="text" id="image_url" name="image_url" value="{{ old('image_url') }}"
                                class="{{ $inp }}" placeholder="https://lau.app/..." oninput="updatePreview()">
                        </div>

                        {{-- Textos --}}
                        <div>
                            <label for="inputTitle" class="{{ $lbl }}">Título del anuncio <span
                                    class="text-red-500">*</span></label>
                            <input type="text" name="title" id="inputTitle" required value="{{ old('title') }}"
                                class="{{ $inp }}" placeholder="Ej. Mantenimiento programado"
                                oninput="updatePreview()">
                        </div>

                        <div>
                            <label for="inputContent" class="{{ $lbl }}">Mensaje / descripción <span
                                    class="text-red-500">*</span></label>
                            <textarea id="inputContent" name="content" rows="4" required oninput="updatePreview()"
                                placeholder="Escribe el detalle del aviso aquí..."
                                class="block w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 resize-none focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition">{{ old('content') }}</textarea>
                        </div>

                        {{-- Botón CTA --}}
                        <div class="pt-5 border-t border-slate-200 dark:border-gray-700">
                            <div class="flex items-center justify-between mb-4">
                                <span class="text-sm font-medium text-slate-900 dark:text-white">Botón de acción
                                    (CTA)</span>
                                <label id="toggleLabel" class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" id="hasButton" class="sr-only peer"
                                        {{ old('action_url') ? 'checked' : '' }}
                                        onchange="toggleButtonInput(); updatePreview();">
                                    <div
                                        class="w-11 h-6 bg-slate-300 dark:bg-gray-700 rounded-full peer peer-checked:bg-app-mid peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all">
                                    </div>
                                </label>
                            </div>
                            <div id="buttonConfig"
                                class="space-y-4 {{ old('action_url') ? '' : 'hidden opacity-0' }} transition-opacity duration-300">
                                <div>
                                    <label for="inputBtnText" class="{{ $lbl }}">Texto del botón</label>
                                    <input type="text" id="inputBtnText" name="action_text" class="{{ $inp }}"
                                        placeholder="Ej. Ver más detalles"
                                        value="{{ old('action_text', 'Entendido') }}" oninput="updatePreview()">
                                </div>
                                <div>
                                    <label for="action_url" class="{{ $lbl }}">URL de destino</label>
                                    <input type="text" id="action_url" name="action_url"
                                        value="{{ old('action_url') }}" class="{{ $inp }}"
                                        placeholder="https://lau.app/...">
                                </div>
                            </div>
                        </div>

                        {{-- Fechas --}}
                        <div class="pt-5 border-t border-slate-200 dark:border-gray-700">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="start_date" class="{{ $lbl }}">Fecha inicio <span
                                            class="text-red-500">*</span></label>
                                    <input type="date" name="start_date" id="start_date" required
                                        value="{{ old('start_date') }}" class="{{ $inp }}">
                                </div>
                                <div>
                                    <label for="end_date" class="{{ $lbl }}">Fecha fin <span
                                            class="text-red-500">*</span></label>
                                    <input type="date" name="end_date" id="end_date" required
                                        value="{{ old('end_date') }}" class="{{ $inp }}">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Columna derecha: vista previa --}}
                <div
                    class="hidden md:flex w-1/2 lg:w-7/12 preview-bg rounded-[2rem] shadow-sm overflow-hidden flex-col items-center justify-center p-8 relative">
                    <div
                        class="absolute top-6 inline-flex p-1.5 bg-white dark:bg-gray-800 rounded-full shadow-sm border border-slate-200 dark:border-gray-700">
                        <button type="button" onclick="switchDevice('mobile')" id="btn-mobile"
                            class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors btn-g text-white"><i
                                class="mr-2 fas fa-mobile-alt"></i> Móvil</button>
                        <button type="button" onclick="switchDevice('desktop')" id="btn-desktop"
                            class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors text-slate-600 dark:text-gray-300"><i
                                class="mr-2 fas fa-desktop"></i> PC</button>
                    </div>

                    {{-- Vista móvil --}}
                    <div id="preview-mobile"
                        class="relative mx-auto border-gray-800 bg-gray-800 border-[14px] rounded-[2.5rem] h-[600px] w-[300px] shadow-2xl flex flex-col mt-12 view-transition">
                        <div class="h-[32px] w-[3px] bg-gray-800 absolute -left-[17px] top-[72px] rounded-l-lg"></div>
                        <div class="h-[46px] w-[3px] bg-gray-800 absolute -left-[17px] top-[124px] rounded-l-lg"></div>
                        <div class="h-[46px] w-[3px] bg-gray-800 absolute -left-[17px] top-[178px] rounded-l-lg"></div>
                        <div class="h-[64px] w-[3px] bg-gray-800 absolute -right-[17px] top-[142px] rounded-r-lg"></div>

                        <div class="rounded-[2rem] overflow-hidden w-full h-full bg-white dark:bg-gray-900 relative">
                            <div class="absolute inset-0 p-4 bg-gray-100 dark:bg-gray-800 opacity-50">
                                <div class="w-full h-8 mb-4 bg-gray-200 rounded dark:bg-gray-700"></div>
                                <div class="w-full h-32 mb-4 bg-gray-200 rounded dark:bg-gray-700"></div>
                                <div class="w-1/2 h-8 mb-4 bg-gray-200 rounded dark:bg-gray-700"></div>
                            </div>
                            <div class="absolute inset-0 flex items-end justify-center"
                                style="background-color: rgba(0, 0, 0, 0.6);">
                                <div class="relative w-full mx-2 mb-2 bg-white shadow-2xl dark:bg-gray-800 rounded-2xl">
                                    <div class="flex justify-center pt-4 pb-2 cursor-grab">
                                        <div class="w-12 h-1 bg-gray-300 rounded-full"></div>
                                    </div>
                                    <div class="flex justify-center py-4" id="icon-mobile"></div>
                                    <div class="px-6 pb-6 text-center">
                                        <h2 id="title-mobile"
                                            class="mb-2 text-xl font-bold leading-tight text-gray-900 dark:text-white">
                                            Título</h2>
                                        <div id="content-mobile"
                                            class="mb-6 text-sm leading-relaxed text-gray-600 dark:text-gray-300">Texto...
                                        </div>
                                        <div id="actions-mobile" class="space-y-3">
                                            <button type="button" id="btn-main-mobile"
                                                class="hidden w-full px-4 py-3 font-bold text-white bg-indigo-600 shadow-lg rounded-xl">Entendido</button>
                                            <button type="button" id="btn-default-mobile"
                                                class="w-full px-4 py-3 font-medium text-gray-700 bg-gray-100 dark:bg-gray-700 dark:text-gray-200 rounded-xl hover:bg-gray-200">Cerrar</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Vista escritorio --}}
                    <div id="preview-desktop"
                        class="relative flex flex-col hidden w-full h-[500px] max-w-4xl mt-12 overflow-hidden bg-white border border-gray-200 rounded-lg shadow-2xl dark:bg-gray-900 dark:border-gray-700 view-transition">
                        <div
                            class="flex items-center h-10 px-4 space-x-2 bg-gray-100 border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                            <div class="flex space-x-1.5">
                                <div class="w-3 h-3 bg-red-400 rounded-full"></div>
                                <div class="w-3 h-3 bg-yellow-400 rounded-full"></div>
                                <div class="w-3 h-3 bg-green-400 rounded-full"></div>
                            </div>
                            <div
                                class="flex items-center flex-1 h-6 px-3 mx-4 text-xs text-gray-400 bg-white rounded dark:bg-gray-700">
                                lau.app/dashboard</div>
                        </div>
                        <div class="relative flex-1 bg-gray-50 dark:bg-gray-900">
                            <div class="grid grid-cols-3 gap-4 p-8 opacity-30">
                                <div class="h-32 bg-gray-200 rounded-lg dark:bg-gray-700"></div>
                                <div class="h-32 bg-gray-200 rounded-lg dark:bg-gray-700"></div>
                                <div class="h-32 bg-gray-200 rounded-lg dark:bg-gray-700"></div>
                            </div>
                            <div class="absolute inset-0 flex items-center justify-center"
                                style="background-color: rgba(0, 0, 0, 0.6);">
                                <div
                                    class="w-full max-w-lg p-0 overflow-hidden transform scale-100 bg-white shadow-2xl dark:bg-gray-800 rounded-2xl">
                                    <div class="flex justify-center py-6" id="icon-desktop"></div>
                                    <div class="px-8 pb-8 text-center">
                                        <h2 id="title-desktop"
                                            class="mb-3 text-2xl font-bold leading-tight text-gray-900 dark:text-white">
                                            Título</h2>
                                        <div id="content-desktop"
                                            class="mb-8 text-base leading-relaxed text-gray-600 dark:text-gray-300">Texto...
                                        </div>
                                        <div id="actions-desktop" class="flex justify-center gap-3">
                                            <button type="button" id="btn-default-desktop"
                                                class="px-6 py-2.5 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium rounded-xl hover:bg-gray-200">Cerrar</button>
                                            <button type="button" id="btn-main-desktop"
                                                class="hidden px-6 py-2.5 bg-indigo-600 text-white font-bold rounded-xl shadow-lg hover:bg-indigo-700">Entendido</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="absolute font-mono text-xs text-slate-400 bottom-4" id="device-label">Vista previa móvil</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ==========================================
         MODALES GLOBALES
         ========================================== --}}

    {{-- Aviso en móvil (la vista previa solo se ve en computadora) --}}
    <div id="globalBanner"
        class="flex md:hidden fixed inset-0 z-50 items-end justify-center bg-gray-900/60 backdrop-blur-sm transition-opacity duration-300">
        <div id="modalCard"
            class="relative w-full max-w-md bg-[#fcfcff] dark:bg-[#1e2235] rounded-t-[2rem] shadow-2xl transform transition-transform duration-300 ease-out"
            style="touch-action: none;">
            <div id="global-drag-handle" class="flex justify-center p-2 pt-3 cursor-grab active:cursor-grabbing">
                <div class="w-12 h-1.5 bg-gray-300 dark:bg-gray-600 rounded-full"></div>
            </div>
            <div class="flex justify-center pt-3 pb-2">
                <div
                    class="flex items-center justify-center w-16 h-16 text-3xl text-red-600 bg-red-100 rounded-2xl dark:bg-red-900/30 dark:text-red-400">
                    <i class="fas fa-hand"></i>
                </div>
            </div>
            <div class="px-6 pb-6 text-center">
                <h3 class="mb-2 text-xl font-medium leading-tight text-slate-900 dark:text-white">Alto 🤚</h3>
                <p class="mb-6 text-sm leading-relaxed text-slate-500 dark:text-gray-400">
                    Esta interfaz no está diseñada para móviles. Para poder ver la vista previa de crear un anuncio, por
                    favor ingresa desde un ordenador.
                </p>
                <button type="button" onclick="closeGlobalBanner()"
                    class="btn-g w-full h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    
    {{-- ===== MODAL: SALIR SIN PUBLICAR ===== --}}
    <div id="unsaved-modal" class="hidden fixed inset-0 z-50" aria-labelledby="unsaved-title" role="dialog" aria-modal="true">
        <div id="unsaved-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity opacity-0"
            onclick="closeModal('unsaved')"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex items-end justify-center min-h-full p-0 text-center sm:items-center sm:p-4">
                <div id="unsaved-card" class="relative transform overflow-hidden bg-[#fcfcff] dark:bg-[#1e2235] text-left shadow-2xl transition-all w-full sm:max-w-lg rounded-t-[2rem] sm:rounded-[2rem] translate-y-full sm:translate-y-0 sm:scale-95 opacity-0 sm:opacity-100" style="touch-action: none;">
                    <div id="unsaved-drag-handle" class="flex justify-center w-full pt-3 pb-1 sm:hidden cursor-grab active:cursor-grabbing"><div class="w-12 h-1.5 bg-gray-300 dark:bg-gray-600 rounded-full"></div></div>
                    <button type="button" onclick="closeModal('unsaved')" title="Cerrar" class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition"><i class="fas fa-times"></i></button>
                    <div class="flex items-center gap-4 px-6 pt-5 sm:pt-7 pb-3 pr-16">
                        <div class="flex items-center justify-center flex-shrink-0 w-14 h-14 text-2xl rounded-2xl bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3 id="unsaved-title" class="text-xl font-medium leading-tight text-slate-900 dark:text-white">¿Quieres salir sin publicar?</h3>
                    </div>
                    <p class="px-6 pb-2 text-sm text-slate-500 dark:text-gray-400">Tienes información escrita en el formulario. Si sales ahora, perderás los cambios no guardados.</p>
                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="closeModal('unsaved')" class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">Cancelar</button>
                        <button type="button" onclick="handleExitAction('discard')" class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 hover:bg-red-200 dark:hover:bg-red-900/50 active:scale-95 transition">Descartar</button>
                        <button type="button" onclick="handleExitAction('draft')" class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 active:scale-95 transition">Guardar borrador</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL: ELIMINAR ANUNCIO ===== --}}
    <div id="delete-modal" class="hidden fixed inset-0 z-50" aria-labelledby="delete-title" role="dialog" aria-modal="true">
        <div id="delete-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity opacity-0"
            onclick="closeModal('delete')"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex items-end justify-center min-h-full p-0 text-center sm:items-center sm:p-4">
                <div id="delete-card" class="relative transform overflow-hidden bg-[#fcfcff] dark:bg-[#1e2235] text-left shadow-2xl transition-all w-full sm:max-w-lg rounded-t-[2rem] sm:rounded-[2rem] translate-y-full sm:translate-y-0 sm:scale-95 opacity-0 sm:opacity-100" style="touch-action: none;">
                    <div id="delete-drag-handle" class="flex justify-center w-full pt-3 pb-1 sm:hidden cursor-grab active:cursor-grabbing"><div class="w-12 h-1.5 bg-gray-300 dark:bg-gray-600 rounded-full"></div></div>
                    <button type="button" onclick="closeModal('delete')" title="Cerrar" class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition"><i class="fas fa-times"></i></button>
                    <div class="flex items-center gap-4 px-6 pt-5 sm:pt-7 pb-3 pr-16">
                        <div class="flex items-center justify-center flex-shrink-0 w-14 h-14 text-2xl rounded-2xl bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400">
                            <i class="fas fa-trash"></i>
                        </div>
                        <h3 id="delete-title" class="text-xl font-medium leading-tight text-slate-900 dark:text-white">¿Quieres borrar este anuncio?</h3>
                    </div>
                    <p class="px-6 pb-2 text-sm text-slate-500 dark:text-gray-400">Esta acción no se podrá deshacer.</p>
                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="closeModal('delete')" class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">Cancelar</button>
                        <form id="delete-form" action="" method="POST" class="w-full sm:flex-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full h-[50px] rounded-full text-base font-medium text-white bg-red-600 border border-red-600 hover:bg-red-700 active:scale-95 transition">Eliminar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL: REINICIAR VISTAS ===== --}}
    <div id="reset-views-modal" class="hidden fixed inset-0 z-50" aria-labelledby="reset-views-title" role="dialog" aria-modal="true">
        <div id="reset-views-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity opacity-0"
            onclick="closeModal('reset-views')"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex items-end justify-center min-h-full p-0 text-center sm:items-center sm:p-4">
                <div id="reset-views-card" class="relative transform overflow-hidden bg-[#fcfcff] dark:bg-[#1e2235] text-left shadow-2xl transition-all w-full sm:max-w-lg rounded-t-[2rem] sm:rounded-[2rem] translate-y-full sm:translate-y-0 sm:scale-95 opacity-0 sm:opacity-100" style="touch-action: none;">
                    <div id="reset-views-drag-handle" class="flex justify-center w-full pt-3 pb-1 sm:hidden cursor-grab active:cursor-grabbing"><div class="w-12 h-1.5 bg-gray-300 dark:bg-gray-600 rounded-full"></div></div>
                    <button type="button" onclick="closeModal('reset-views')" title="Cerrar" class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition"><i class="fas fa-times"></i></button>
                    <div class="flex items-center gap-4 px-6 pt-5 sm:pt-7 pb-3 pr-16">
                        <div class="flex items-center justify-center flex-shrink-0 w-14 h-14 text-2xl rounded-2xl bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400">
                            <i class="fas fa-history"></i>
                        </div>
                        <h3 id="reset-views-title" class="text-xl font-medium leading-tight text-slate-900 dark:text-white">¿Reiniciar contador de vistas?</h3>
                    </div>
                    <p class="px-6 pb-2 text-sm text-slate-500 dark:text-gray-400">Todos los registros se borrarán y el anuncio volverá a mostrarse como "nuevo" para todos los usuarios. Esta acción no se puede deshacer.</p>
                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="closeModal('reset-views')" class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">Cancelar</button>
                        <form id="reset-views-form" action="" method="POST" class="w-full sm:flex-1">
                            @csrf
                            <button type="submit" class="w-full h-[50px] rounded-full text-base font-medium text-white bg-red-600 border border-red-600 hover:bg-red-700 active:scale-95 transition">Sí, reiniciar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL: VISTAS DEL ANUNCIO ===== --}}
    <div id="views-modal" class="hidden fixed inset-0 z-50" aria-labelledby="views-title" role="dialog" aria-modal="true">
        <div id="views-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity opacity-0"
            onclick="closeModal('views')"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex items-end justify-center min-h-full p-0 text-center sm:items-center sm:p-4">
                <div id="views-card" class="relative transform overflow-hidden bg-[#fcfcff] dark:bg-[#1e2235] text-left shadow-2xl transition-all w-full sm:max-w-lg rounded-t-[2rem] sm:rounded-[2rem] translate-y-full sm:translate-y-0 sm:scale-95 opacity-0 sm:opacity-100">
                    <button type="button" onclick="closeModal('views')" title="Cerrar" class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition"><i class="fas fa-times"></i></button>
                    <div class="flex items-center gap-4 px-6 pt-7 pb-4 pr-16">
                        <div class="flex items-center justify-center flex-shrink-0 w-14 h-14 text-2xl rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light ring-4 ring-indigo-50 dark:ring-gray-700">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="views-title" class="text-xl font-medium leading-tight text-slate-900 dark:text-white">Vistas del anuncio</h3>
                            <p class="text-sm truncate text-slate-500 dark:text-gray-400" id="views-banner-title">Cargando...</p>
                        </div>
                    </div>

                    <div class="px-6 pb-2">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">Usuarios que lo vieron</span>
                            <span id="total-views-count" class="text-[11px] font-semibold text-app-mid dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 px-2.5 py-0.5 rounded-full">0</span>
                        </div>
                        <div id="users-views-list" class="space-y-2 max-h-60 overflow-y-auto pr-1 custom-scrollbar">
                            <div class="py-4 text-sm text-center text-slate-500">Cargando usuarios...</div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" id="btn-show-reset" onclick="openResetViewsConfirm()"
                            class="hidden flex w-full sm:flex-1 h-[50px] shrink-0 rounded-full items-center justify-center gap-2 text-base font-medium bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 hover:bg-red-200 dark:hover:bg-red-900/50 transition">
                            <i class="fas fa-history"></i> Reiniciar vistas
                        </button>
                        <button type="button" onclick="closeModal('views')" class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 active:scale-95 transition">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    {{-- ==========================================
         SCRIPTS
         ========================================== --}}
    <script>
        const resetViewsBaseUrl = "{{ route('su.ads.resetviews', '000') }}";

        // Evita inyectar HTML desde nombres/correos de usuarios
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));

        // Los datos del banner viajan en data-* de la tarjeta
        function openViewsFromCard(btn) {
            const card = btn.closest('.banner-item');
            const banner = JSON.parse(card.dataset.banner);
            const users = JSON.parse(card.dataset.viewers || '[]') || [];
            openViewsModal(banner.title, banner.id, users);
        }

        function openEditFromCard(btn) {
            openEditMode(JSON.parse(btn.closest('.banner-item').dataset.banner));
        }

        function openViewsModal(title, bannerId, users) {
            document.getElementById('views-banner-title').textContent = title;
            document.getElementById('total-views-count').textContent = users.length;

            // Ruta del formulario de reinicio usando el ID del banner
            const resetForm = document.getElementById('reset-views-form');
            if (resetForm) {
                resetForm.action = `/us/su/lau/ads/${bannerId}/reset-views`;
            }

            const listContainer = document.getElementById('users-views-list');
            listContainer.innerHTML = '';

            if (users.length === 0) {
                listContainer.innerHTML = `
                    <div class="py-6 text-sm text-center text-slate-400 border-2 border-dashed border-slate-200 dark:border-gray-700 rounded-2xl">
                        <i class="block mb-2 text-2xl fas fa-eye-slash opacity-50"></i>
                        Nadie ha visto este anuncio aún.
                    </div>`;
                document.getElementById('btn-show-reset').classList.add('hidden');
            } else {
                document.getElementById('btn-show-reset').classList.remove('hidden');

                users.forEach(user => {
                    const viewedAt = user.pivot && user.pivot.viewed_at ?
                        new Date(user.pivot.viewed_at).toLocaleDateString() : '-';
                    listContainer.innerHTML += `
                        <div class="flex items-center justify-between gap-3 p-3 bg-slate-50 dark:bg-gray-800/60 rounded-2xl">
                            <div class="flex items-center min-w-0 gap-3">
                                <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(user.name)}&background=random"
                                    class="flex-shrink-0 object-cover w-9 h-9 rounded-full">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium leading-tight truncate text-slate-800 dark:text-white">${esc(user.name)}</p>
                                    <p class="text-[11px] truncate text-slate-500">${esc(user.email)}</p>
                                </div>
                            </div>
                            <div class="flex-shrink-0 text-right">
                                <span class="block text-[10px] text-slate-400">Visto el:</span>
                                <span class="text-xs font-medium text-slate-600 dark:text-gray-300">${viewedAt}</span>
                            </div>
                        </div>`;
                });
            }

            openModal('views');
        }

        // Abre el modal de confirmación para reiniciar las vistas
        function openResetViewsConfirm() {
            closeModal('views');
            setTimeout(() => openModal('reset-views'), 300);
        }
    </script>

    <script>
        const inputTitle = document.getElementById('inputTitle');
        const inputContent = document.getElementById('inputContent');
        const inputBtnText = document.getElementById('inputBtnText');
        let currentBannerId = null;
        let currentStatus = 'all';

        // Configuración de tipos
        const types = {
            'feature': {
                icon: 'image',
                color: 'purple'
            },
            'update': {
                icon: 'sync-alt',
                color: 'green'
            },
            'warning': {
                icon: 'exclamation-triangle',
                color: 'yellow'
            },
            'info': {
                icon: 'info-circle',
                color: 'blue'
            }
        };

        // --- CARGA INICIAL Y ANIMACIÓN ---
        document.addEventListener("DOMContentLoaded", function() {
            const loadingBody = document.getElementById('loading-body');
            const bannersGrid = document.getElementById('banners-grid');

            // Simulación de carga
            setTimeout(() => {
                if (loadingBody) loadingBody.classList.add('hidden');
                if (bannersGrid) {
                    bannersGrid.classList.remove('hidden');
                    bannersGrid.classList.add('grid');
                    bannersGrid.animate([{
                        opacity: 0,
                        transform: 'translateY(10px)'
                    }, {
                        opacity: 1,
                        transform: 'translateY(0)'
                    }], {
                        duration: 400,
                        easing: 'ease-out'
                    });
                }
            }, 800);

            // Si hay errores de validación, abrimos la vista de crear
            @if ($errors->any())
                toggleView('create');
            @endif

            // Abrir la vista de crear desde la URL (?view=create)
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('view') === 'create') {
                toggleView('create');
                window.history.replaceState({}, document.title, window.location.pathname);
            }

            document.getElementById('banner-search').addEventListener('input', applyBannerFilters);

            updatePreview();
        });

        // --- FILTROS (estado + buscador) ---
        const ACTIVE_PILL = ['btn-g', 'text-white'];
        const IDLE_PILL = ['text-slate-600', 'dark:text-gray-300', 'hover:bg-slate-50', 'dark:hover:bg-gray-700'];

        function filterBanners(status) {
            currentStatus = status;

            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove(...ACTIVE_PILL);
                btn.classList.add(...IDLE_PILL);
            });
            const currentBtn = document.getElementById('btn-filter-' + status);
            if (currentBtn) {
                currentBtn.classList.remove(...IDLE_PILL);
                currentBtn.classList.add(...ACTIVE_PILL);
            }

            applyBannerFilters();
        }

        function applyBannerFilters() {
            const q = (document.getElementById('banner-search').value || '').trim().toLowerCase();
            const cards = document.querySelectorAll('.banner-item');
            let visibleCount = 0;

            cards.forEach(card => {
                const okStatus = currentStatus === 'all' || card.dataset.status === currentStatus;
                const okSearch = card.dataset.search.includes(q);
                const show = okStatus && okSearch;
                card.classList.toggle('hidden', !show);
                if (show) visibleCount++;
            });

            const noResultsMsg = document.getElementById('no-filter-results');
            if (noResultsMsg) noResultsMsg.classList.toggle('hidden', !(visibleCount === 0 && cards.length > 0));
        }

        // --- SWIPE (ARRASTRE EN MÓVIL) ---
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

        // --- MODALES DINÁMICOS ---
        function openModal(idName) {
            const modal = document.getElementById(`${idName}-modal`);
            const backdrop = document.getElementById(`${idName}-backdrop`);
            const card = document.getElementById(`${idName}-card`);
            if (!modal || !backdrop || !card) return;

            modal.classList.remove('hidden');
            setTimeout(() => {
                backdrop.classList.remove('opacity-0');
                card.classList.remove('translate-y-full', 'opacity-0', 'sm:scale-95');
                card.classList.add('sm:scale-100');
            }, 10);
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

        function confirmDelete(deleteUrl) {
            document.getElementById('delete-form').action = deleteUrl;
            openModal('delete');
        }

        // Aviso móvil
        const globalBanner = document.getElementById('globalBanner');
        const globalCard = document.getElementById('modalCard');

        function closeGlobalBanner() {
            globalBanner.classList.add('opacity-0');
            globalCard.classList.add('translate-y-full');
            setTimeout(() => {
                globalBanner.classList.add('hidden');
                globalCard.style.transform = '';
            }, 1000);
        }

        // Swipe en cada modal
        enableSwipeDown('modalCard', 'global-drag-handle', closeGlobalBanner);
        enableSwipeDown('unsaved-card', 'unsaved-drag-handle', () => closeModal('unsaved'));
        enableSwipeDown('delete-card', 'delete-drag-handle', () => closeModal('delete'));
        enableSwipeDown('reset-views-card', 'reset-views-drag-handle', () => closeModal('reset-views'));

        // --- NAVEGACIÓN Y FORMULARIO ---
        function toggleView(viewName) {
            const viewIndex = document.getElementById('view-index');
            const viewCreate = document.getElementById('view-create');

            if (viewName === 'create') {
                viewIndex.classList.add('hidden');
                viewIndex.classList.remove('flex');
                viewCreate.classList.remove('hidden');
                viewCreate.classList.add('flex');
            } else {
                viewCreate.classList.add('hidden');
                viewCreate.classList.remove('flex');
                viewIndex.classList.remove('hidden');
                viewIndex.classList.add('flex');
            }
        }

        function openCreateMode() {
            resetForm();
            toggleView('create');
        }

        function openEditMode(banner) {
            const form = document.getElementById('announcementForm');
            form.reset();
            currentBannerId = banner.id;
            document.getElementById('formTitle').innerText = "Editar anuncio";

            form.action = form.dataset.updateUrl.replace('REPLACE_ID', banner.id);

            const methodInput = document.getElementById('methodInput');
            if (methodInput) methodInput.disabled = false;

            inputTitle.value = banner.title || '';
            inputContent.value = banner.content || '';
            document.getElementById('isActiveInput').value = banner.is_active ? "1" : "0";

            if (banner.start_date) document.getElementById('start_date').value = banner.start_date.split('T')[0];
            if (banner.end_date) document.getElementById('end_date').value = banner.end_date.split('T')[0];

            if (banner.type) {
                const radio = document.querySelector(`input[name="type"][value="${banner.type}"]`);
                if (radio) radio.checked = true;
            }

            const imgInput = document.querySelector('input[name="image_url"]');
            if (banner.image_url) {
                if (banner.type === 'feature') document.getElementById('hasimgbt').checked = true;
                imgInput.value = banner.image_url;
            } else {
                imgInput.value = '';
            }

            const hasBtnCheckbox = document.getElementById('hasButton');
            if (banner.action_url) {
                hasBtnCheckbox.checked = true;
                document.querySelector('input[name="action_url"]').value = banner.action_url;
                inputBtnText.value = banner.action_text || 'Entendido';
            } else {
                hasBtnCheckbox.checked = false;
                document.querySelector('input[name="action_url"]').value = '';
                inputBtnText.value = 'Entendido';
            }

            updatePreview();
            toggleButtonInput();
            toggleView('create');
        }

        function resetForm() {
            const form = document.getElementById('announcementForm');
            form.reset();
            currentBannerId = null;
            document.getElementById('formTitle').innerText = "Crear nuevo anuncio";

            if (form.dataset.createUrl) form.action = form.dataset.createUrl;

            const methodInput = document.getElementById('methodInput');
            if (methodInput) methodInput.disabled = true;

            document.getElementById('isActiveInput').value = "1";
            document.getElementById('hasimgbt').checked = true;
            document.getElementById('buttonConfig').classList.add('hidden', 'opacity-0');
            document.getElementById('hasButton').checked = false;

            updatePreview();
            toggleButtonInput();
        }

        function attemptGoBack() {
            if (inputTitle.value.trim() !== '' || inputContent.value.trim() !== '') {
                openModal('unsaved');
            } else {
                toggleView('index');
            }
        }

        function handleExitAction(action) {
            closeModal('unsaved');
            setTimeout(() => {
                if (action === 'discard') {
                    resetForm();
                    toggleView('index');
                } else if (action === 'draft') {
                    submitForm(0);
                }
            }, 300);
        }

        function submitForm(isActiveValue) {
            const form = document.getElementById('announcementForm');
            if (form) {
                document.getElementById('isActiveInput').value = isActiveValue;
                form.submit();
            }
        }

        // --- PREVISUALIZACIÓN ---
        function updatePreview() {
            const hasimgbt = document.getElementById('hasimgbt').checked;
            const buttonImg = document.getElementById('buttonImg');
            const hasinfobt = document.getElementById('hasinfobt').checked;
            const btdefadesk = document.getElementById('btn-default-desktop');
            const btdefamobi = document.getElementById('btn-default-mobile');
            const hasButtonadd = document.getElementById('hasButton');
            const toggleLabel = document.getElementById('toggleLabel');
            const imgUrlVal = document.querySelector('input[name="image_url"]').value;

            const titleVal = inputTitle.value || 'Título del Anuncio';
            const contentVal = inputContent.value ||
                'Aquí aparecerá la descripción de tu anuncio tal cual lo verán los usuarios.';
            const btnVal = inputBtnText.value || 'Entendido';

            const selectedRadio = document.querySelector('input[name="type"]:checked');
            const selectedType = selectedRadio ? selectedRadio.value : 'info';
            const config = types[selectedType];

            let colorClasses = '';
            if (selectedType === 'info') colorClasses = 'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400';
            else if (selectedType === 'update') colorClasses =
                'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400';
            else if (selectedType === 'warning') colorClasses =
                'bg-yellow-100 text-yellow-600 dark:bg-yellow-900/30 dark:text-yellow-400';
            else if (selectedType === 'feature') colorClasses =
                'bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400';

            if (hasimgbt) {
                buttonImg.classList.remove('hidden');
                setTimeout(() => buttonImg.classList.remove('opacity-0'), 10);
            } else {
                buttonImg.classList.add('opacity-0');
                setTimeout(() => buttonImg.classList.add('hidden'), 300);
            }

            if (hasinfobt) {
                btdefadesk.classList.add('hidden');
                btdefamobi.classList.add('hidden');
                if (hasButtonadd) {
                    hasButtonadd.checked = true;
                    hasButtonadd.disabled = true;
                }
                toggleButtonInput();
                toggleLabel.classList.remove('cursor-pointer');
                toggleLabel.classList.add('cursor-not-allowed');
            } else {
                btdefadesk.classList.remove('hidden');
                btdefamobi.classList.remove('hidden');
                if (hasButtonadd) hasButtonadd.disabled = false;
                toggleLabel.classList.add('cursor-pointer');
                toggleLabel.classList.remove('cursor-not-allowed');
            }

            let iconHTML = '';
            if (hasimgbt && imgUrlVal) {
                iconHTML =
                    `<img src="${imgUrlVal}" class="h-20 w-20 object-cover rounded-xl shadow-sm" alt="Preview" onerror="this.outerHTML='<div class=\\'${colorClasses} h-16 w-16 rounded-full flex items-center justify-center text-3xl shadow-sm\\'><i class=\\'fa-solid fa-${config.icon}\\'></i></div>'">`;
            } else {
                iconHTML = `<div class="${colorClasses} h-16 w-16 rounded-full flex items-center justify-center text-3xl shadow-sm transition-colors duration-300">
                                <i class="fa-solid fa-${config.icon}"></i>
                            </div>`;
            }

            document.getElementById('title-mobile').textContent = titleVal;
            document.getElementById('content-mobile').textContent = contentVal;
            document.getElementById('btn-main-mobile').textContent = btnVal;
            document.getElementById('icon-mobile').innerHTML = iconHTML;

            document.getElementById('title-desktop').textContent = titleVal;
            document.getElementById('content-desktop').textContent = contentVal;
            document.getElementById('btn-main-desktop').textContent = btnVal;
            document.getElementById('icon-desktop').innerHTML = iconHTML;
        }

        function toggleButtonInput() {
            const hasButton = document.getElementById('hasButton').checked;
            const configPanel = document.getElementById('buttonConfig');
            const btnMobile = document.getElementById('btn-main-mobile');
            const btnDesktop = document.getElementById('btn-main-desktop');

            if (hasButton) {
                configPanel.classList.remove('hidden');
                setTimeout(() => configPanel.classList.remove('opacity-0'), 10);
                btnMobile.classList.remove('hidden');
                btnDesktop.classList.remove('hidden');
            } else {
                configPanel.classList.add('opacity-0');
                setTimeout(() => configPanel.classList.add('hidden'), 300);
                btnMobile.classList.add('hidden');
                btnDesktop.classList.add('hidden');
            }
        }

        function switchDevice(device) {
            const mobileView = document.getElementById('preview-mobile');
            const desktopView = document.getElementById('preview-desktop');
            const btnMobile = document.getElementById('btn-mobile');
            const btnDesktop = document.getElementById('btn-desktop');
            const label = document.getElementById('device-label');
            const on = ['btn-g', 'text-white'];
            const off = ['text-slate-600', 'dark:text-gray-300'];

            if (device === 'mobile') {
                mobileView.classList.remove('hidden');
                desktopView.classList.add('hidden');
                btnMobile.classList.add(...on);
                btnMobile.classList.remove(...off);
                btnDesktop.classList.remove(...on);
                btnDesktop.classList.add(...off);
                label.textContent = "Vista previa móvil";
            } else {
                mobileView.classList.add('hidden');
                desktopView.classList.remove('hidden');
                btnDesktop.classList.add(...on);
                btnDesktop.classList.remove(...off);
                btnMobile.classList.remove(...on);
                btnMobile.classList.add(...off);
                label.textContent = "Vista previa escritorio";
            }
        }
    </script>
@endsection