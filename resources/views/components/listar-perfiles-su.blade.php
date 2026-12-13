{{-- resources/views/components/listar-perfiles-su.blade.php --}}
{{-- Devuelve SOLO las tarjetas. Se usa en la vista y en la respuesta de su.user.buscar --}}
@forelse ($users as $user)
    @php
        $reportes = $user->reportes_recibidos_count ?? 0;
        $avatar = $user->imagen
            ? asset('perfiles/' . $user->imagen)
            : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&size=128&background=random';
        $verificado = $user->insignias->contains('slug', 'verificado');
        $barColor = $reportes >= 4 ? 'bg-red-500' : ($reportes >= 2 ? 'bg-amber-500' : 'bg-app-mid');
        $barWidth = min($reportes, 5) * 20;
    @endphp

    <div id="btn-{{ $user->id }}" data-reportes="{{ $reportes }}"
        class="user-card card p-5 flex flex-col text-center transition-shadow">

        {{-- Avatar + estado --}}
        <div class="relative mx-auto w-[76px] h-[76px]">
            <img src="{{ $avatar }}" alt="{{ $user->name }}"
                class="w-full h-full rounded-full object-cover ring-4 ring-indigo-50 dark:ring-gray-700">
            <span
                class="absolute bottom-0.5 right-0.5 w-[18px] h-[18px] rounded-full border-[3px] border-white dark:border-[#1e2235] {{ $reportes > 0 ? 'bg-red-500' : 'bg-green-500' }}"
                title="{{ $reportes > 0 ? 'Reportado' : 'Activo' }}"></span>
        </div>

        {{-- Identidad --}}
        <h4 class="mt-3 text-[16px] font-medium text-slate-900 dark:text-white truncate">
            {{ $user->name }}
            @if ($verificado)
                <i title="Estudiante Verificado" class="bx bxs-badge-check text-app-mid dark:text-app-light align-middle"></i>
            @endif
        </h4>
        <p class="text-sm text-slate-500 dark:text-gray-400 truncate">{{ '@' . $user->username }}</p>

        <div class="mt-2 flex justify-center">
            <span
                class="max-w-full truncate text-[11px] text-app-mid dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 px-2.5 py-0.5 rounded-full">
                {{ $user->universidad?->nombre ?? 'Sin universidad' }}
            </span>
        </div>

        <div class="my-4 border-t border-slate-100 dark:border-gray-700"></div>

        {{-- Métricas --}}
        <div class="grid grid-cols-2 gap-2">
            <div>
                <p class="text-lg font-semibold text-slate-900 dark:text-white leading-tight">
                    {{ $user->posts_count ?? 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-gray-400">Posts</p>
            </div>
            <div>
                <p class="text-lg font-semibold text-slate-900 dark:text-white leading-tight">
                    {{ $user->followers_count ?? 0 }}</p>
                <p class="text-xs text-slate-500 dark:text-gray-400">Seguidores</p>
            </div>
        </div>

        {{-- Barra de reportes --}}
        <div class="mt-4">
            <div class="flex justify-between text-xs text-slate-500 dark:text-gray-400 mb-1.5">
                <span>Reportes</span><span>{{ $reportes }}</span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-gray-700">
                <div class="h-1.5 rounded-full {{ $barColor }}" style="width: {{ $barWidth }}%"></div>
            </div>
        </div>

        {{-- Acciones --}}
        <div class="mt-5 grid grid-cols-2 gap-2 mt-auto pt-5">
            <button type="button"
                onclick="openBadgeModal({{ $user->id }}, @json($user->insignias->pluck('id')->values()))"
                class="h-[42px] rounded-full border border-app-dark/70 dark:border-gray-500 text-sm font-medium text-slate-800 dark:text-gray-200 hover:bg-slate-50 dark:hover:bg-gray-700 transition">
                Insignias
            </button>
            <button type="button" onclick="showUser({{ $user->id }})"
                class="btn-g h-[42px] rounded-full text-sm font-medium text-white border border-app-dark hover:opacity-90 transition">
                Perfil
            </button>
        </div>
    </div>
@empty
    <div class="col-span-full py-16 text-center text-slate-500 dark:text-gray-400">
        <i class="fas fa-user-slash fa-2x mb-3 text-slate-300 dark:text-gray-600"></i>
        <p class="text-base">No se encontraron usuarios.</p>
    </div>
@endforelse