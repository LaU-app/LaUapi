@extends('layouts.app-su')

@section('title', 'Comercios verificados')

@section('view-contenido')
    @php
        $statusStyles = [
            'submitted' => 'text-amber-700 bg-amber-50 border-amber-500 dark:text-amber-400 dark:bg-amber-900/30 dark:border-amber-700',
            'approved' => 'text-green-700 bg-green-50 border-green-600 dark:text-green-400 dark:bg-green-900/30 dark:border-green-700',
            'rejected' => 'text-red-600 bg-red-50 border-red-400 dark:text-red-300 dark:bg-red-900/30 dark:border-red-700',
            'suspended' => 'text-slate-600 bg-slate-100 border-slate-300 dark:text-gray-300 dark:bg-gray-700 dark:border-gray-600',
        ];
        $tabs = [
            '' => 'Todas',
            'submitted' => 'En revisión',
            'approved' => 'Aprobadas',
            'rejected' => 'Requieren cambios',
            'suspended' => 'Suspendidas',
        ];
        // [etiqueta, valor, icono, color del icono]
        $stats = [
            ['En revisión', $counts['submitted'] ?? 0, 'fas fa-hourglass-half', 'text-amber-500 bg-amber-50 dark:bg-amber-900/20'],
            ['Aprobados', $counts['approved'] ?? 0, 'fas fa-circle-check', 'text-green-500 bg-green-50 dark:bg-green-900/20'],
            ['Cobrando con PayPal', $withPaypal, 'fa-brands fa-paypal', 'text-indigo-500 bg-indigo-50 dark:bg-indigo-900/20'],
            ['Requieren cambios', $counts['rejected'] ?? 0, 'fas fa-pen-to-square', 'text-rose-500 bg-rose-50 dark:bg-rose-900/20'],
        ];
    @endphp

    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER (buscador: se envía por GET) ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center flex-1 min-w-0">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden mr-3">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <form method="GET"
                    class="flex items-center gap-3 bg-white dark:bg-gray-800 px-4 h-[50px] rounded-full w-full max-w-[380px]">
                    <input type="hidden" name="estado" value="{{ $status }}">
                    <i class="fas fa-search text-slate-500 dark:text-gray-400"></i>
                    <input type="text" name="q" value="{{ $search }}"
                        placeholder="Comercio, razón social o NIT"
                        class="text-sm bg-transparent outline-none w-full placeholder-slate-500 dark:placeholder-gray-400 text-slate-800 dark:text-gray-100">
                </form>
            </div>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            <div class="pt-1">
                <h1 class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                    Comercios verificados</h1>
                <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2 max-w-3xl">Revisa los datos legales antes de
                    otorgar el distintivo de LaU. Solo los comercios aprobados pueden conectar PayPal y cobrar en el
                    Marketplace.</p>
            </div>

            {{-- Estadísticas --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-6 mb-6">
                @foreach ($stats as $i => [$label, $value, $icon, $tone])
                    @if ($i === 0)
                        <div class="tex-hi text-white p-5 rounded-3xl flex items-center gap-4 shadow-md">
                            <span
                                class="flex items-center justify-center flex-shrink-0 w-12 h-12 text-lg rounded-2xl bg-white/15"><i
                                    class="{{ $icon }}"></i></span>
                            <div>
                                <p class="text-3xl font-medium leading-none">{{ $value }}</p>
                                <p class="mt-1 text-xs text-white/80">{{ $label }}</p>
                            </div>
                        </div>
                    @else
                        <div class="card p-5 flex items-center gap-4">
                            <span
                                class="flex items-center justify-center flex-shrink-0 w-12 h-12 text-lg rounded-2xl {{ $tone }}"><i
                                    class="{{ $icon }}"></i></span>
                            <div>
                                <p class="text-3xl font-medium leading-none text-slate-900 dark:text-white">
                                    {{ $value }}</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">{{ $label }}</p>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Pestañas por estado (enlaces: filtran en el servidor) --}}
            <nav class="mb-4 overflow-x-auto no-scrollbar">
                <div class="inline-flex p-1.5 bg-white dark:bg-gray-800 rounded-full">
                    @foreach ($tabs as $value => $label)
                        <a href="{{ route('su.comercios', array_filter(['estado' => $value, 'q' => $search])) }}"
                            class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition no-underline
                            {{ (string) $status === (string) $value ? 'btn-g text-white' : 'text-slate-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </nav>

            {{-- ===== TABLA (escritorio) ===== --}}
            <div class="hidden md:block card overflow-hidden">
                <div class="overflow-x-auto custom-scrollbar">
                    <table class="w-full text-left whitespace-nowrap">
                        <thead>
                            <tr
                                class="text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500 border-b border-slate-100 dark:border-gray-700">
                                <th class="px-6 py-4 font-medium">Comercio</th>
                                <th class="px-6 py-4 font-medium">Razón social / NIT</th>
                                <th class="px-6 py-4 font-medium">Enviada</th>
                                <th class="px-6 py-4 font-medium">Verificación</th>
                                <th class="px-6 py-4 font-medium"><i class="mr-1 fa-brands fa-paypal"></i>PayPal</th>
                                <th class="px-6 py-4 font-medium text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-100 dark:divide-gray-700">
                            @forelse ($verifications as $verification)
                                @php $store = $verification->store; @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            @if ($store->logo_url)
                                                <img src="{{ $store->logo_url }}" alt=""
                                                    class="object-cover w-11 h-11 rounded-2xl">
                                            @else
                                                <span
                                                    class="flex items-center justify-center font-bold w-11 h-11 rounded-2xl bg-indigo-50 text-app-mid dark:bg-indigo-900/40 dark:text-indigo-300">{{ strtoupper(mb_substr($store->name, 0, 1)) }}</span>
                                            @endif
                                            <div>
                                                <p class="font-medium text-slate-900 dark:text-gray-100">
                                                    {{ $store->name }}</p>
                                                <p class="text-xs text-slate-500">
                                                    {{ '@' . ($store->user->username ?? '—') }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-slate-700 dark:text-gray-200">
                                            {{ $verification->legal_name }}</p>
                                        <p class="font-mono text-xs text-slate-500">{{ $verification->nit }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 dark:text-gray-400">
                                        {{ $verification->submitted_at?->diffForHumans() ?? '—' }}</td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex text-[11px] font-semibold px-2 py-0.5 rounded border {{ $statusStyles[$verification->status] ?? '' }}">{{ $verification->status_label }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($store->paypal_status === 'enabled')
                                            <span class="text-xs font-semibold text-green-600 dark:text-green-400"><i
                                                    class="mr-1 fa-brands fa-paypal"></i>Cobrando</span>
                                        @elseif ($store->paypal_status === 'pending')
                                            <span class="text-xs font-semibold text-amber-600 dark:text-amber-400"><i
                                                    class="mr-1 fa-brands fa-paypal"></i>Conectando</span>
                                        @else
                                            <span class="text-xs text-slate-400"><i class="mr-1 fa-brands fa-paypal"></i>Sin conectar</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <a href="{{ route('su.comercios.show', $verification) }}"
                                            class="btn-g inline-flex items-center gap-2 h-[38px] px-5 rounded-full text-xs font-medium text-white border border-app-dark hover:opacity-90 transition no-underline">
                                            Revisar <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-16 text-center">
                                        <i class="mb-3 text-4xl fas fa-store text-slate-300 dark:text-gray-600"></i>
                                        <p class="font-medium text-slate-600 dark:text-gray-300">No hay solicitudes en esta
                                            vista</p>
                                        <p class="text-sm text-slate-400">Los comercios se registran desde la app:
                                            Marketplace → Vender como comercio verificado.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ===== TARJETAS (móvil) ===== --}}
            <div class="md:hidden space-y-3">
                @forelse ($verifications as $verification)
                    @php $store = $verification->store; @endphp
                    <div class="card p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center min-w-0 gap-3">
                                @if ($store->logo_url)
                                    <img src="{{ $store->logo_url }}" alt=""
                                        class="flex-shrink-0 object-cover w-11 h-11 rounded-2xl">
                                @else
                                    <span
                                        class="flex items-center justify-center flex-shrink-0 font-bold w-11 h-11 rounded-2xl bg-indigo-50 text-app-mid dark:bg-indigo-900/40 dark:text-indigo-300">{{ strtoupper(mb_substr($store->name, 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0">
                                    <p class="font-medium truncate text-slate-900 dark:text-gray-100">{{ $store->name }}
                                    </p>
                                    <p class="text-xs truncate text-slate-500">{{ '@' . ($store->user->username ?? '—') }}
                                    </p>
                                </div>
                            </div>
                            <span
                                class="flex-shrink-0 text-[11px] font-semibold px-2 py-0.5 rounded border {{ $statusStyles[$verification->status] ?? '' }}">{{ $verification->status_label }}</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-3 mt-3 text-sm border-t border-slate-100 dark:border-gray-700">
                            <div class="min-w-0">
                                <p class="text-[11px] uppercase tracking-wider text-slate-400">Razón social / NIT</p>
                                <p class="font-medium truncate text-slate-700 dark:text-gray-200">
                                    {{ $verification->legal_name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $verification->nit }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wider text-slate-400">Enviada</p>
                                <p class="text-slate-600 dark:text-gray-300">
                                    {{ $verification->submitted_at?->diffForHumans() ?? '—' }}</p>
                                <p class="mt-1 text-xs">
                                    @if ($store->paypal_status === 'enabled')
                                        <span class="font-semibold text-green-600 dark:text-green-400"><i
                                                class="mr-1 fa-brands fa-paypal"></i>Cobrando</span>
                                    @elseif ($store->paypal_status === 'pending')
                                        <span class="font-semibold text-amber-600 dark:text-amber-400"><i
                                                class="mr-1 fa-brands fa-paypal"></i>Conectando</span>
                                    @else
                                        <span class="text-slate-400"><i class="mr-1 fa-brands fa-paypal"></i>Sin conectar</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('su.comercios.show', $verification) }}"
                            class="btn-g mt-4 flex items-center justify-center gap-2 w-full h-[46px] rounded-full text-sm font-medium text-white border border-app-dark hover:opacity-90 transition no-underline">
                            Revisar <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                @empty
                    <div class="card py-12 px-6 text-center">
                        <i class="mb-3 text-4xl fas fa-store text-slate-300 dark:text-gray-600"></i>
                        <p class="font-medium text-slate-600 dark:text-gray-300">No hay solicitudes en esta vista</p>
                        <p class="text-sm text-slate-400">Los comercios se registran desde la app: Marketplace → Vender como
                            comercio verificado.</p>
                    </div>
                @endforelse
            </div>

            {{-- Paginación --}}
            @if ($verifications->hasPages())
                <div class="mt-4 card px-5 py-3">{{ $verifications->links() }}</div>
            @endif
        </main>
    </div>
@endsection