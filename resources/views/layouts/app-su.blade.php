<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="theme-color" content="">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('img/icon.svg') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Instrument Sans"', 'Inter', 'sans-serif']
                    },
                    colors: {
                        app: {
                            canvas: '#e6e8f2',
                            base: '#f5f6fb',
                            card: '#fcfcff',
                            dark: '#312e81',
                            mid: '#4f46e5',
                            light: '#818cf8'
                        }
                    }
                }
            }
        }
    </script>

    @stack('styles')
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css" />
    <title>Lau -- @yield('title', 'Panel')</title>
    @vite(['resources/js/script-lau.js'])

    <script>
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia(
                '(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <meta name="csrf-token" content="{{ csrf_token() }}">
    @livewireStyles()
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Instrument Sans', 'Inter', sans-serif;
            letter-spacing: -0.015em;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* ===== Animaciones ===== */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in,
        .view-transition {
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .animate-slide-in-right {
            animation: slideInRight 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .animate-slide-out-right {
            animation: slideOutRight 0.4s ease-in forwards;
        }

        /* ===== Scrollbar personalizado ===== */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 20px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #4b5563;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: #6366f1;
        }

        .custom-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }

        .dark .custom-scrollbar {
            scrollbar-color: #4b5563 transparent;
        }

        .preview-bg {
            background-color: #f3f4f6;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 20px 20px;
        }

        .dark .preview-bg {
            background-color: #111827;
            background-image: radial-gradient(#374151 1px, transparent 1px);
        }

        /* ===== Autofill ===== */
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px white inset !important;
            -webkit-text-fill-color: #111827 !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .dark input:-webkit-autofill,
        .dark input:-webkit-autofill:hover,
        .dark input:-webkit-autofill:focus,
        .dark input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px #1f2937 inset !important;
            -webkit-text-fill-color: #ffffff !important;
            caret-color: white;
        }

        /* ===== Componentes del diseño Fernly ===== */
        .card {
            background: #fcfcff;
            border-radius: 1.5rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
            transition: background-color .3s;
        }

        .dark .card {
            background: #1e2235;
        }

        .tex {
            background-color: #1e1b4b;
            background-image: repeating-linear-gradient(-35deg, rgba(255, 255, 255, .045) 0 1px, transparent 1px 9px),
                radial-gradient(circle at top right, rgba(255, 255, 255, .06), transparent 45%);
        }

        .tex-hi {
            background-color: #3730a3;
            background-image: repeating-linear-gradient(-35deg, rgba(255, 255, 255, .06) 0 1px, transparent 1px 9px),
                linear-gradient(135deg, #4338ca, #312e81);
        }

        .btn-g {
            background: linear-gradient(180deg, #4f46e5, #312e81);
        }

        .hatch {
            background: repeating-linear-gradient(-45deg, #fff 0 3px, #8f969a 3px 4.5px);
            border: 1px solid #9aa1a5;
        }

        .dark .hatch {
            background: repeating-linear-gradient(-45deg, #232842 0 3px, #6b7580 3px 4.5px);
            border-color: #6b7580;
        }
    </style>
</head>

<body
    class="bg-app-canvas text-slate-800 dark:bg-gray-950 dark:text-gray-100 antialiased transition-colors duration-300">

    <!-- Alertas -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 flex flex-col gap-3 w-full max-w-sm pointer-events-none">
        {{-- Alerta de exito --}}
        @if (session('success'))
            <div id="toast-success"
                class="toast-alert pointer-events-auto bg-white dark:bg-gray-800 border-l-4 border-green-500 rounded-xl shadow-2xl overflow-hidden transform transition-all hover:scale-105 duration-300 flex items-start p-4 animate-slide-in-right">
                <div class="flex-shrink-0">
                    <div
                        class="h-8 w-8 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center text-green-500">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="ml-3 w-0 flex-1 pt-0.5">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">¡Éxito!</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ session('success') }}</p>
                </div>
                <div class="ml-4 flex-shrink-0 flex">
                    <button onclick="closeToast(this.closest('.toast-alert'))"
                        class="bg-white dark:bg-gray-800 rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif
        {{-- Alerta de validación --}}
        @if ($errors->any())
            <div
                class="toast-alert pointer-events-auto bg-white dark:bg-gray-800 border-l-4 border-yellow-500 rounded-xl shadow-2xl overflow-hidden transform transition-all hover:scale-105 duration-300 flex items-start p-4 animate-slide-in-right">
                <div class="flex-shrink-0">
                    <div
                        class="h-8 w-8 rounded-full bg-yellow-100 dark:bg-yellow-900/30 flex items-center justify-center text-yellow-500">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                </div>
                <div class="ml-3 w-0 flex-1 pt-0.5">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">¡Aviso!</p>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        <ul class="list-disc pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <div class="ml-4 flex-shrink-0 flex">
                    <button onclick="closeToast(this.closest('.toast-alert'))"
                        class="bg-white dark:bg-gray-800 rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif
        {{-- Alerta de error --}}
        @if (session('error'))
            <div id="toast-error"
                class="toast-alert pointer-events-auto bg-white dark:bg-gray-800 border-l-4 border-red-500 rounded-xl shadow-2xl overflow-hidden transform transition-all hover:scale-105 duration-300 flex items-start p-4 animate-slide-in-right">
                <div class="flex-shrink-0">
                    <div
                        class="h-8 w-8 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center text-red-500">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                </div>
                <div class="ml-3 w-0 flex-1 pt-0.5">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">Error</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ session('error') }}</p>
                </div>
                <div class="ml-4 flex-shrink-0 flex">
                    <button onclick="closeToast(this.closest('.toast-alert'))"
                        class="bg-white dark:bg-gray-800 rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif
    </div>
    <!-- fin alerta -->

    @php
        // Menú lateral: mismas rutas de siempre, definidas una sola vez.
        // [ruta, [patrones para marcar activo], icono, texto]
        $nav = [
            ['label' => null, 'items' => [['su.dash', ['su.dash'], 'fa-chart-line', 'Dashboard']]],
            [
                'label' => 'Académico',
                'items' => [
                    ['su.uni', ['su.uni'], 'fa-university', 'Universidades'],
                    ['su.uni.ca', ['su.uni.ca'], 'fa-book', 'Carreras'],
                ],
            ],
            [
                'label' => 'Comunidad',
                'items' => [
                    ['su.insig', ['su.insig'], 'fa-medal', 'Insignias'],
                    ['su.ads', ['su.ads'], 'fa-bullhorn', 'Anuncios'],
                    ['su.usuarios', ['su.usuarios', 'su.info'], 'fa-users', 'Usuarios'],
                ],
            ],
            [
                'label' => 'Marketplace',
                'items' => [
                    ['su.comercios', ['su.comercios*'], 'fa-store', 'Comercios'],
                    ['su.decisiones', ['su.decisiones'], 'fa-wand-magic-sparkles', 'Compra inteligente'],
                ],
            ],
            [
                'label' => 'Gestión',
                'items' => [
                    ['su.reportes', ['su.reportes'], 'fa-file-alt', 'Reportes'],
                    ['su.updates.index', ['su.updates.*'], 'fa-sync-alt', 'Actualización'],
                ],
            ],
        ];
        $reportesPendientes = \App\Models\Reporte::where('estado', 'pendiente')->count();
        $comerciosPendientes = \App\Models\StoreVerification::where('status', 'submitted')->count();
        $adminSu = Auth::guard('super')->user();
    @endphp

    <div class="flex h-screen overflow-hidden relative gap-4 p-0 lg:p-4">

        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-40 w-[260px] bg-app-base dark:bg-gray-900 text-slate-800 dark:text-gray-100 flex flex-col justify-between py-6 shadow-xl lg:shadow-sm rounded-r-[2rem] lg:rounded-[2rem] transform -translate-x-full transition-transform duration-300 ease-in-out lg:relative lg:translate-x-0 lg:z-auto flex-shrink-0">

            <div class="flex-1 min-h-0 flex flex-col">
                <div class="flex items-center justify-center px-6 mb-4">
                    <img src="https://res.cloudinary.com/dtmemrt1j/image/upload/v1764889353/Frame_1_3_hz7gdd.png"
                        alt="Lau Logo" class="h-14 w-auto object-contain transition-transform hover:scale-105">
                </div>

                <nav class="flex-1 overflow-y-auto no-scrollbar">
                    @foreach ($nav as $group)
                        @if ($group['label'])
                            <p
                                class="text-[11px] font-medium uppercase tracking-wider mt-5 mb-1 px-7 text-indigo-400">
                                {{ $group['label'] }}</p>
                        @endif
                        <ul class="text-[15px] font-medium">
                            @foreach ($group['items'] as [$route, $patterns, $icon, $text])
                                @php $active = Route::is(...$patterns); @endphp
                                <li class="relative flex items-center h-[45px]">
                                    @if ($active)
                                        <span class="absolute left-0 top-0 w-[5px] h-full bg-[#4f46e5] rounded-r-md"></span>
                                    @endif
                                    <a href="{{ route($route) }}"
                                        class="flex items-center w-full h-full px-7 transition
                                        {{ $active
                                            ? 'text-slate-900 dark:text-white'
                                            : 'text-slate-500 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/5' }}">
                                        <i
                                            class="fas {{ $icon }} w-6 {{ $active ? 'text-app-mid dark:text-app-light' : '' }}"></i>
                                        <span>{{ $text }}</span>
                                        @if ($route === 'su.reportes')
                                            <span
                                                class="ml-auto bg-app-dark text-white text-[11px] font-bold px-2 py-0.5 rounded-md">{{ $reportesPendientes }}</span>
                                        @endif
                                        @if ($route === 'su.comercios' && $comerciosPendientes > 0)
                                            <span
                                                class="ml-auto bg-amber-400 text-indigo-950 text-[11px] font-bold px-2 py-0.5 rounded-md">{{ $comerciosPendientes }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </nav>
            </div>

            <div class="px-5 pt-4 space-y-3">
                <button id="theme-toggle"
                    class="flex items-center justify-center w-full px-4 py-2.5 text-sm font-medium text-slate-600 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-xl hover:bg-slate-100 dark:hover:bg-gray-700 transition-colors">
                    <i id="theme-icon" class="fas fa-moon mr-2"></i>
                    <span id="theme-text">Modo Oscuro</span>
                </button>

                <div class="tex text-white p-3 rounded-3xl flex items-center relative group">
                    <div class="flex items-center flex-1 min-w-0">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($adminSu->name ?? 'Admin') }}&background=random"
                            class="h-10 w-10 rounded-full shrink-0">
                        <div class="ml-3 overflow-hidden">
                            <p class="text-sm font-medium text-white truncate">
                                {{ $adminSu->name ?? 'Administrador' }}</p>
                            <p class="text-xs text-white/60 truncate">
                                {{ $adminSu->email ?? 'admin@lau.app' }}</p>
                        </div>
                    </div>

                    <form action="{{ route('logoutus') }}" method="POST">
                        @csrf
                        <button
                            class="ml-2 p-2 text-red-300 hover:text-white hover:bg-red-500 rounded-lg transition-all duration-300 opacity-100 lg:opacity-0 lg:group-hover:opacity-100"
                            title="Cerrar Sesión">
                            <i class="fas fa-sign-out-alt fa-lg"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div id="sidebar-backdrop"
            class="fixed inset-0 bg-gray-900 bg-opacity-50 z-30 hidden lg:hidden transition-opacity duration-300">
        </div>

        @yield('view-contenido')

    </div>

    <script>
        // Función para cerrar una alerta específica
        function closeToast(element) {
            if (!element) return;
            element.classList.remove('animate-slide-in-right');
            element.classList.add('animate-slide-out-right');
            setTimeout(() => {
                if (element && element.parentNode) {
                    element.parentNode.removeChild(element);
                }
            }, 400);
        }

        // Cierre automático a los 10 segundos
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.toast-alert').forEach(toast => {
                setTimeout(() => closeToast(toast), 10000);
            });
        });
    </script>
</body>

</html>