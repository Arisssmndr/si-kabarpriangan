@php
    $tone = $tone ?? 'blue';
    $styles = match ($tone) {
        'amber' => [
            'wrap'  => 'bg-white border-slate-200 border-l-4 border-l-amber-500',
            'icon'  => 'text-amber-600',
            'title' => 'text-slate-900',
            'msg'   => 'text-slate-600',
            'badge' => 'bg-amber-50 text-amber-800 border-amber-200',
        ],
        'rose' => [
            'wrap'  => 'bg-white border-slate-200 border-l-4 border-l-rose-500',
            'icon'  => 'text-rose-600',
            'title' => 'text-slate-900',
            'msg'   => 'text-slate-600',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
        ],
        'slate' => [
            'wrap'  => 'bg-white border-slate-200 border-l-4 border-l-slate-400',
            'icon'  => 'text-slate-500',
            'title' => 'text-slate-800',
            'msg'   => 'text-slate-500',
            'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
        ],
        default => [
            'wrap'  => 'bg-white border-slate-200 border-l-4 border-l-kp-blue-600',
            'icon'  => 'text-kp-blue-600',
            'title' => 'text-slate-900',
            'msg'   => 'text-slate-600',
            'badge' => 'bg-kp-blue-50 text-kp-blue-700 border-kp-blue-200',
        ],
    };
@endphp

<div class="border rounded-xl px-4 py-3 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $styles['wrap'] }}">
    <div class="flex items-center gap-3 min-w-0">
        <span class="inline-flex items-center justify-center shrink-0 {{ $styles['icon'] }}">
            @if($tone === 'blue')
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" /></svg>
            @elseif($tone === 'amber')
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            @elseif($tone === 'rose')
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            @else
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            @endif
        </span>
        <div class="min-w-0">
            <div class="text-sm font-bold leading-snug {{ $styles['title'] }}">{{ $title }}</div>
            @if(!empty($message))
                <div class="text-xs mt-0.5 {{ $styles['msg'] }}">{{ $message }}</div>
            @endif
        </div>
    </div>

    @if(!empty($badge))
        <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-xs font-mono font-semibold shrink-0 {{ $styles['badge'] }}">
            {{ $badge }}
        </span>
    @endif
</div>
