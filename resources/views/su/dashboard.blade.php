@extends('layouts.app-su')

@section('title', 'Dashboard')

@section('view-contenido')
    {{-- Icono flecha ↗ reutilizable --}}
    <svg width="0" height="0" class="absolute">
        <defs>
            <symbol id="ar" viewBox="0 0 24 24">
                <path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"
                    stroke-linejoin="round" d="M7 17L17 7M8 7h9v9" />
            </symbol>
        </defs>
    </svg>

    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-5 py-3 flex items-center justify-between shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center min-w-0">
                <button id="open-sidebar-button"
                    class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-4">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <div class="leading-tight min-w-0">
                    <h2 class="text-xl md:text-2xl font-semibold text-slate-900 dark:text-white">Resumen</h2>
                    <p class="hidden md:block text-sm text-slate-500 dark:text-gray-400">Todo lo que pasa en Lau, en un
                        solo lugar.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 md:gap-3">
                <a href="{{ route('su.ads', ['view' => 'create']) }}"
                    class="hidden md:flex btn-g text-white text-sm font-medium px-6 h-[46px] rounded-full items-center gap-2 border border-app-dark no-underline">
                    <i class="fas fa-plus"></i> Crear Anuncio
                </a>
                <a href="{{ route('su.ads', ['view' => 'create']) }}"
                    class="md:hidden btn-g text-white w-[44px] h-[44px] rounded-full flex items-center justify-center">
                    <i class="fas fa-plus"></i>
                </a>
                <button
                    class="relative w-[44px] h-[44px] md:w-[46px] md:h-[46px] rounded-full bg-white dark:bg-gray-800 flex items-center justify-center text-slate-600 dark:text-gray-300 hover:text-slate-900 dark:hover:text-white transition">
                    <i class="fas fa-bell"></i>
                    <span
                        class="absolute top-2 right-2.5 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white dark:border-gray-800"></span>
                </button>
            </div>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 space-y-4 transition-colors duration-300">

            {{-- Tarjetas de estadísticas --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

                {{-- Destacada --}}
                <div class="tex-hi text-white p-5 rounded-3xl flex flex-col justify-between h-[170px] shadow-md">
                    <div class="flex justify-between items-start">
                        <span class="text-lg">Total Usuarios</span>
                        <a href="{{ route('su.usuarios') }}"
                            class="w-[38px] h-[38px] rounded-full bg-white text-app-dark flex items-center justify-center hover:scale-105 transition">
                            <svg class="w-4 h-4">
                                <use href="#ar" />
                            </svg>
                        </a>
                    </div>
                    <div>
                        <h3 class="text-[56px] font-medium leading-none mb-2">{{ $totalUsers }}</h3>
                        <p class="text-[13px] text-white/80">Registrados en la plataforma</p>
                    </div>
                </div>

                <div class="card p-5 flex flex-col justify-between h-[170px]">
                    <div class="flex justify-between items-start">
                        <span class="text-lg text-slate-900 dark:text-white">Universidades</span>
                        <a href="{{ route('su.uni') }}"
                            class="w-[38px] h-[38px] rounded-full border border-slate-800 dark:border-gray-300 text-slate-800 dark:text-gray-200 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-gray-700 transition">
                            <svg class="w-4 h-4">
                                <use href="#ar" />
                            </svg>
                        </a>
                    </div>
                    <div>
                        <h3 class="text-[56px] font-medium leading-none mb-2 text-slate-900 dark:text-white">12</h3>
                        <p class="text-[13px] text-slate-500 dark:text-gray-400">Instituciones registradas</p>
                    </div>
                </div>

                <div class="card p-5 flex flex-col justify-between h-[170px]">
                    <div class="flex justify-between items-start">
                        <span class="text-lg text-slate-900 dark:text-white">Anuncios Activos</span>
                        <a href="{{ route('su.ads') }}"
                            class="w-[38px] h-[38px] rounded-full border border-slate-800 dark:border-gray-300 text-slate-800 dark:text-gray-200 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-gray-700 transition">
                            <svg class="w-4 h-4">
                                <use href="#ar" />
                            </svg>
                        </a>
                    </div>
                    <div>
                        <h3 class="text-[56px] font-medium leading-none mb-2 text-slate-900 dark:text-white">
                            {{ $activeCount }}</h3>
                        <p class="text-[13px] text-slate-500 dark:text-gray-400">Publicados actualmente</p>
                    </div>
                </div>

                <div class="card p-5 flex flex-col justify-between h-[170px]">
                    <div class="flex justify-between items-start">
                        <span class="text-lg text-slate-900 dark:text-white">Reportes Nuevos</span>
                        <a href="{{ route('su.reportes') }}"
                            class="w-[38px] h-[38px] rounded-full border border-slate-800 dark:border-gray-300 text-slate-800 dark:text-gray-200 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-gray-700 transition">
                            <svg class="w-4 h-4">
                                <use href="#ar" />
                            </svg>
                        </a>
                    </div>
                    <div>
                        <h3 class="text-[56px] font-medium leading-none mb-2 text-slate-900 dark:text-white">3</h3>
                        <p class="text-[13px] text-red-600 dark:text-red-400">Pendientes de revisión</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

                {{-- Usuarios recientes --}}
                <div class="lg:col-span-2 card p-5 md:p-6 overflow-hidden">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl text-slate-900 dark:text-white">Usuarios Recientes</h3>
                        <a href="{{ route('su.usuarios') }}"
                            class="text-sm font-medium border border-slate-800 dark:border-gray-300 text-slate-800 dark:text-gray-200 px-4 py-1.5 rounded-full hover:bg-slate-100 dark:hover:bg-gray-700 transition">Ver
                            todos</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[500px]">
                            <thead>
                                <tr
                                    class="text-xs text-slate-400 dark:text-gray-400 border-b border-slate-100 dark:border-gray-700">
                                    <th class="py-3 font-medium">Nombre</th>
                                    <th class="py-3 font-medium">Universidad</th>
                                    <th class="py-3 font-medium">Estado</th>
                                    <th class="py-3 font-medium text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm text-slate-700 dark:text-gray-300">
                                <tr
                                    class="border-b border-slate-50 dark:border-gray-700 hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                    <td class="py-3 font-medium flex items-center">
                                        <img src="https://ui-avatars.com/api/?name=Ana+M&background=EBF4FF&color=7F9CF5&size=36"
                                            class="h-9 w-9 rounded-full mr-3">
                                        Ana Martínez
                                    </td>
                                    <td class="py-3 text-slate-500 dark:text-gray-400">UES</td>
                                    <td class="py-3"><span
                                            class="text-[11px] text-green-700 dark:text-green-300 border border-green-600 dark:border-green-700 bg-green-50 dark:bg-green-900/40 px-2 py-0.5 rounded">Activo</span>
                                    </td>
                                    <td class="py-3 text-right"><button
                                            class="text-slate-400 hover:text-app-mid dark:hover:text-app-light mr-[10px]"><i
                                                class="fas fa-edit"></i></button></td>
                                </tr>
                                <tr
                                    class="border-b border-slate-50 dark:border-gray-700 hover:bg-slate-50 dark:hover:bg-gray-700/50 transition">
                                    <td class="py-3 font-medium flex items-center">
                                        <img src="https://ui-avatars.com/api/?name=Jorge+R&background=FEF2F2&color=F87171&size=36"
                                            class="h-9 w-9 rounded-full mr-3">
                                        Jorge Ruíz
                                    </td>
                                    <td class="py-3 text-slate-500 dark:text-gray-400">Don Bosco</td>
                                    <td class="py-3"><span
                                            class="text-[11px] text-red-600 dark:text-red-300 border border-red-400 dark:border-red-700 bg-red-50 dark:bg-red-900/40 px-2 py-0.5 rounded">Reportado</span>
                                    </td>
                                    <td class="py-3 text-right"><button
                                            class="text-slate-400 hover:text-app-mid dark:hover:text-app-light mr-[10px]"><i
                                                class="fas fa-edit"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Columna derecha --}}
                <div class="flex flex-col gap-4">
                    <div class="card p-5 md:p-6">
                        <h3 class="text-xl text-slate-900 dark:text-white mb-5">Actividad por Universidad</h3>
                        <div class="space-y-4 text-slate-700 dark:text-gray-300">
                            <div>
                                <div class="flex justify-between text-xs mb-1.5"><span>UES</span><span
                                        class="font-bold">45%</span></div>
                                <div class="w-full bg-slate-200 dark:bg-gray-700 rounded-full h-2.5">
                                    <div class="bg-app-dark dark:bg-app-mid h-2.5 rounded-full" style="width: 45%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1.5"><span>UCA</span><span
                                        class="font-bold">30%</span></div>
                                <div class="w-full bg-slate-200 dark:bg-gray-700 rounded-full h-2.5">
                                    <div class="bg-app-mid h-2.5 rounded-full" style="width: 30%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1.5"><span>Don Bosco</span><span
                                        class="font-bold">15%</span></div>
                                <div class="w-full bg-slate-200 dark:bg-gray-700 rounded-full h-2.5">
                                    <div class="bg-app-light h-2.5 rounded-full" style="width: 15%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1.5"><span>Otras</span><span
                                        class="font-bold">10%</span></div>
                                <div class="w-full bg-slate-200 dark:bg-gray-700 rounded-full h-2.5">
                                    <div class="hatch h-2.5 rounded-full" style="width: 10%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tex text-white p-5 rounded-3xl flex-1">
                        <h4 class="text-lg font-medium">💡 Tip Rápido</h4>
                        <p class="text-sm text-white/70 mt-2">Recuerda revisar los reportes pendientes antes de finalizar
                            el día.</p>
                        <a href="{{ route('su.reportes') }}"
                            class="btn-g mt-4 inline-flex w-full items-center justify-center text-white text-sm font-semibold py-2.5 rounded-xl border border-white/10 no-underline">Ver
                            reportes</a>
                    </div>
                </div>
            </div>
        </main>
    </div>
@endsection