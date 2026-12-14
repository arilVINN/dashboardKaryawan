@if (auth()->user()?->isDirektur())
    @include('component_direktur.sidebar')
@else
<aside id="sidebar"
       class="w-64 flex flex-col h-screen shrink-0 bg-gradient-to-b from-[#044564] from-50% to-[#19A7CE] transition-all duration-150 ease-in-out">

    <div class="h-16 flex items-center justify-between px-4 bg-white rounded-bl-3xl border-b border-r border-slate-200 shrink-0 box-border overflow-hidden">

        <div class="sidebar-text flex items-center gap-2.5 overflow-hidden transition-all duration-150">
            <img src="{{ asset('gambar/silindo.png') }}" alt="Logo" class="w-10 h-10 object-contain shrink-0">
            <div class="flex flex-col leading-tight whitespace-nowrap">
                <h1 class="text-sm font-bold text-[#2A4B6A] tracking-wide">PT SILINDO</h1>
                <p class="text-[9px] font-medium text-[#1CA4BA] tracking-tight">PT SINERGI ILMIAH INDONESIA</p>
            </div>
        </div>

        <button type="button" id="btn-sidebar-toggle" class="p-1.5 text-[#2A4B6A] hover:bg-slate-100 rounded-lg transition shrink-0 cursor-pointer mx-auto">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>
    </div>

    <nav class="flex-1 p-3 space-y-2 overflow-y-auto sidebar-scroll">
        <a href="{{ url('/') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ (request()->is('/') || request()->is('dashboard*')) ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Dashboard</span>
        </a>

@php
    $sidebarUser = auth()->user();
    $hasPesanBaru = $sidebarUser ? \App\Support\UnreadBadge::hasNewPesan($sidebarUser) : false;
    $hasTugasBaru = $sidebarUser ? \App\Support\UnreadBadge::hasNewTugas($sidebarUser) : false;
@endphp
        <a href="{{ url('/staff/kehadiran') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('staff/kehadiran*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Kehadiran Saya</span>
        </a>

        @if (auth()->user()?->karyawan?->isLegal())
            @php
                $legalPendingCount = \App\Models\SuratPeringatan::query()
                    ->where('legal_karyawan_id_karyawan', auth()->user()->karyawan->id_karyawan)
                    ->where('status', 'diteruskan_legal')
                    ->count();
            @endphp
            <a href="{{ url('/legal/kehadiran') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('legal/kehadiran*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <span class="sidebar-text whitespace-nowrap transition-all duration-150">Monitoring Kehadiran</span>
                {{-- Surat Peringatan Legal tidak punya menu sendiri: diakses
                     lewat kartu "SP Menunggu" pada halaman kehadiran. --}}
                @if ($legalPendingCount > 0)
                    <span class="ml-auto rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-bold text-white sidebar-text" title="{{ $legalPendingCount }} SP menunggu">{{ $legalPendingCount }}</span>
                @endif
            </a>
        @endif

        <a href="{{ url('/tugas') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('tugas*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <rect x="3" y="4" width="6" height="6" rx="1" stroke="currentColor" stroke-width="2"></rect>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5h8M13 12h8M13 19h8M3 17l2 2 4-4"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Tugas</span>
            @if ($hasTugasBaru)
                <span class="ml-auto w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
            @endif
        </a>

        <a href="{{ url('/kalender') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('kalender') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Kalender</span>
        </a>

        <a href="{{ url('/jurnal') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('jurnal*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">To Do Harian</span>
        </a>

        @if (\App\Support\ContentCalendarAccess::allows(auth()->user()))
<a href="{{ url('/kalender-konten') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('kalender-konten*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                <path d="M12 11.2l.85 1.95 1.95.85-1.95.85L12 16.8l-.85-1.95-1.95-.85 1.95-.85L12 11.2z" fill="currentColor" stroke="none"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Kalender Konten</span>
        </a>
@endif

        @if (\App\Support\EventTrackingAccess::allows(auth()->user()))
        <a href="{{ url('/tracking-event') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('tracking-event*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Tracking Event</span>
        </a>
        @endif

        @if (\App\Support\BookTrackingAccess::allows(auth()->user()))
        <a href="{{ url('/tracking-buku') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('tracking-buku*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Tracking Buku</span>
        </a>
        @endif

        @if (\App\Support\JournalTrackingAccess::allows(auth()->user()))
        <a href="{{ url('/tracking-jurnal') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('tracking-jurnal*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Data Jurnal</span>
        </a>
        @endif

        <a href="{{ url('/pesan') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('pesan*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Pesan & Informasi</span>
            @if ($hasPesanBaru)
                <span class="ml-auto w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
            @endif
        </a>

        <a href="{{ url('/staff/suratIzin') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('staff/suratIzin*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 15 2 2 4-4" />
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Surat Izin</span>
        </a>

        <a href="{{ url('/pusat-data') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('pusat-data*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Pusat Arsip & Data</span>
        </a>

        <a href="{{ url('/strukturOrganisasi') }}"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->is('strukturOrganisasi*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21">
                </path>
            </svg>
            <span class="sidebar-text whitespace-nowrap transition-all duration-150">Struktur Organisasi</span>
        </a>

        @if (auth()->user()?->isCindyFinanceStaff())
            <div class="mt-3 pt-3.5 pb-1 border-t border-white/40">
                <p class="px-3 text-[11px] font-bold uppercase tracking-widest text-white sidebar-text">Keuangan Divisi</p>
            </div>

            <a href="{{ route('staff.pengajuanDana') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('staff.pengajuanDana*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                <span class="sidebar-text whitespace-nowrap transition-all duration-150">Pengajuan Dana</span>
            </a>

            <a href="{{ route('staff.penerimaanDana') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('staff.penerimaanDana*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3" />
                </svg>
                <span class="sidebar-text whitespace-nowrap transition-all duration-150">Penerimaan Dana</span>
            </a>

            <a href="{{ route('staff.catatanKeuangan') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('staff.catatanKeuangan*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                </svg>
                <span class="sidebar-text whitespace-nowrap transition-all duration-150">Catatan Keuangan</span>
            </a>

            <a href="{{ route('staff.laporanLabaRugi') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('staff.laporanLabaRugi*') ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="sidebar-text whitespace-nowrap transition-all duration-150">Laporan Laba / Rugi</span>
            </a>
        @endif

        @if (auth()->user()?->isKadivFinance())
            @include('components.finance-sidebar-menu')
        @endif

    </nav>
</aside>


<script>
(function () {
    const sidebar = document.getElementById('sidebar');
    const btnToggle = document.getElementById('btn-sidebar-toggle');
    const texts = document.querySelectorAll('.sidebar-text');
    const sidebarStorageKey = 'sidebar-collapsed';

    function setSidebarCollapsed(collapsed) {
        sidebar.classList.toggle('w-64', !collapsed);
        sidebar.classList.toggle('w-20', collapsed);
        texts.forEach(el => el.classList.toggle('hidden', collapsed));
    }

    if (btnToggle && sidebar) {
        setSidebarCollapsed(localStorage.getItem(sidebarStorageKey) === 'true');

        btnToggle.addEventListener('click', function () {
            const collapsed = !sidebar.classList.contains('w-20');
            setSidebarCollapsed(collapsed);
            localStorage.setItem(sidebarStorageKey, String(collapsed));
        });
    }
})();
</script>
@endif
