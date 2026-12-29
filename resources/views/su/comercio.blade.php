@extends('layouts.app-su')

@section('title', $verification->store->name)

@section('view-contenido')
    @php
        $store = $verification->store;
        $statusStyles = [
            'submitted' => 'text-amber-700 bg-amber-50 border-amber-500 dark:text-amber-400 dark:bg-amber-900/30 dark:border-amber-700',
            'approved' => 'text-green-700 bg-green-50 border-green-600 dark:text-green-400 dark:bg-green-900/30 dark:border-green-700',
            'rejected' => 'text-red-600 bg-red-50 border-red-400 dark:text-red-300 dark:bg-red-900/30 dark:border-red-700',
            'suspended' => 'text-slate-600 bg-slate-100 border-slate-300 dark:text-gray-300 dark:bg-gray-700 dark:border-gray-600',
        ];
        $field = 'text-[11px] uppercase tracking-wider font-medium text-slate-400 dark:text-gray-500';
        $areaCls = 'block w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-gray-600 bg-slate-50 dark:bg-gray-800/60 text-sm text-slate-800 dark:text-gray-100 placeholder-slate-400 resize-none focus:outline-none focus:ring-2 transition';
        $merchant = $store->paypal_merchant_id;
    @endphp

    <div class="flex-1 flex flex-col gap-4 overflow-hidden min-w-0 p-3 lg:p-0">

        {{-- ===== HEADER ===== --}}
        <header
            class="bg-app-base dark:bg-gray-900 rounded-[2rem] px-4 md:px-5 py-3 flex items-center justify-between gap-3 shadow-sm flex-shrink-0 transition-colors duration-300">
            <div class="flex items-center gap-3 min-w-0">
                <button id="open-sidebar-button" class="text-slate-500 dark:text-gray-200 focus:outline-none lg:hidden">
                    <i class="fas fa-bars fa-2x"></i>
                </button>
                <a href="{{ route('su.comercios') }}" title="Volver"
                    class="flex items-center justify-center flex-shrink-0 w-[46px] h-[46px] rounded-full bg-white dark:bg-gray-800 text-slate-600 dark:text-gray-300 hover:text-app-mid transition no-underline">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h2 class="text-xl md:text-2xl font-medium truncate text-slate-900 dark:text-white">{{ $store->name }}</h2>
                <span
                    class="hidden sm:inline-flex flex-shrink-0 text-[11px] font-semibold px-2 py-0.5 rounded border {{ $statusStyles[$verification->status] ?? '' }}">{{ $verification->status_label }}</span>
            </div>
        </header>

        {{-- ===== CONTENIDO ===== --}}
        <main
            class="flex-1 overflow-x-hidden overflow-y-auto custom-scrollbar bg-app-base dark:bg-gray-900 rounded-[2rem] shadow-sm p-4 md:p-5 transition-colors duration-300">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">

                {{-- ===== Datos legales ===== --}}
                <section class="xl:col-span-2 space-y-4">

                    <div class="card p-5 md:p-6">
                        <div class="flex items-center gap-4 mb-6">
                            @if ($store->logo_url)
                                <img src="{{ $store->logo_url }}" alt=""
                                    class="object-cover flex-shrink-0 w-16 h-16 rounded-2xl ring-4 ring-indigo-50 dark:ring-gray-700">
                            @else
                                <span
                                    class="flex items-center justify-center flex-shrink-0 w-16 h-16 text-2xl font-bold rounded-2xl bg-indigo-50 text-app-mid dark:bg-indigo-900/40 dark:text-indigo-300 ring-4 ring-indigo-50 dark:ring-gray-700">{{ strtoupper(mb_substr($store->name, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <p class="text-lg font-medium text-slate-900 dark:text-white">
                                    {{ $verification->legal_name }}</p>
                                <p class="text-sm text-slate-500 dark:text-gray-400">
                                    {{ \App\Models\StoreVerification::BUSINESS_TYPES[$verification->business_type] ?? $verification->business_type }}
                                    · {{ $store->category->name ?? 'Sin categoría' }}</p>
                                <p class="mt-1 text-xs break-words text-slate-400">Cuenta LaU:
                                    {{ $store->user->name ?? '—' }} ({{ '@' . ($store->user->username ?? '—') }} ·
                                    {{ $store->user->email ?? '—' }})</p>
                            </div>
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5 text-sm">
                            <div>
                                <dt class="{{ $field }}">NIT</dt>
                                <dd class="mt-1 font-mono text-slate-800 dark:text-gray-100">{{ $verification->nit }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $field }}">NRC</dt>
                                <dd class="mt-1 font-mono text-slate-800 dark:text-gray-100">
                                    {{ $verification->nrc ?: 'No aplica' }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $field }}">Representante legal</dt>
                                <dd class="mt-1 text-slate-800 dark:text-gray-100">
                                    {{ $verification->legal_representative }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $field }}">Dirección</dt>
                                <dd class="mt-1 text-slate-800 dark:text-gray-100">{{ $verification->address }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $field }}">Correo de contacto</dt>
                                <dd class="mt-1"><a href="mailto:{{ $verification->contact_email }}"
                                        class="break-all text-app-mid dark:text-app-light hover:underline">{{ $verification->contact_email }}</a>
                                </dd>
                            </div>
                            <div>
                                <dt class="{{ $field }}">Teléfono</dt>
                                <dd class="mt-1 text-slate-800 dark:text-gray-100">{{ $verification->contact_phone }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="{{ $field }}">Sitio web o redes</dt>
                                <dd class="mt-1">
                                    @if ($verification->website)
                                        <a href="{{ $verification->website }}" target="_blank"
                                            rel="noopener noreferrer"
                                            class="break-all text-app-mid dark:text-app-light hover:underline">{{ $verification->website }}</a>
                                    @else
                                        <span class="text-slate-400">No indicó</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="{{ $field }}">Qué venderá a estudiantes</dt>
                                <dd class="mt-1 leading-relaxed whitespace-pre-line text-slate-700 dark:text-gray-200">
                                    {{ $verification->offer_description }}</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Documento legal --}}
                    <div class="card p-5 md:p-6 flex flex-col sm:flex-row sm:items-center gap-4">
                        <span
                            class="flex items-center justify-center flex-shrink-0 w-12 h-12 text-xl rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light"><i
                                class="fas fa-file-shield"></i></span>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-slate-900 dark:text-white">Documento legal</p>
                            <p class="text-sm text-slate-500 dark:text-gray-400">
                                {{ $verification->document_original_name ?: 'Sin documento' }} · Verifica que coincidan
                                razón social, NIT y representante.</p>
                        </div>
                        @if ($verification->has_document)
                            <a href="{{ route('su.comercios.document', $verification) }}"
                                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto h-[46px] px-5 rounded-full border border-app-dark/70 dark:border-gray-500 text-sm font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition no-underline">
                                <i class="fas fa-download"></i> Descargar
                            </a>
                        @endif
                    </div>

                    {{-- Métricas --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="card p-5">
                            <p class="{{ $field }}">Productos activos</p>
                            <p class="mt-1 text-3xl font-medium text-slate-900 dark:text-white">{{ $productsCount }}</p>
                        </div>
                        <div class="card p-5">
                            <p class="{{ $field }}">Ventas pagadas</p>
                            <p class="mt-1 text-3xl font-medium text-slate-900 dark:text-white">{{ $sales['count'] }}</p>
                        </div>
                        <div class="tex-hi text-white p-5 rounded-3xl shadow-md">
                            <p class="text-[11px] uppercase tracking-wider font-medium text-white/70">Monto cobrado</p>
                            <p class="mt-1 text-3xl font-medium">${{ number_format((float) $sales['total'], 2) }}</p>
                        </div>
                    </div>
                </section>

                {{-- ===== Decisión y PayPal ===== --}}
                <aside class="space-y-4">

                    {{-- Decisión de LaU --}}
                    <div class="card p-5 md:p-6">
                        <h3 class="text-lg font-medium text-slate-900 dark:text-white">Decisión de LaU</h3>
                        <p class="mt-0.5 mb-4 text-xs text-slate-500 dark:text-gray-400">Enviada
                            {{ $verification->submitted_at?->format('d/m/Y H:i') ?? '—' }}</p>

                        @if ($verification->reviewed_at)
                            <div class="p-4 mb-4 text-sm rounded-2xl bg-slate-50 dark:bg-gray-800/60">
                                <p class="text-slate-600 dark:text-gray-300"><b>{{ $verification->status_label }}</b> por
                                    {{ $verification->reviewed_by }}</p>
                                <p class="text-xs text-slate-400">{{ $verification->reviewed_at->format('d/m/Y H:i') }}
                                </p>
                                @if ($verification->review_notes)
                                    <p class="mt-2 whitespace-pre-line text-slate-700 dark:text-gray-200">
                                        {{ $verification->review_notes }}</p>
                                @endif
                            </div>
                        @endif

                        @if ($verification->status !== 'approved')
                            <form method="POST" action="{{ route('su.comercios.approve', $verification) }}"
                                class="mb-4 space-y-3">
                                @csrf
                                <textarea name="notes" rows="2" placeholder="Nota interna (opcional)"
                                    class="{{ $areaCls }} focus:ring-green-500 focus:border-transparent"></textarea>
                                <button type="submit"
                                    class="w-full h-[50px] rounded-full bg-green-600 hover:bg-green-700 text-white font-medium text-base transition active:scale-95">
                                    <i class="mr-2 fas fa-circle-check"></i>Aprobar y otorgar distintivo
                                </button>
                            </form>
                        @endif

                        @if (in_array($verification->status, ['submitted', 'approved'], true))
                            <details class="group">
                                <summary
                                    class="flex items-center justify-between py-2 text-sm font-medium list-none cursor-pointer text-slate-600 dark:text-gray-300">
                                    {{ $verification->status === 'approved' ? 'Suspender comercio' : 'Pedir correcciones' }}
                                    <i class="text-xs transition fas fa-chevron-down group-open:rotate-180"></i>
                                </summary>
                                <form method="POST"
                                    action="{{ $verification->status === 'approved' ? route('su.comercios.suspend', $verification) : route('su.comercios.reject', $verification) }}"
                                    class="pt-2 space-y-3">
                                    @csrf
                                    <textarea name="notes" rows="3" required minlength="10"
                                        placeholder="{{ $verification->status === 'approved' ? 'Motivo de la suspensión' : 'Qué debe corregir el comercio (lo verá en la app)' }}"
                                        class="{{ $areaCls }} focus:ring-rose-500 focus:border-transparent"></textarea>
                                    <button type="submit"
                                        class="w-full h-[46px] rounded-full border border-rose-300 dark:border-rose-700 text-rose-600 dark:text-rose-300 font-medium text-sm hover:bg-rose-50 dark:hover:bg-rose-900/20 transition">
                                        {{ $verification->status === 'approved' ? 'Suspender' : 'Devolver con observaciones' }}
                                    </button>
                                </form>
                            </details>
                        @endif
                    </div>

                    {{-- PayPal --}}
                    <div class="card p-5 md:p-6">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <h3 class="flex items-center gap-3 text-lg font-medium text-slate-900 dark:text-white">
                                <span
                                    class="flex items-center justify-center w-10 h-10 text-lg rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-app-mid dark:text-app-light"><i
                                        class="fa-brands fa-paypal"></i></span>
                                PayPal
                            </h3>
                            @if ($store->paypal_status === 'enabled')
                                <span
                                    class="text-[11px] font-semibold px-2 py-0.5 rounded border text-green-700 bg-green-50 border-green-600 dark:text-green-400 dark:bg-green-900/30 dark:border-green-700">Cobrando</span>
                            @elseif ($store->paypal_status === 'pending')
                                <span
                                    class="text-[11px] font-semibold px-2 py-0.5 rounded border text-amber-700 bg-amber-50 border-amber-500 dark:text-amber-400 dark:bg-amber-900/30 dark:border-amber-700">Conexión
                                    pendiente</span>
                            @else
                                <span
                                    class="text-[11px] font-semibold px-2 py-0.5 rounded border text-slate-600 bg-slate-100 border-slate-300 dark:text-gray-300 dark:bg-gray-700 dark:border-gray-600">Sin
                                    conectar</span>
                            @endif
                        </div>

                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500 dark:text-gray-400">Merchant ID</dt>
                                <dd class="font-mono text-slate-800 dark:text-gray-100">
                                    {{ $merchant ? substr($merchant, 0, 4) . '••••' . substr($merchant, -3) : '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500 dark:text-gray-400">Última consulta</dt>
                                <dd class="text-slate-800 dark:text-gray-100">
                                    {{ $store->paypal_checked_at?->diffForHumans() ?? 'Nunca' }}</dd>
                            </div>
                        </dl>

                        <p class="mt-4 text-xs leading-relaxed text-slate-400">El comercio conecta su cuenta desde la app
                            después de la aprobación. PayPal es la fuente de verdad: LaU confirma que puede recibir
                            pagos, que su correo está confirmado y que otorgó permisos antes de cada cobro.</p>

                        @if ($store->paypal_tracking_id)
                            <form method="POST" action="{{ route('su.comercios.paypal', $verification) }}"
                                class="mt-4">
                                @csrf
                                <button type="submit"
                                    class="btn-g w-full h-[50px] rounded-full text-base font-medium text-white border border-app-dark hover:opacity-90 transition active:scale-95">
                                    <i class="mr-2 fas fa-rotate"></i>Consultar PayPal ahora
                                </button>
                            </form>
                        @endif
                    </div>
                </aside>
            </div>
        </main>
    </div>
@endsection