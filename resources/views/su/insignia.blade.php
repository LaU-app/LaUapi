@extends('layouts.app-su')

@section('title', 'Insignias')

@section('view-contenido')
    @php
        $inp = 'block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition';
        $lbl = 'block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400';
        // [valor, fondo del círculo, anillo al seleccionar]
        $swatches = [
            ['blue', 'bg-blue-500', 'ring-blue-200 dark:ring-blue-900'],
            ['green', 'bg-green-500', 'ring-green-200 dark:ring-green-900'],
            ['yellow', 'bg-yellow-400', 'ring-yellow-200 dark:ring-yellow-900'],
            ['purple', 'bg-purple-500', 'ring-purple-200 dark:ring-purple-900'],
            ['red', 'bg-red-500', 'ring-red-200 dark:ring-red-900'],
        ];
    @endphp

    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER (buscador + nueva insignia) ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center flex-1 min-w-0">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-3">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <div
                    class="flex items-center gap-3 bg-white dark:bg-gray-800 px-4 h-[50px] rounded-full w-full max-w-[380px]">
                    <i class="fas fa-search text-slate-500 dark:text-gray-400"></i>
                    <input type="text" id="badge-search" placeholder="Buscar insignia..."
                        class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                </div>
            </div>

            <button type="button" onclick="toggleModal('create-badge-modal')"
                class="btn-g h-[46px] px-4 md:px-5 rounded-full text-sm font-medium text-white border border-app-dark flex items-center gap-2 hover:opacity-90 transition whitespace-nowrap">
                <i class="fas fa-plus"></i><span class="hidden md:inline">Nueva Insignia</span><span
                    class="md:hidden">Nueva</span>
            </button>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            <div class="pt-1">
                <h1 class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                    Librería de Insignias</h1>
                <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2">Los reconocimientos que puedes otorgar a los
                    estudiantes de Lau.</p>
            </div>

            <p class="mt-6 mb-4 text-sm text-slate-500 dark:text-gray-400"><span id="badge-count"
                    class="font-semibold text-slate-800 dark:text-gray-100">{{ count($insignias) }}</span> insignias</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">

                @forelse ($insignias as $insignia)
                    <div class="badge-card card p-5 flex flex-col items-center text-center group"
                        data-search="{{ strtolower($insignia->nombre . ' ' . $insignia->descripcion) }}">

                        {{-- Icono dinámico (clases guardadas en bgicon) --}}
                        <div
                            class="h-16 w-16 rounded-full {{ $insignia->bgicon }} flex items-center justify-center text-3xl ring-4 ring-indigo-50 dark:ring-gray-700 group-hover:scale-110 transition-transform">
                            <i class="{{ $insignia->icono }}"></i>
                        </div>

                        <h3 class="mt-4 text-[17px] font-medium text-slate-900 dark:text-white">{{ $insignia->nombre }}
                        </h3>
                        <p class="mt-1 mb-4 text-xs text-slate-500 dark:text-gray-400 line-clamp-2">
                            {{ $insignia->descripcion ?? 'Sin descripción' }}
                        </p>

                        <div
                            class="flex items-center justify-between w-full pt-4 mt-auto border-t border-slate-100 dark:border-gray-700">
                            <span
                                class="text-[11px] font-semibold text-app-mid dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 px-2.5 py-1 rounded-full"
                                title="Usuarios con esta insignia">
                                <i class="mr-1 fas fa-user"></i> {{ $insignia->users_count ?? 0 }}
                            </span>

                            <div class="flex gap-2">
                                <button type="button" onclick="editInsignia({{ $insignia->id }})" title="Editar"
                                    class="flex items-center justify-center w-9 h-9 text-sm rounded-full border border-slate-200 dark:border-gray-600 text-slate-400 hover:text-app-mid hover:border-app-mid/50 transition-colors">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" title="Eliminar"
                                    class="flex items-center justify-center w-9 h-9 text-sm rounded-full border border-slate-200 dark:border-gray-600 text-slate-400 hover:text-red-500 hover:border-red-300 dark:hover:border-red-700 transition-colors">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    {{-- Estado vacío --}}
                    <div
                        class="col-span-full flex flex-col items-center justify-center p-10 text-slate-400 border-2 border-dashed border-slate-200 dark:border-gray-700 rounded-3xl">
                        <i class="mb-4 fas fa-folder-open fa-3x opacity-50"></i>
                        <p>No hay insignias creadas aún.</p>
                    </div>
                @endforelse

                {{-- Estado vacío del buscador --}}
                <div id="badge-empty" class="hidden col-span-full py-16 text-center text-slate-500 dark:text-gray-400">
                    <i class="mb-3 fas fa-medal fa-2x text-slate-300 dark:text-gray-600"></i>
                    <p class="text-base">No se encontraron insignias.</p>
                </div>
            </div>
        </main>
    </div>

    {{-- ===== MODAL CREAR INSIGNIA ===== --}}
    <div id="create-badge-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="create-badge-title"
        role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('create-badge-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full max-w-2xl bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('create-badge-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                {{-- En móvil la vista previa va arriba (flex-col-reverse) --}}
                <div class="flex flex-col-reverse md:flex-row">

                    {{-- Formulario --}}
                    <div class="w-full md:w-3/5">
                        <div class="px-6 pt-7 pb-5 pr-16 md:pr-6">
                            <h3 id="create-badge-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Crear nueva
                                insignia</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">Así se verá en el perfil de los
                                estudiantes.</p>
                        </div>

                        <form id="badgeForm" action="{{ route('su.insig.create') }}" method="POST">
                            @csrf

                            {{-- Input oculto para el color (bgicon) --}}
                            <input type="hidden" name="bgicon" id="inputBgIcon" value="bg-blue-100 text-blue-600">

                            <div class="px-6 pb-2 space-y-4">
                                <div>
                                    <label class="{{ $lbl }}" for="inputName">Nombre <span
                                            class="text-red-500">*</span></label>
                                    <input type="text" name="nombre" id="inputName" required class="{{ $inp }}"
                                        placeholder="Ej. Super Lector" oninput="updateBadgePreview()">
                                </div>

                                <div>
                                    <label class="{{ $lbl }}">Color</label>
                                    <div class="flex gap-3">
                                        @foreach ($swatches as [$value, $bg, $ring])
                                            <label class="cursor-pointer">
                                                <input type="radio" name="color_selector" value="{{ $value }}"
                                                    class="sr-only peer" {{ $loop->first ? 'checked' : '' }}
                                                    onchange="updateBadgePreview()">
                                                <div
                                                    class="w-9 h-9 rounded-full {{ $bg }} peer-checked:ring-4 {{ $ring }} transition">
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div>
                                    <label class="{{ $lbl }}" for="inputIcon">Icono</label>
                                    <select name="icono" id="inputIcon" class="{{ $inp }}"
                                        onchange="updateBadgePreview()">
                                        <option value="ti ti-mood-check">Mood Check</option>
                                        <option value="fas fa-hands-helping">Mano Amiga</option>
                                        <option value="bx bxs-badge-check">Verificado</option>
                                        <option value="bx bx-crown">Corona</option>
                                        <option value="bx bx-heart">Corazón</option>
                                        <option value="bx bx-book">Libro</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="{{ $lbl }}" for="inputDesc">Descripción corta</label>
                                    <textarea name="descripcion" id="inputDesc" rows="2" oninput="updateBadgePreview()"
                                        placeholder="Breve descripción..."
                                        class="block w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 resize-none focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition"></textarea>
                                </div>
                            </div>

                            <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                                <button type="button" onclick="toggleModal('create-badge-modal')"
                                    class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                                    Cancelar
                                </button>
                                <button type="submit"
                                    class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                                    Crear insignia
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Vista previa --}}
                    <div
                        class="w-full md:w-2/5 bg-slate-50 dark:bg-gray-900/40 px-6 pt-16 pb-6 md:py-8 flex flex-col items-center justify-center text-center">
                        <p
                            class="mb-5 text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">
                            Vista previa</p>

                        <div class="card p-5 w-full max-w-[200px] shadow-xl flex flex-col items-center">
                            <div id="preview-icon-container"
                                class="flex items-center justify-center w-16 h-16 mb-4 text-3xl text-blue-600 transition-colors bg-blue-100 rounded-full ring-4 ring-indigo-50 dark:ring-gray-700">
                                <i id="preview-icon" class="ti ti-mood-check"></i>
                            </div>
                            <h3 id="preview-title"
                                class="text-[17px] font-medium leading-tight text-slate-900 dark:text-white mb-1">Nombre
                            </h3>
                            <p id="preview-desc" class="text-xs text-slate-500 dark:text-gray-400">Descripción...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleModal(id) {
            document.getElementById(id).classList.toggle("hidden");
        }

        function updateBadgePreview() {
            const name = document.getElementById('inputName').value || 'Nombre';
            const desc = document.getElementById('inputDesc').value || 'Descripción...';
            const iconClass = document.getElementById('inputIcon').value;
            const color = document.querySelector('input[name="color_selector"]:checked').value;

            // Textos
            document.getElementById('preview-title').innerText = name;
            document.getElementById('preview-desc').innerText = desc;

            // Icono
            document.getElementById('preview-icon').className = `${iconClass}`;

            // Colores
            const colors = {
                blue: {
                    bg: 'bg-blue-100',
                    text: 'text-blue-600'
                },
                green: {
                    bg: 'bg-green-100',
                    text: 'text-green-600'
                },
                yellow: {
                    bg: 'bg-yellow-100',
                    text: 'text-yellow-600'
                },
                purple: {
                    bg: 'bg-purple-100',
                    text: 'text-purple-600'
                },
                red: {
                    bg: 'bg-red-100',
                    text: 'text-red-600'
                },
            };
            const selected = colors[color];

            document.getElementById('preview-icon-container').className =
                `flex items-center justify-center w-16 h-16 mb-4 text-3xl rounded-full ring-4 ring-indigo-50 dark:ring-gray-700 transition-colors ${selected.bg} ${selected.text}`;

            // Guardamos el string completo: "bg-blue-100 text-blue-600"
            document.getElementById('inputBgIcon').value = `${selected.bg} ${selected.text}`;
        }

        // Buscador de insignias (en el navegador)
        document.addEventListener('DOMContentLoaded', () => {
            updateBadgePreview(); // sincroniza la vista previa con los valores iniciales

            const input = document.getElementById('badge-search');
            const count = document.getElementById('badge-count');
            const empty = document.getElementById('badge-empty');

            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                let visibles = 0;
                document.querySelectorAll('.badge-card').forEach(card => {
                    const match = card.dataset.search.includes(q);
                    card.classList.toggle('hidden', !match);
                    if (match) visibles++;
                });
                count.textContent = visibles;
                empty.classList.toggle('hidden', visibles > 0 || document.querySelectorAll('.badge-card').length === 0);
            });
        });
    </script>
@endsection