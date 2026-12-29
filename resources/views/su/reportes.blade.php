@extends('layouts.app-su')

@section('title', 'Reportes')

@section('view-contenido')
    @php
        $totalReportes = method_exists($reportes, 'total') ? $reportes->total() : $reportes->count();
        $btnBase = 'flex items-center justify-center w-9 h-9 text-sm rounded-full border transition-colors';
    @endphp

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
                    <input type="text" id="report-search" placeholder="Buscar reporte..."
                        class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                </div>
            </div>
            <span
                class="hidden md:inline-block px-4 py-2 text-xs font-semibold text-white rounded-full btn-g whitespace-nowrap">Total:
                {{ $totalReportes }}</span>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            <div class="pt-1">
                <h1 class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                    Gestión de Denuncias</h1>
                <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2">Revisa y toma acciones sobre los reportes
                    generados por los usuarios.</p>
            </div>

            {{-- Filtros --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mt-6 mb-4">
                <div class="inline-flex p-1.5 bg-white dark:bg-gray-800 rounded-full">
                    <button type="button" data-filter="all" onclick="setReportFilter('all')"
                        class="report-pill px-4 py-1.5 text-sm font-medium rounded-full btn-g text-white transition">Todos</button>
                    <button type="button" data-filter="pendiente" onclick="setReportFilter('pendiente')"
                        class="report-pill px-4 py-1.5 text-sm font-medium rounded-full text-slate-600 dark:text-gray-300 transition">Pendientes</button>
                    <button type="button" data-filter="resuelto" onclick="setReportFilter('resuelto')"
                        class="report-pill px-4 py-1.5 text-sm font-medium rounded-full text-slate-600 dark:text-gray-300 transition">Resueltos</button>
                </div>
                <p class="text-sm text-slate-500 dark:text-gray-400"><span id="report-count"
                        class="font-semibold text-slate-800 dark:text-gray-100">{{ $reportes->count() }}</span> en esta
                    página</p>
            </div>

            {{-- ===== TABLA (escritorio) ===== --}}
            <div class="hidden md:block card overflow-hidden">
                <div class="overflow-x-auto custom-scrollbar">
                    <table id="reports-table" class="w-full text-left whitespace-nowrap">
                        <thead>
                            <tr
                                class="text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500 border-b border-slate-100 dark:border-gray-700">
                                <th class="px-6 py-4 font-medium">Reportador</th>
                                <th class="px-6 py-4 font-medium">Reportado</th>
                                <th class="px-6 py-4 font-medium">Motivo</th>
                                <th class="px-6 py-4 font-medium">Fecha</th>
                                <th class="px-6 py-4 font-medium">Estado</th>
                                <th class="px-6 py-4 font-medium text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-100 dark:divide-gray-700">

                            @forelse ($reportes as $reporte)
                                @php
                                    $pendiente = strtolower($reporte->estado) === 'pendiente';
                                    $searchText = strtolower(
                                        ($reporte->reporter->name ?? '') . ' ' . ($reporte->reporter->email ?? '') . ' ' .
                                        ($reporte->reportedUser->name ?? '') . ' ' . ($reporte->reportedUser->email ?? '') . ' ' .
                                        ($reporte->motivo ?? '') . ' ' . ($reporte->descripcion ?? ''),
                                    );
                                @endphp
                                <tr class="report-row hover:bg-slate-50 dark:hover:bg-gray-700/50 transition-colors"
                                    data-status="{{ $pendiente ? 'pendiente' : 'resuelto' }}"
                                    data-search="{{ $searchText }}">

                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div
                                                class="flex items-center justify-center w-10 h-10 mr-3 text-xs font-bold text-app-mid dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 rounded-full">
                                                {{ strtoupper(mb_substr($reporte->reporter->name ?? '?', 0, 2)) }}
                                            </div>
                                            <div>
                                                <p class="font-medium text-slate-900 dark:text-gray-100">
                                                    {{ $reporte->reporter->name ?? 'Usuario Eliminado' }}</p>
                                                <p class="text-xs text-slate-500">{{ $reporte->reporter->email ?? 'N/A' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div
                                                class="flex items-center justify-center w-10 h-10 mr-3 text-xs font-bold text-red-600 dark:text-red-300 bg-red-50 dark:bg-red-900/30 rounded-full">
                                                {{ strtoupper(mb_substr($reporte->reportedUser->name ?? '?', 0, 2)) }}
                                            </div>
                                            <div>
                                                <p class="font-medium text-slate-900 dark:text-gray-100">
                                                    {{ $reporte->reportedUser->name ?? 'Usuario Eliminado' }}</p>
                                                <p class="text-xs text-slate-500">
                                                    {{ $reporte->reportedUser->email ?? 'N/A' }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        <p class="font-medium text-slate-800 dark:text-gray-200">
                                            {{ $reporte->motivo ?? 'Reporte' }}</p>
                                        <p class="w-40 text-xs truncate text-slate-500"
                                            title="{{ $reporte->descripcion }}">
                                            {{ $reporte->descripcion ?? 'Sin descripción extra' }}</p>
                                    </td>

                                    <td class="px-6 py-4 text-slate-600 dark:text-gray-400">
                                        {{ $reporte->created_at->format('d M Y') }}<br>
                                        <span class="text-xs text-slate-400">{{ $reporte->created_at->format('h:i A') }}</span>
                                    </td>

                                    <td class="px-6 py-4">
                                        @if ($pendiente)
                                            <span
                                                class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/30 border border-amber-500 dark:border-amber-700 px-2 py-0.5 rounded">
                                                <i class="fas fa-clock"></i> Pendiente
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-green-700 dark:text-green-400 bg-green-50 dark:bg-green-900/30 border border-green-600 dark:border-green-700 px-2 py-0.5 rounded">
                                                <i class="fas fa-check-circle"></i> Resuelto
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" title="Ver detalles"
                                                class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-app-mid dark:text-app-light hover:bg-indigo-50 dark:hover:bg-indigo-900/30">
                                                <i class="fas fa-eye"></i>
                                            </button>

                                            @if ($pendiente)
                                                <button type="button" title="Resolver / Aprobar"
                                                    class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/30">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button type="button" title="Desestimar / Rechazar"
                                                    class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            @else
                                                <button type="button" title="Ver historial"
                                                    class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-slate-400 hover:text-app-mid dark:hover:text-app-light">
                                                    <i class="fas fa-history"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-16 text-center text-slate-500 dark:text-gray-400">
                                        <i class="mb-3 fas fa-clipboard-check fa-3x text-slate-300 dark:text-gray-600"></i>
                                        <p>No hay reportes registrados en el sistema.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ===== TARJETAS (móvil) ===== --}}
            <div class="md:hidden space-y-3">
                @forelse ($reportes as $reporte)
                    @php
                        $pendiente = strtolower($reporte->estado) === 'pendiente';
                        $searchText = strtolower(
                            ($reporte->reporter->name ?? '') . ' ' . ($reporte->reporter->email ?? '') . ' ' .
                            ($reporte->reportedUser->name ?? '') . ' ' . ($reporte->reportedUser->email ?? '') . ' ' .
                            ($reporte->motivo ?? '') . ' ' . ($reporte->descripcion ?? ''),
                        );
                    @endphp
                    <div class="report-row card p-4" data-status="{{ $pendiente ? 'pendiente' : 'resuelto' }}"
                        data-search="{{ $searchText }}">

                        <div class="flex items-center justify-between mb-3">
                            @if ($pendiente)
                                <span
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/30 border border-amber-500 dark:border-amber-700 px-2 py-0.5 rounded">
                                    <i class="fas fa-clock"></i> Pendiente
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-green-700 dark:text-green-400 bg-green-50 dark:bg-green-900/30 border border-green-600 dark:border-green-700 px-2 py-0.5 rounded">
                                    <i class="fas fa-check-circle"></i> Resuelto
                                </span>
                            @endif
                            <span class="text-xs text-slate-400">{{ $reporte->created_at->format('d M Y, h:i A') }}</span>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center">
                                <div
                                    class="flex items-center justify-center flex-shrink-0 w-10 h-10 mr-3 text-xs font-bold text-app-mid dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 rounded-full">
                                    {{ strtoupper(mb_substr($reporte->reporter->name ?? '?', 0, 2)) }}</div>
                                <div class="min-w-0">
                                    <p class="text-[11px] uppercase tracking-wider text-slate-400">Reportador</p>
                                    <p class="text-sm font-medium truncate text-slate-900 dark:text-gray-100">
                                        {{ $reporte->reporter->name ?? 'Usuario Eliminado' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <div
                                    class="flex items-center justify-center flex-shrink-0 w-10 h-10 mr-3 text-xs font-bold text-red-600 dark:text-red-300 bg-red-50 dark:bg-red-900/30 rounded-full">
                                    {{ strtoupper(mb_substr($reporte->reportedUser->name ?? '?', 0, 2)) }}</div>
                                <div class="min-w-0">
                                    <p class="text-[11px] uppercase tracking-wider text-slate-400">Reportado</p>
                                    <p class="text-sm font-medium truncate text-slate-900 dark:text-gray-100">
                                        {{ $reporte->reportedUser->name ?? 'Usuario Eliminado' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 mt-3 border-t border-slate-100 dark:border-gray-700">
                            <p class="text-sm font-medium text-slate-800 dark:text-gray-200">
                                {{ $reporte->motivo ?? 'Reporte' }}</p>
                            <p class="text-xs text-slate-500 line-clamp-2">
                                {{ $reporte->descripcion ?? 'Sin descripción extra' }}</p>
                        </div>

                        <div class="flex items-center justify-end gap-2 mt-3">
                            <button type="button" title="Ver detalles"
                                class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-app-mid dark:text-app-light">
                                <i class="fas fa-eye"></i>
                            </button>
                            @if ($pendiente)
                                <button type="button" title="Resolver / Aprobar"
                                    class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-green-600 dark:text-green-400">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button type="button" title="Desestimar / Rechazar"
                                    class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-red-600 dark:text-red-400">
                                    <i class="fas fa-times"></i>
                                </button>
                            @else
                                <button type="button" title="Ver historial"
                                    class="{{ $btnBase }} border-slate-200 dark:border-gray-600 text-slate-400">
                                    <i class="fas fa-history"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="card py-12 text-center text-slate-500 dark:text-gray-400">
                        <i class="mb-3 fas fa-clipboard-check fa-3x text-slate-300 dark:text-gray-600"></i>
                        <p>No hay reportes registrados en el sistema.</p>
                    </div>
                @endforelse
            </div>

            {{-- Sin resultados del buscador / filtro --}}
            <div id="report-empty" class="hidden py-12 text-center text-slate-500 dark:text-gray-400">
                <i class="mb-3 fas fa-search fa-2x text-slate-300 dark:text-gray-600"></i>
                <p class="text-base">No se encontraron reportes.</p>
            </div>

            {{-- Paginación --}}
            @if ($reportes->hasPages())
                <div class="mt-4 card px-5 py-3">
                    {{ $reportes->links() }}
                </div>
            @endif
        </main>
    </div>

    <script>
        let reportFilter = 'all';

        function applyReportFilters() {
            const q = (document.getElementById('report-search').value || '').trim().toLowerCase();
            let visibles = 0;

            document.querySelectorAll('.report-row').forEach(row => {
                const okStatus = reportFilter === 'all' || row.dataset.status === reportFilter;
                const okSearch = row.dataset.search.includes(q);
                const show = okStatus && okSearch;
                row.classList.toggle('hidden', !show);
            });

            // Se cuenta con las filas de la tabla (hay una por cada tarjeta móvil)
            document.querySelectorAll('#reports-table .report-row').forEach(row => {
                if (!row.classList.contains('hidden')) visibles++;
            });

            document.getElementById('report-count').textContent = visibles;
            const total = document.querySelectorAll('#reports-table .report-row').length;
            document.getElementById('report-empty').classList.toggle('hidden', !(total > 0 && visibles === 0));
        }

        function setReportFilter(filter) {
            reportFilter = filter;
            document.querySelectorAll('.report-pill').forEach(btn => {
                const active = btn.dataset.filter === filter;
                btn.classList.toggle('btn-g', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-slate-600', !active);
                btn.classList.toggle('dark:text-gray-300', !active);
            });
            applyReportFilters();
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('report-search').addEventListener('input', applyReportFilters);
        });
    </script>
@endsection