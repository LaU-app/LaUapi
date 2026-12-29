@extends('layouts.app-su')

@section('title', 'Actualizaciones de la App')

@section('view-contenido')
    @php
        $inp = 'block w-full h-[46px] px-4 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-app-mid focus:border-transparent transition';
        $lbl = 'block mb-1.5 text-xs font-medium text-slate-500 dark:text-gray-400';
        $activeUpdate = $updates->where('is_active', true)->first();
    @endphp

    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER (buscador + subir versión) ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center flex-1 min-w-0">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-3">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <div
                    class="flex items-center gap-3 bg-white dark:bg-gray-800 px-4 h-[50px] rounded-full w-full max-w-[380px]">
                    <i class="fas fa-search text-slate-500 dark:text-gray-400"></i>
                    <input type="text" id="update-search" placeholder="Buscar versión..."
                        class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                </div>
            </div>

            <button type="button" onclick="toggleModal('upload-update-modal')"
                class="btn-g h-[46px] px-4 md:px-5 rounded-full text-sm font-medium text-white border border-app-dark flex items-center gap-2 hover:opacity-90 transition whitespace-nowrap">
                <i class="fas fa-cloud-upload-alt"></i><span class="hidden md:inline">Subir Versión</span><span
                    class="md:hidden">Subir</span>
            </button>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            <div class="pt-1">
                <h1 class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                    Actualizaciones (OTA)</h1>
                <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2">Las versiones de la app que los usuarios
                    descargan automáticamente.</p>
            </div>

            {{-- SECCIÓN: Versión activa --}}
            <h3
                class="mt-8 mb-3 text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">
                Versión activa en producción</h3>

            @if ($activeUpdate)
                <div
                    class="tex-hi text-white rounded-3xl p-6 md:p-8 shadow-md flex flex-col md:flex-row items-start md:items-center justify-between relative overflow-hidden">
                    <div class="absolute top-0 right-0 -mt-4 -mr-4 text-white opacity-10">
                        <i class="text-9xl fas fa-mobile-alt"></i>
                    </div>

                    <div class="relative z-10 flex items-center gap-5 md:gap-6">
                        <div
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 md:w-20 md:h-20 text-3xl md:text-4xl border rounded-full bg-white/15 border-white/30 backdrop-blur-sm">
                            <i class="bx bx-check-shield"></i>
                        </div>
                        <div>
                            <p class="mb-1 text-sm font-medium text-white/80">Los usuarios están descargando la versión:
                            </p>
                            <h2 class="text-4xl md:text-5xl font-medium tracking-tight">v{{ $activeUpdate->version }}</h2>
                            <p class="mt-2 text-sm text-white/70"><i class="mr-1 far fa-clock"></i> Subida el
                                {{ $activeUpdate->created_at->format('d M, Y \a \l\a\s H:i') }}</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="card p-6 md:p-8 flex items-center gap-4">
                    <div
                        class="flex items-center justify-center flex-shrink-0 w-14 h-14 text-xl text-amber-600 dark:text-amber-400 bg-amber-100 dark:bg-amber-900/30 rounded-2xl">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-medium text-slate-900 dark:text-white">No hay versión activa</h3>
                        <p class="text-sm text-slate-500 dark:text-gray-400">Sube un archivo .zip para activar las
                            actualizaciones automáticas.</p>
                    </div>
                </div>
            @endif

            {{-- SECCIÓN: Historial de versiones --}}
            <h3
                class="mt-8 mb-3 text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">
                Historial de versiones</h3>

            <div class="grid grid-cols-1 gap-3">
                @forelse ($updates->sortByDesc('created_at') as $update)
                    @php
                        $existe = Storage::disk('public')->exists($update->file_path);
                        $pesoMb = $existe ? round(Storage::disk('public')->size($update->file_path) / 1048576, 2) : null;
                    @endphp

                    <div class="update-card card p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
                        data-version="{{ strtolower($update->version) }}">

                        <div class="flex items-center gap-4 min-w-0">
                            <div
                                class="flex items-center justify-center flex-shrink-0 w-12 h-12 text-xl rounded-2xl {{ $update->is_active ? 'bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light' : 'bg-slate-100 dark:bg-gray-700 text-slate-400 dark:text-gray-300' }}">
                                <i class="fas fa-file-archive"></i>
                            </div>
                            <div class="min-w-0">
                                <h4 class="flex items-center gap-2 text-lg font-medium text-slate-900 dark:text-white">
                                    v{{ $update->version }}
                                    @if ($update->is_active)
                                        <span
                                            class="text-[10px] font-semibold uppercase tracking-wider text-green-700 dark:text-green-400 bg-green-50 dark:bg-green-900/30 border border-green-600 dark:border-green-700 px-2 py-0.5 rounded">Activa</span>
                                    @endif
                                </h4>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                    {{ $update->created_at->diffForHumans() }}
                                    @if ($existe)
                                        ({{ $pesoMb }} MB)
                                    @else
                                        <span class="text-red-500">(archivo no encontrado)</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center w-full gap-2 sm:w-auto">
                            @if (!$update->is_active)
                                {{-- Rollback a una versión anterior --}}
                                <form action="{{ route('su.updates.activate', $update->id) }}" method="POST"
                                    class="flex-1 sm:flex-none">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="w-full sm:w-auto h-[46px] px-5 rounded-full border border-app-dark/70 dark:border-gray-500 text-sm font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition flex items-center justify-center gap-2 whitespace-nowrap">
                                        <i class="fas fa-history"></i> Activar (Rollback)
                                    </button>
                                </form>
                            @endif

                            <button type="button"
                                onclick="confirmDelete('{{ route('su.updates.destroy', $update->id) }}', '{{ $update->version }}')"
                                title="Eliminar"
                                class="flex items-center justify-center flex-shrink-0 w-[46px] h-[46px] text-sm rounded-full border border-slate-200 dark:border-gray-600 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 hover:border-red-300 dark:hover:border-red-700 transition-colors {{ $update->is_active ? 'sm:ml-0 ml-auto' : '' }}">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                @empty
                    {{-- Estado vacío --}}
                    <div
                        class="flex flex-col items-center justify-center p-10 text-slate-400 border-2 border-dashed border-slate-200 dark:border-gray-700 rounded-3xl">
                        <i class="mb-4 fas fa-box-open fa-3x opacity-50"></i>
                        <p>No has subido ninguna actualización todavía.</p>
                    </div>
                @endforelse

                <div id="update-empty" class="hidden py-12 text-center text-slate-500 dark:text-gray-400">
                    <i class="mb-3 fas fa-search fa-2x text-slate-300 dark:text-gray-600"></i>
                    <p class="text-base">No se encontraron versiones.</p>
                </div>
            </div>
        </main>
    </div>

    {{-- ===== MODAL SUBIR ACTUALIZACIÓN ===== --}}
    <div id="upload-update-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="upload-title"
        role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" aria-hidden="true"
            onclick="toggleModal('upload-update-modal')"></div>

        <div class="relative flex items-end sm:items-center justify-center min-h-full p-4 pointer-events-none">
            <div
                class="pointer-events-auto relative w-full sm:max-w-md bg-[#fcfcff] dark:bg-[#1e2235] rounded-[2rem] shadow-2xl overflow-hidden fade-in">

                <button type="button" onclick="toggleModal('upload-update-modal')" title="Cerrar"
                    class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-times"></i>
                </button>

                {{-- IMPORTANTE: enctype="multipart/form-data" es obligatorio para subir archivos --}}
                <form action="{{ route('su.updates.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="flex items-center gap-4 px-6 pt-7 pb-5 pr-16">
                        <div
                            class="flex items-center justify-center flex-shrink-0 w-16 h-16 text-2xl rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light ring-4 ring-indigo-50 dark:ring-gray-700">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="upload-title"
                                class="text-2xl font-medium leading-tight text-slate-900 dark:text-white">Subir nueva
                                actualización</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400">Sube el .zip generado por tu comando
                                build en Ionic.</p>
                        </div>
                    </div>

                    <div class="px-6 pb-2 space-y-4">
                        <div>
                            <label class="{{ $lbl }}" for="update_version">Versión (Ej: 1.0.5) <span
                                    class="text-red-500">*</span></label>
                            <input type="text" id="update_version" name="version" required class="{{ $inp }}"
                                placeholder="1.0.0">
                        </div>

                        <div>
                            <label class="{{ $lbl }}">Archivo compilado (.zip) <span
                                    class="text-red-500">*</span></label>
                            <label for="update_file"
                                class="flex flex-col items-center justify-center gap-1 px-4 py-6 text-center transition border-2 border-dashed cursor-pointer rounded-2xl border-slate-300 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 hover:border-app-mid dark:hover:border-app-light">
                                <i class="text-2xl fas fa-file-archive text-app-mid dark:text-app-light"></i>
                                <span id="file-name"
                                    class="text-sm font-medium text-slate-700 dark:text-gray-200">Elige el archivo .zip</span>
                                <span class="text-xs text-slate-400">Haz clic para seleccionarlo</span>
                                <input type="file" id="update_file" name="update_file" accept=".zip" required
                                    class="sr-only" onchange="showFileName(this)">
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="toggleModal('upload-update-modal')"
                            class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="btn-g w-full sm:flex-1 h-[50px] shrink-0 rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition">
                            Subir y activar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== MODAL ELIMINAR ACTUALIZACIÓN ===== --}}
    <div id="delete-modal" class="hidden fixed inset-0 z-50" aria-labelledby="delete-title" role="dialog"
        aria-modal="true">
        <div id="delete-backdrop" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity opacity-0"
            onclick="closeDeleteModal()"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex items-end justify-center min-h-full p-0 text-center sm:items-center sm:p-4">
                <div id="delete-card"
                    class="relative transform overflow-hidden bg-[#fcfcff] dark:bg-[#1e2235] text-left shadow-2xl transition-all w-full sm:max-w-lg rounded-t-[2rem] sm:rounded-[2rem] translate-y-full sm:translate-y-0 sm:scale-95 opacity-0 sm:opacity-100"
                    style="touch-action: none;">

                    <div id="delete-drag-handle"
                        class="flex justify-center w-full pt-3 pb-1 sm:hidden cursor-grab active:cursor-grabbing">
                        <div class="w-12 h-1.5 bg-gray-300 dark:bg-gray-600 rounded-full"></div>
                    </div>

                    <button type="button" onclick="closeDeleteModal()" title="Cerrar"
                        class="absolute z-10 flex items-center justify-center w-10 h-10 rounded-full border-2 border-app-mid text-app-mid dark:text-app-light dark:border-app-light top-4 right-4 hover:bg-indigo-50 dark:hover:bg-gray-700 transition">
                        <i class="fas fa-times"></i>
                    </button>

                    <div class="flex items-center gap-4 px-6 pt-5 sm:pt-7 pb-3 pr-16">
                        <div
                            class="flex items-center justify-center flex-shrink-0 text-2xl text-red-600 w-14 h-14 rounded-2xl bg-red-100 dark:bg-red-900/30 dark:text-red-400">
                            <i class="fas fa-trash"></i>
                        </div>
                        <h3 id="delete-title" class="text-xl font-medium leading-tight text-slate-900 dark:text-white">
                            ¿Eliminar la versión <span id="delete-version-text" class="text-red-500"></span>?</h3>
                    </div>
                    <p class="px-6 pb-2 text-sm text-slate-500 dark:text-gray-400">Esta acción no se podrá deshacer. El
                        archivo .zip será borrado permanentemente de tu servidor VPS.</p>

                    <div class="flex flex-col-reverse sm:flex-row gap-3 px-6 pt-5 pb-6">
                        <button type="button" onclick="closeDeleteModal()"
                            class="w-full sm:flex-1 h-[50px] shrink-0 rounded-full border border-app-dark/70 dark:border-gray-500 text-base font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                            Cancelar
                        </button>
                        {{-- El formulario está vacío; el JS le inyecta la URL --}}
                        <form id="delete-form" action="" method="POST" class="w-full sm:flex-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="w-full h-[50px] rounded-full text-base font-medium text-white bg-red-600 border border-red-600 hover:bg-red-700 active:scale-95 transition">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleModal(id) {
            document.getElementById(id).classList.toggle("hidden");
        }

        // Muestra el nombre del archivo elegido
        function showFileName(input) {
            const label = document.getElementById('file-name');
            label.textContent = input.files && input.files.length ? input.files[0].name : 'Elige el archivo .zip';
        }

        // 1. Abrir cualquier modal animado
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

        // 2. Cerrar el modal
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

                // Si es el de eliminar, limpiamos la acción por seguridad
                if (idName === 'delete') {
                    const form = document.getElementById('delete-form');
                    if (form) form.action = '';
                }
            }, 300);
        }

        // (En tu versión anterior esta función se llamaba pero no estaba definida)
        function closeDeleteModal() {
            closeModal('delete');
        }

        // 3. Preparar y abrir el modal de eliminar
        function confirmDelete(deleteUrl, version) {
            const form = document.getElementById('delete-form');
            if (form) form.action = deleteUrl;

            const versionText = document.getElementById('delete-version-text');
            if (versionText) versionText.innerText = 'v' + version;

            openModal('delete');
        }

        // 4. Swipe (arrastre) en móvil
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

        // 5. Activación + buscador de versiones
        document.addEventListener("DOMContentLoaded", function() {
            enableSwipeDown('delete-card', 'delete-drag-handle', () => closeModal('delete'));

            const input = document.getElementById('update-search');
            const empty = document.getElementById('update-empty');
            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                const cards = document.querySelectorAll('.update-card');
                let visibles = 0;
                cards.forEach(card => {
                    const match = card.dataset.version.includes(q);
                    card.classList.toggle('hidden', !match);
                    if (match) visibles++;
                });
                empty.classList.toggle('hidden', !(cards.length > 0 && visibles === 0));
            });
        });
    </script>
@endsection