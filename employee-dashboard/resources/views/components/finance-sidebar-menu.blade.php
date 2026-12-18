@php
    $permintaanActive = request()->routeIs('kadiv.keuangan.manajemenDana*') || request()->routeIs('kadiv.keuangan.permintaan*') || request()->routeIs('kadiv.keuangan.laporan*');
    $jurnalUmumActive = request()->routeIs('kadiv.keuangan.jurnalUmum*');
    $financeGroups = [
        'ringkasan' => [
            'label' => 'Ringkasan',
            'icon' => 'M3 13.5 9 7.5l4 4 7-7M21 4.5v5h-5',
            'active' => request()->routeIs('kadiv.keuangan') || request()->routeIs('kadiv.keuangan.rekapDivisi*'),
            'links' => [
                ['label' => 'Ringkasan Keuangan', 'url' => route('kadiv.keuangan'), 'active' => request()->routeIs('kadiv.keuangan')],
                ['label' => 'Rekap Laba/Rugi', 'url' => route('kadiv.keuangan.rekapDivisi'), 'active' => request()->routeIs('kadiv.keuangan.rekapDivisi*')],
            ],
        ],
        'anggaran' => [
            'label' => 'Anggaran & Kas',
            'icon' => 'M3.75 7.5h16.5v9.75a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5V7.5Zm0 0 2.25-3h12l2.25 3M15 12.75h2.25',
            'active' => request()->routeIs('kadiv.keuangan.alokasi*') || request()->routeIs('kadiv.keuangan.arusKas*') || request()->routeIs('kadiv.keuangan.pemasukan*') || request()->routeIs('kadiv.keuangan.pengeluaran*'),
            'links' => [
                ['label' => 'Alokasi Anggaran', 'url' => route('kadiv.keuangan.alokasi'), 'active' => request()->routeIs('kadiv.keuangan.alokasi*')],
                ['label' => 'Arus Kas', 'url' => route('kadiv.keuangan.arusKas'), 'active' => request()->routeIs('kadiv.keuangan.arusKas*') || request()->routeIs('kadiv.keuangan.pemasukan*') || request()->routeIs('kadiv.keuangan.pengeluaran*')],
            ],
        ],
    ];
@endphp

<div class="mt-3 pt-3.5 border-t border-white/40">
    <div class="px-3 pb-1.5">
        <p class="sidebar-text text-[11px] font-bold uppercase tracking-widest text-white">
            Keuangan Perusahaan
        </p>
    </div>

    <div id="finance-groups" class="mt-1 space-y-0.5">
        @foreach ($financeGroups as $groupKey => $group)
            <button type="button" data-finance-group
                data-finance-active="{{ $group['active'] ? 'true' : 'false' }}"
                data-finance-target="finance-{{ $groupKey }}-menu"
                data-finance-chevron="finance-{{ $groupKey }}-chevron"
                aria-expanded="{{ $group['active'] ? 'true' : 'false' }}"
                aria-controls="finance-{{ $groupKey }}-menu"
                class="flex w-full items-center gap-3 rounded-lg px-3.5 py-2.5 text-left transition {{ $group['active'] ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }} focus:outline-none focus-visible:ring-2 focus-visible:ring-white/50">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="{{ $group['icon'] }}"></path>
                </svg>
                <span class="sidebar-text whitespace-nowrap">{{ $group['label'] }}</span>
                <svg id="finance-{{ $groupKey }}-chevron"
                    class="sidebar-text ml-auto h-4 w-4 shrink-0 transition-transform {{ $group['active'] ? 'rotate-180' : '' }}"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m6 9 6 6 6-6"></path>
                </svg>
            </button>

            <div id="finance-{{ $groupKey }}-menu"
                class="{{ $group['active'] ? '' : 'hidden' }} ml-[46px] space-y-0.5 border-l border-white/15 pl-3">
                @foreach ($group['links'] as $link)
                    <a href="{{ $link['url'] }}"
                        class="block rounded-md px-2 py-1.5 text-[13px] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white/50 {{ $link['active'] ? 'bg-white/20 text-white font-medium' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span class="sidebar-text whitespace-nowrap">{{ $link['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach

        <a href="{{ route('kadiv.keuangan.jurnalUmum') }}" data-finance-direct="jurnal-umum"
            class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-left transition {{ $jurnalUmumActive ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }} focus:outline-none focus-visible:ring-2 focus-visible:ring-white/50">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75c-1.5-1.1-3.6-1.5-6-1.5-.8 0-1.5.1-2.1.2v13c.6-.1 1.3-.2 2.1-.2 2.4 0 4.5.4 6 1.5 1.5-1.1 3.6-1.5 6-1.5.8 0 1.5.1 2.1.2v-13c-.6-.1-1.3-.2-2.1-.2-2.4 0-4.5.4-6 1.5Zm0 0v13"></path>
            </svg>
            <span class="sidebar-text whitespace-nowrap">Jurnal Umum</span>
        </a>

        <a href="{{ route('kadiv.keuangan.manajemenDana') }}" data-finance-direct="permintaan"
            class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-left transition {{ $permintaanActive ? 'bg-white/40 text-white font-medium' : 'text-slate-300 hover:bg-white/20 hover:text-white' }} focus:outline-none focus-visible:ring-2 focus-visible:ring-white/50">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z">
                </path>
            </svg>
            <span class="sidebar-text whitespace-nowrap">Permintaan &amp; Verifikasi</span>
        </a>
    </div>
</div>

<script>
(function () {
    // The Kadiv sidebar attaches its own collapse-aware finance handlers;
    // binding here too would toggle a group twice on one click.
    const sidebar = document.getElementById('sidebar');
    if (sidebar && sidebar.dataset.financeManaged === 'true') return;

    document.querySelectorAll('[data-finance-group]').forEach(function (button) {
        if (button.dataset.financeBound) return;
        button.dataset.financeBound = '1';
        button.addEventListener('click', function () {
            const menu = document.getElementById(button.dataset.financeTarget);
            const chevron = document.getElementById(button.dataset.financeChevron);
            if (!menu) return;
            const willExpand = menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !willExpand);
            button.setAttribute('aria-expanded', willExpand ? 'true' : 'false');
            if (chevron) chevron.classList.toggle('rotate-180', willExpand);
        });
    });
})();
</script>
