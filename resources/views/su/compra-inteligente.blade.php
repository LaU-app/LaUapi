@extends('layouts.app-su')

@section('title', 'Compra inteligente')

@section('view-contenido')
    @php
        $outcomeLabels = [
            'recommendation' => ['Recomendó', 'text-green-700 bg-green-50 border-green-600 dark:text-green-400 dark:bg-green-900/30 dark:border-green-700'],
            'confirm_choice' => ['Pidió confirmar', 'text-amber-700 bg-amber-50 border-amber-500 dark:text-amber-400 dark:bg-amber-900/30 dark:border-amber-700'],
            'over_budget' => ['Fuera de presupuesto', 'text-orange-700 bg-orange-50 border-orange-500 dark:text-orange-300 dark:bg-orange-900/30 dark:border-orange-700'],
            'no_match' => ['Sin coincidencias', 'text-slate-600 bg-slate-100 border-slate-300 dark:text-gray-300 dark:bg-gray-700 dark:border-gray-600'],
            'needs_clarification' => ['Pidió aclaración', 'text-sky-700 bg-sky-50 border-sky-500 dark:text-sky-300 dark:bg-sky-900/30 dark:border-sky-700'],
            'not_a_purchase' => ['No era compra', 'text-slate-600 bg-slate-100 border-slate-300 dark:text-gray-300 dark:bg-gray-700 dark:border-gray-600'],
        ];
        $pct = fn($p) => is_numeric($p) ? round($p * 100) . ' %' : '—';
        $totalBusquedas = $outcomes->sum();

        // [etiqueta, valor, icono]
        $stats = [
            ['Búsquedas', $totalBusquedas, 'fas fa-magnifying-glass'],
            ['Recomendaciones', $outcomes['recommendation'] ?? 0, 'fas fa-thumbs-up'],
            ['Pidió aclarar o confirmar', ($outcomes['needs_clarification'] ?? 0) + ($outcomes['confirm_choice'] ?? 0), 'fas fa-circle-question'],
            ['Terminaron en pago', $paid, 'fa-brands fa-paypal'],
        ];
    @endphp

    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center min-w-0 gap-3">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <span
                    class="inline-flex items-center gap-2 px-4 h-[46px] rounded-full bg-white dark:bg-gray-800 text-sm font-medium text-slate-700 dark:text-gray-200">
                    <i class="fas fa-wand-magic-sparkles text-app-mid dark:text-app-light"></i> Jev · TypeSafe AI
                </span>
            </div>
            <span
                class="hidden md:inline-block px-4 py-2 text-xs font-semibold text-white rounded-full btn-g whitespace-nowrap">Búsquedas:
                {{ $totalBusquedas }}</span>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">

            <div class="pt-1">
                <h1 class="text-3xl md:text-[44px] font-medium text-slate-900 dark:text-white tracking-tight leading-none">
                    Compra inteligente con Jev</h1>
                <p class="text-[15px] text-slate-500 dark:text-gray-400 mt-2 max-w-3xl">Cada búsqueda guarda las
                    probabilidades que devolvió Jev (TypeSafe AI) sobre productos reales y la decisión que tomó el código.
                    Jev no ve precios ni cobra: el presupuesto y los totales los calcula LaU y el pago siempre lo confirma
                    el estudiante en PayPal.</p>
            </div>

            {{-- Estadísticas --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-6 mb-6">
                @foreach ($stats as $i => [$label, $value, $icon])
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
                                class="flex items-center justify-center flex-shrink-0 w-12 h-12 text-lg rounded-2xl text-app-mid dark:text-app-light bg-indigo-50 dark:bg-indigo-900/40"><i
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

            <h3 class="mb-3 text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">Bitácora
                de decisiones</h3>

            {{-- Bitácora --}}
            <div class="space-y-3">
                @forelse ($decisions as $decision)
                    @php
                        [$label, $style] = $outcomeLabels[$decision->outcome] ?? [
                            $decision->outcome,
                            'text-slate-600 bg-slate-100 border-slate-300 dark:text-gray-300 dark:bg-gray-700 dark:border-gray-600',
                        ];
                        $understand = $decision->answers['understand'] ?? [];
                    @endphp

                    <details class="card overflow-hidden group">
                        <summary
                            class="list-none cursor-pointer p-5 flex flex-col md:flex-row md:items-center gap-3 [&::-webkit-details-marker]:hidden">
                            <div class="flex-1 min-w-0">
                                <p class="font-medium truncate text-slate-900 dark:text-gray-100">
                                    “{{ $decision->query }}”</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                    {{ $decision->user->name ?? 'Usuario' }} · {{ $decision->created_at->diffForHumans() }}
                                    · {{ $decision->model }}
                                    @if ($decision->max_budget)
                                        · Presupuesto ${{ number_format((float) $decision->max_budget, 2) }}
                                        ({{ $decision->budget_source === 'field' ? 'campo' : 'mensaje' }})
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="text-[11px] font-semibold px-2 py-0.5 rounded border {{ $style }}">{{ $label }}</span>
                                @if ($decision->order)
                                    <span
                                        class="text-[11px] font-semibold px-2 py-0.5 rounded border text-app-mid bg-indigo-50 border-indigo-300 dark:text-indigo-300 dark:bg-indigo-900/40 dark:border-indigo-700"><i
                                            class="mr-1 fa-brands fa-paypal"></i>{{ $decision->order->code }} ·
                                        ${{ number_format((float) $decision->order->total, 2) }}</span>
                                @endif
                                <i class="text-xs transition fas fa-chevron-down text-slate-400 group-open:rotate-180"></i>
                            </div>
                        </summary>

                        <div class="px-5 pb-5 grid grid-cols-1 lg:grid-cols-2 gap-4 text-sm">
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-gray-800/60">
                                <p
                                    class="mb-2 text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">
                                    Interpretación (Jev)</p>
                                <ul class="space-y-1 text-slate-700 dark:text-gray-200">
                                    <li>Intención de compra:
                                        <b>{{ $pct($understand['purchase_intent']['noul'] ?? null) }}</b></li>
                                    <li>Indica qué producto necesita:
                                        <b>{{ $pct($understand['item_named']['noul'] ?? null) }}</b></li>
                                    @if (isset($understand['category']))
                                        <li>Categoría: <b>{{ $understand['category']['choice'] }}</b>
                                            ({{ $pct($understand['category']['probabilities'][$understand['category']['choice']] ?? null) }})
                                        </li>
                                    @endif
                                    <li>Categoría usada para filtrar: <b>{{ $decision->category_slug ?? 'ninguna' }}</b>
                                    </li>
                                </ul>
                            </div>

                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-gray-800/60">
                                <p
                                    class="mb-2 text-[11px] font-medium tracking-wider uppercase text-slate-400 dark:text-gray-500">
                                    Candidatos reales evaluados</p>
                                @forelse ($decision->candidates as $candidate)
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-0.5 py-1 {{ $decision->recommended_product_id === $candidate['product_id'] ? 'font-bold text-green-700 dark:text-green-300' : 'text-slate-700 dark:text-gray-200' }}">
                                        <span class="truncate">#{{ $candidate['product_id'] }} ·
                                            ${{ number_format((float) $candidate['price'], 2) }}</span>
                                        <span class="text-xs">coincide {{ $pct($candidate['match']) }} · cubre
                                            {{ number_format($candidate['fit'], 1) }}/3 ·
                                            {{ $candidate['within_budget'] === null ? 'sin presupuesto' : ($candidate['within_budget'] ? 'en presupuesto' : 'excede') }}</span>
                                    </div>
                                @empty
                                    <p class="text-slate-400">No llegó a evaluar productos.</p>
                                @endforelse
                            </div>
                        </div>
                    </details>
                @empty
                    <div class="card p-12 text-center">
                        <i class="mb-3 text-4xl fas fa-wand-magic-sparkles text-slate-300 dark:text-gray-600"></i>
                        <p class="font-medium text-slate-600 dark:text-gray-300">Todavía no hay búsquedas</p>
                    </div>
                @endforelse
            </div>

            @if ($decisions->hasPages())
                <div class="mt-4 card px-5 py-3">{{ $decisions->links() }}</div>
            @endif
        </main>
    </div>
@endsection