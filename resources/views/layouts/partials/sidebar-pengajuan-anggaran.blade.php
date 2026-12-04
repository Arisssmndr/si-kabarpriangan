@php
    $navUser = Auth::user();
    $canPengajuanSidebar = $navUser
        && $navUser->canSubmitPengajuanAnggaran()
        && !$navUser->hasRole(['kasir', 'petugas_inkaso', 'inkaso']);
@endphp

@if($canPengajuanSidebar)
    <div class="space-y-0.5 pt-2">
        <div x-show="!sidebarCollapsed" class="pt-2 pb-1 px-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-200/70">
                {{ $sectionTitle ?? 'Pengajuan Anggaran' }}
            </span>
        </div>
        <div x-show="sidebarCollapsed" class="my-2 border-t border-white/10 mx-2"></div>

        @php $isRabAwal = request()->routeIs('pengajuan-anggaran.rab-awal*'); @endphp
        <a href="{{ route('pengajuan-anggaran.rab-awal') }}"
           :title="sidebarCollapsed ? 'Usulan RAB Awal' : ''"
           class="group flex items-center px-3 py-2 text-xs rounded-xl transition-all duration-150 {{ $isRabAwal ? 'bg-white text-[#0E527B] font-bold shadow-md' : 'text-sky-100 hover:text-white hover:bg-white/10 font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : 'justify-between px-3'">
            <div class="flex items-center gap-2.5 min-w-0" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 transition-colors {{ $isRabAwal ? 'text-[#0E527B]' : 'text-sky-200 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                </svg>
                <span x-show="!sidebarCollapsed" class="truncate">Pengajuan Awal RAB</span>
            </div>
            <span x-show="!sidebarCollapsed" class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $isRabAwal ? 'bg-sky-100 text-[#0E527B]' : 'bg-white/15 text-white' }}">Awal</span>
        </a>

        @php $isPengajuanList = request()->routeIs('pengajuan-anggaran.index') || request()->routeIs('pengajuan-anggaran.voucher'); @endphp
        <a href="{{ route('pengajuan-anggaran.index') }}"
           :title="sidebarCollapsed ? 'Pengajuan Anggaran' : ''"
           class="group flex items-center px-3 py-2 text-xs rounded-xl transition-all duration-150 {{ $isPengajuanList ? 'bg-white text-[#0E527B] font-bold shadow-md' : 'text-sky-100 hover:text-white hover:bg-white/10 font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : 'justify-between px-3'">
            <div class="flex items-center gap-2.5 min-w-0" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 transition-colors {{ $isPengajuanList ? 'text-[#0E527B]' : 'text-sky-200 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                </svg>
                <span x-show="!sidebarCollapsed" class="truncate">Pengajuan Anggaran</span>
            </div>
            <span x-show="!sidebarCollapsed" class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $isPengajuanList ? 'bg-sky-100 text-[#0E527B]' : 'bg-white/15 text-white' }}">RAB</span>
        </a>

        @php $isPengajuanCreate = request()->routeIs('pengajuan-anggaran.create'); @endphp
        <a href="{{ route('pengajuan-anggaran.create') }}"
           :title="sidebarCollapsed ? 'Ajukan Anggaran Baru' : ''"
           class="group flex items-center px-3 py-2 text-xs rounded-xl transition-all duration-150 {{ $isPengajuanCreate ? 'bg-white text-[#0E527B] font-bold shadow-md' : 'text-sky-100 hover:text-white hover:bg-white/10 font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : 'justify-between px-3'">
            <div class="flex items-center gap-2.5 min-w-0" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 transition-colors {{ $isPengajuanCreate ? 'text-[#0E527B]' : 'text-amber-300 group-hover:text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span x-show="!sidebarCollapsed" class="truncate">Ajukan Anggaran</span>
            </div>
            <span x-show="!sidebarCollapsed" class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $isPengajuanCreate ? 'bg-sky-100 text-[#0E527B]' : 'bg-white/15 text-white' }}">Baru</span>
        </a>
    </div>
@endif
