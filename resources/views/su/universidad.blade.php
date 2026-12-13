@extends('layouts.app-su')

@section('title', 'Universidades')

@section('view-contenido')
    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER (buscador + campana) ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center flex-1 min-w-0">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-3">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <div
                    class="flex items-center gap-3 bg-white dark:bg-gray-800 px-4 h-[50px] rounded-full w-full max-w-[380px]">
                    <i class="fas fa-search text-slate-500 dark:text-gray-400"></i>
                    <input type="text" id="uni-search" placeholder="Buscar universidad..."
                        class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                </div>
            </div>
            <button
                class="relative w-[46px] h-[46px] rounded-full bg-white dark:bg-gray-800 flex items-center justify-center text-slate-600 dark:text-gray-300 hover:text-slate-900 dark:hover:text-white transition">
                <i class="fas fa-bell"></i>
                <span
                    class="absolute top-2 right-2.5 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white dark:border-gray-800"></span>
            </button>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-1">
                <div>
                    <h1
                        class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                        Universidades</h1>
                    <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2">Las instituciones registradas en Lau, con
                        sus carreras y alumnos.</p>
                </div>
                <button type="button" onclick="toggleModal('add-university-modal')"
                    class="btn-g text-white text-base font-medium px-7 h-[54px] rounded-full flex items-center justify-center gap-2.5 border border-app-dark hover:opacity-90 transition w-full md:w-auto">
                    <i class="fas fa-plus"></i> Agregar Universidad
                </button>
            </div>

            <p class="mt-6 mb-4 text-sm text-slate-500 dark:text-gray-400"><span id="uni-count"
                    class="font-semibold text-slate-800 dark:text-gray-100">{{ count($universidades) }}</span>
                universidades</p>

            {{-- Rejilla --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4">

                @foreach ($universidades as $uni)
                    @php $color = $uni->color_primario ?? '#4b5563'; @endphp

                    <div class="uni-card card p-5 flex flex-col text-center"
                        data-search="{{ strtolower($uni->nombre . ' ' . $uni->siglas . ' ' . $uni->dominio) }}">

                        {{-- Logo con el color de la universidad --}}
                        <div class="relative mx-auto w-[76px] h-[76px]">
                            <div class="w-full h-full rounded-2xl flex items-center justify-center ring-4 ring-indigo-50 dark:ring-gray-700"
                                style="background-color: {{ $color }}22;">
                                <span class="text-2xl font-bold uppercase" style="color: {{ $color }};">
                                    {{ $uni->siglas ?? substr($uni->nombre, 0, 3) }}
                                </span>
                            </div>
                            <span
                                class="absolute -bottom-1 -right-1 w-[18px] h-[18px] rounded-full border-[3px] border-white dark:border-[#1e2235] bg-green-500"
                                title="Activa"></span>
                        </div>

                        <h3 class="mt-3 text-[16px] font-medium text-slate-900 dark:text-white truncate"
                            title="{{ $uni->nombre }}">{{ $uni->nombre }}</h3>

                        @if ($uni->dominio)
                            <div class="mt-2 flex justify-center">
                                <span
                                    class="max-w-full truncate text-[11px] text-app-mid dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 px-2.5 py-0.5 rounded-full">{{ $uni->dominio }}</span>
                            </div>
                        @endif

                        <div class="my-4 border-t border-slate-100 dark:border-gray-700"></div>

                        {{-- Métricas --}}
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <p class="text-lg font-semibold text-slate-900 dark:text-white leading-tight">
                                    {{ $uni->carreras_count ?? 0 }}</p>
                                <p class="text-xs text-slate-500 dark:text-gray-400">Carreras</p>
                            </div>
                            <div class="border-l border-slate-100 dark:border-gray-700">
                                <p class="text-lg font-semibold text-slate-900 dark:text-white leading-tight">
                                    {{ $uni->alumnos_count ?? 0 }}</p>
                                <p class="text-xs text-slate-500 dark:text-gray-400">Alumnos</p>
                            </div>
                        </div>

                        {{-- Acciones --}}
                        <div class="flex gap-2 mt-auto pt-5">
                            <a href="{{ route('su.uni.ca', ['uni_id' => $uni->id]) }}"
                                class="btn-g flex-1 h-[42px] rounded-full text-sm font-medium text-white border border-app-dark flex items-center justify-center hover:opacity-90 transition no-underline">
                                Ver Carreras
                            </a>

                            <div class="relative inline-block text-left dropdown-container">
                                <button type="button" onclick="toggleDropdown('dropdown-uni-{{ $uni->id }}')"
                                    title="Opciones"
                                    class="w-[42px] h-[42px] flex items-center justify-center rounded-full border border-app-dark/70 dark:border-gray-500 text-slate-700 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition focus:outline-none">
                                    <i class="fas fa-cog"></i>
                                </button>

                                <div id="dropdown-uni-{{ $uni->id }}"
                                    class="hidden origin-bottom-right absolute bottom-full right-0 mb-2 w-48 rounded-xl shadow-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 ring-1 ring-black ring-opacity-5 focus:outline-none z-[100] transition-all duration-200 opacity-0 scale-95">
                                    <div class="py-1" role="menu" aria-orientation="vertical">
                                        <button type="button" onclick="openEditUniModal(this)"
                                            data-url="{{ route('su.uni.update', $uni->id) }}"
                                            data-nombre="{{ $uni->nombre }}" data-siglas="{{ $uni->siglas }}"
                                            data-dominio="{{ $uni->dominio }}" data-color="{{ $uni->color_primario }}"
                                            class="w-full text-left flex items-center px-4 py-2.5 text-sm text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition-colors font-medium"
                                            role="menuitem">
                                            <i class="fas fa-edit mr-3 text-center w-4"></i> Editar
                                        </button>

                                        <div class="border-t border-gray-100 dark:border-gray-700 my-1"></div>

                                        <button type="button"
                                            class="w-full text-left flex items-center px-4 py-2.5 text-sm text-yellow-600 dark:text-yellow-500 hover:bg-yellow-50 dark:hover:bg-yellow-900/30 transition-colors font-medium"
                                            role="menuitem">
                                            <i class="fas fa-ban mr-3 text-center w-4"></i> Desactivar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div id="uni-empty" class="{{ count($universidades) ? 'hidden' : '' }} col-span-full py-16 text-center text-slate-500 dark:text-gray-400">
                    <i class="fas fa-university fa-2x mb-3 text-slate-300 dark:text-gray-600"></i>
                    <p class="text-base">No se encontraron universidades.</p>
                </div>
            </div>
        </main>
    </div>


    {{-- ===== MODAL AGREGAR ===== --}}
    <div id="add-university-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="add-modal-title"
        role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('add-university-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full sm:max-w-lg bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('add-university-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                <form action="{{ route('su.uni.store') }}" method="POST">
                    @csrf

                    {{-- Cabecera con vista previa en vivo --}}
                    <div class="flex items-center gap-4 px-6 pt-7 pb-5 pr-16">
                        <div id="add_previewTile"
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 rounded-2xl ring-4 ring-indigo-50 dark:ring-gray-700 transition-colors"
                            style="background-color: #4F46E522;">
                            <span id="add_previewText" class="text-xl font-bold uppercase"
                                style="color: #4F46E5;">UNI</span>
                        </div>
                        <div class="min-w-0">
                            <h3 id="add-modal-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Agregar universidad</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">Completa los datos de la institución.</p>
                        </div>
                    </div>

                    {{-- Campos --}}
                    <div class="px-6 pb-2 space-y-4">
                        <div>
                            <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="add_nombre">Nombre de la institución <span
                                    class="text-red-500">*</span></label>
                            <input type="text" id="add_nombre" name="nombre" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition"
                                oninput="updateUniPreview('add')" placeholder="Ej. Universidad de El Salvador" required>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="add_siglas">Siglas / Acrónimo</label>
                                <input type="text" id="add_siglas" name="siglas" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition uppercase"
                                    oninput="updateUniPreview('add')" placeholder="Ej. UES">
                            </div>
                            <div>
                                <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="add_dominio">Dominio <span
                                        class="text-red-500">*</span></label>
                                <input type="text" id="add_dominio" name="dominio" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition" placeholder="Ej. ues.edu.sv"
                                    required>
                            </div>
                        </div>

                        <div>
                            <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="add_colorHex">Color primario</label>
                            <div class="flex items-center gap-3">
                                <input type="color" id="add_colorPicker" value="#4F46E5"
                                    class="h-[46px] w-[46px] rounded-xl cursor-pointer border border-slate-200 dark:border-gray-600 p-1 bg-slate-50 dark:bg-gray-800/60"
                                    oninput="syncUniColor('add', 'picker')">
                                <input type="text" id="add_colorHex" name="color_primario" value="#4F46E5"
                                    maxlength="7" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition uppercase" oninput="syncUniColor('add', 'hex')">
                            </div>
                            <div class="flex flex-wrap gap-2 mt-3">
                                @foreach (['#4F46E5', '#0EA5E9', '#16A34A', '#DC2626', '#F59E0B', '#7C3AED', '#0F172A'] as $preset)
                                    <button type="button" onclick="setUniColor('add', '{{ $preset }}')"
                                        title="{{ $preset }}"
                                        class="w-7 h-7 rounded-full border-2 border-white dark:border-[#1e2235] ring-1 ring-slate-200 dark:ring-gray-600 hover:scale-110 transition"
                                        style="background-color: {{ $preset }};"></button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Acciones --}}
                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="toggleModal('add-university-modal')"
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

    {{-- ===== MODAL EDITAR ===== --}}
    <div id="edit-university-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="edit-modal-title"
        role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('edit-university-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full sm:max-w-lg bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('edit-university-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                <form id="edit-uni-form" action="" method="POST">
                    @csrf
                    @method('PUT')

                    {{-- Cabecera con vista previa en vivo --}}
                    <div class="flex items-center gap-4 px-6 pt-7 pb-5 pr-16">
                        <div id="edit_previewTile"
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 rounded-2xl ring-4 ring-indigo-50 dark:ring-gray-700 transition-colors"
                            style="background-color: #4F46E522;">
                            <span id="edit_previewText" class="text-xl font-bold uppercase"
                                style="color: #4F46E5;">UNI</span>
                        </div>
                        <div class="min-w-0">
                            <h3 id="edit-modal-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Editar universidad</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">Actualiza los datos de la institución.</p>
                        </div>
                    </div>

                    {{-- Campos --}}
                    <div class="px-6 pb-2 space-y-4">
                        <div>
                            <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="edit_nombre">Nombre de la institución <span
                                    class="text-red-500">*</span></label>
                            <input type="text" id="edit_nombre" name="nombre" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition"
                                oninput="updateUniPreview('edit')"  required>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="edit_siglas">Siglas / Acrónimo</label>
                                <input type="text" id="edit_siglas" name="siglas" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition uppercase"
                                    oninput="updateUniPreview('edit')" >
                            </div>
                            <div>
                                <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="edit_dominio">Dominio <span
                                        class="text-red-500">*</span></label>
                                <input type="text" id="edit_dominio" name="dominio" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition" 
                                    required>
                            </div>
                        </div>

                        <div>
                            <label class="block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400" for="edit_colorHex">Color primario</label>
                            <div class="flex items-center gap-3">
                                <input type="color" id="edit_colorPicker" value="#4F46E5"
                                    class="h-[46px] w-[46px] rounded-xl cursor-pointer border border-slate-200 dark:border-gray-600 p-1 bg-slate-50 dark:bg-gray-800/60"
                                    oninput="syncUniColor('edit', 'picker')">
                                <input type="text" id="edit_colorHex" name="color_primario" value="#4F46E5"
                                    maxlength="7" class="block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition uppercase" oninput="syncUniColor('edit', 'hex')">
                            </div>
                            <div class="flex flex-wrap gap-2 mt-3">
                                @foreach (['#4F46E5', '#0EA5E9', '#16A34A', '#DC2626', '#F59E0B', '#7C3AED', '#0F172A'] as $preset)
                                    <button type="button" onclick="setUniColor('edit', '{{ $preset }}')"
                                        title="{{ $preset }}"
                                        class="w-7 h-7 rounded-full border-2 border-white dark:border-[#1e2235] ring-1 ring-slate-200 dark:ring-gray-600 hover:scale-110 transition"
                                        style="background-color: {{ $preset }};"></button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Acciones --}}
                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="toggleModal('edit-university-modal')"
                            class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                            Actualizar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // --- MODALES ---
        function toggleModal(modalID) {
            document.getElementById(modalID).classList.toggle("hidden");
        }


        // --- VISTA PREVIA Y COLOR DE LOS MODALES ---
        const UNI_DEFAULT_COLOR = '#4F46E5';
        const isHex = v => /^#[0-9a-f]{6}$/i.test(v);

        function updateUniPreview(p) {
            const nombre = document.getElementById(`${p}_nombre`).value.trim();
            const siglas = document.getElementById(`${p}_siglas`).value.trim();
            let color = document.getElementById(`${p}_colorHex`).value.trim();
            if (!isHex(color)) color = UNI_DEFAULT_COLOR;

            document.getElementById(`${p}_previewTile`).style.backgroundColor = color + '22';
            const txt = document.getElementById(`${p}_previewText`);
            txt.style.color = color;
            txt.textContent = (siglas || nombre.slice(0, 3) || 'UNI').toUpperCase();
        }

        function syncUniColor(p, source) {
            const picker = document.getElementById(`${p}_colorPicker`);
            const hex = document.getElementById(`${p}_colorHex`);
            if (source === 'picker') {
                hex.value = picker.value.toUpperCase();
            } else if (isHex(hex.value)) {
                picker.value = hex.value;
            }
            updateUniPreview(p);
        }

        function setUniColor(p, color) {
            document.getElementById(`${p}_colorPicker`).value = color;
            document.getElementById(`${p}_colorHex`).value = color;
            updateUniPreview(p);
        }

        // Recibe el botón y lee sus data-* (evita romper el JS con comillas en los nombres)
        function openEditUniModal(btn) {
            const d = btn.dataset;

            // 1. Cerrar el menú desplegable antes de abrir el modal
            document.querySelectorAll('[id^="dropdown-uni-"]').forEach(dropdown => {
                if (!dropdown.classList.contains('hidden')) {
                    dropdown.classList.remove('opacity-100', 'scale-100');
                    dropdown.classList.add('opacity-0', 'scale-95');
                    setTimeout(() => dropdown.classList.add('hidden'), 200);
                }
            });

            // 2. URL correcta en el formulario
            document.getElementById('edit-uni-form').action = d.url;

            // 3. Datos actuales en los inputs
            document.getElementById('edit_nombre').value = d.nombre || '';
            document.getElementById('edit_siglas').value = d.siglas || '';
            document.getElementById('edit_dominio').value = d.dominio || '';

            // 4. Color
            const finalColor = d.color || '#4F46E5';
            document.getElementById('edit_colorPicker').value = finalColor;
            document.getElementById('edit_colorHex').value = finalColor;

            // 5. Actualizar la vista previa y abrir modal
            updateUniPreview('edit');
            toggleModal('edit-university-modal');
        }

        // --- DROPDOWN ---
        function toggleDropdown(id) {
            const dropdown = document.getElementById(id);

            document.querySelectorAll('[id^="dropdown-uni-"]').forEach(el => {
                if (el.id !== id) {
                    el.classList.add('hidden');
                    el.classList.remove('opacity-100', 'scale-100');
                }
            });

            if (dropdown.classList.contains('hidden')) {
                dropdown.classList.remove('hidden');
                setTimeout(() => {
                    dropdown.classList.remove('opacity-0', 'scale-95');
                    dropdown.classList.add('opacity-100', 'scale-100');
                }, 10);
            } else {
                dropdown.classList.remove('opacity-100', 'scale-100');
                dropdown.classList.add('opacity-0', 'scale-95');
                setTimeout(() => dropdown.classList.add('hidden'), 200);
            }
        }

        // Cerrar al hacer clic afuera
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.dropdown-container')) {
                document.querySelectorAll('[id^="dropdown-uni-"]').forEach(dropdown => {
                    if (!dropdown.classList.contains('hidden')) {
                        dropdown.classList.remove('opacity-100', 'scale-100');
                        dropdown.classList.add('opacity-0', 'scale-95');
                        setTimeout(() => dropdown.classList.add('hidden'), 200);
                    }
                });
            }
        });

        // --- BUSCADOR (filtra las tarjetas en el navegador) ---
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('uni-search');
            const count = document.getElementById('uni-count');
            const empty = document.getElementById('uni-empty');
            if (!input) return;

            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                let visibles = 0;
                document.querySelectorAll('.uni-card').forEach(card => {
                    const match = card.dataset.search.includes(q);
                    card.classList.toggle('hidden', !match);
                    if (match) visibles++;
                });
                count.textContent = visibles;
                empty.classList.toggle('hidden', visibles > 0);
            });
        });
    </script>
@endsection