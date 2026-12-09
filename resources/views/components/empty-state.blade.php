@props([
    'title' => 'Belum ada data',
    'description' => 'Data belum tersedia untuk kriteria filter saat ini.',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-10 px-4 text-center']) }}>
    <div class="w-11 h-11 rounded-lg bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center mb-3">
        @if(isset($icon))
            {{ $icon }}
        @else
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        @endif
    </div>
    <p class="text-sm font-semibold text-slate-900">{{ $title }}</p>
    <p class="text-xs text-slate-500 mt-1 max-w-md">{{ $description }}</p>
    @if(isset($action))
        <div class="mt-4">
            {{ $action }}
        </div>
    @endif
</div>
