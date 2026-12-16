<div class="space-y-5">
    @if (session('event_tracking_success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center justify-between">
            <span>{{ session('event_tracking_success') }}</span>
        </div>
    @endif

    {{-- 4 Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Event</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1.5">{{ $stats['total'] }} Event</p>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $stats['selesai'] }} Selesai · {{ $stats['on_progress'] }} On Progress
                </p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-sky-50 text-[#0B6E99] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Estimasi Revenue</p>
                <p class="text-xl font-extrabold text-slate-900 mt-1.5">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500 mt-1">Akumulasi seluruh event</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Estimasi Pengeluaran</p>
                <p class="text-xl font-extrabold text-amber-700 mt-1.5">Rp {{ number_format($stats['total_pengeluaran'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500 mt-1">Akumulasi biaya event</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.51l-5.511-3.181" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Net Profit</p>
                <p class="text-xl font-extrabold mt-1.5 {{ $stats['total_net_profit'] < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                    {{ $stats['total_net_profit'] < 0 ? '-Rp ' . number_format(abs($stats['total_net_profit']), 0, ',', '.') : 'Rp ' . number_format($stats['total_net_profit'], 0, ',', '.') }}
                </p>
                <p class="text-xs text-slate-500 mt-1">Revenue dikurangi pengeluaran</p>
            </div>
            <span class="w-9 h-9 rounded-xl {{ $stats['total_net_profit'] < 0 ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-indigo-600' }} flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>
    </div>

    {{-- Search, Filters & Add Button --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-2xs flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[260px]">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                <path stroke-linecap="round" stroke-width="1.8" d="m20 20-3.5-3.5" />
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="Cari No, Nama Event (Data), Pelaksanaan, atau Link..."
                class="w-full h-10 pl-10 pr-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]/20">
        </div>

        <select wire:model.live="filterBulan"
            class="h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 outline-none focus:border-[#146C94]">
            <option value="">Bulan: Semua</option>
            @foreach ($bulanOptions as $bln)
                <option value="{{ $bln }}">{{ $bln }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterStatus"
            class="h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 outline-none focus:border-[#146C94]">
            <option value="">Status: Semua</option>
            @foreach ($statusOptions as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>

        @if ($search !== '' || $filterStatus !== '' || $filterBulan !== '')
            <button type="button" wire:click="resetFilters"
                class="h-10 px-3 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                Reset
            </button>
        @endif

        <button type="button" wire:click="exportExcel" wire:loading.attr="disabled"
            class="h-10 px-4 rounded-xl border border-emerald-600 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-sm font-semibold inline-flex items-center gap-2 transition cursor-pointer shadow-2xs disabled:opacity-60">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Export Excel</span>
        </button>

        <button type="button" wire:click="openCreateModal"
            class="h-10 px-4 rounded-xl bg-[#146C94] hover:bg-[#0f5778] text-white text-sm font-semibold inline-flex items-center gap-2 transition cursor-pointer shadow-2xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Event</span>
        </button>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3.5 w-16 text-center">No</th>
                        <th class="px-4 py-3.5 min-w-[220px]">Data</th>
                        <th class="px-4 py-3.5 min-w-[200px]">Link</th>
                        <th class="px-4 py-3.5 min-w-[200px]">Pelaksanaan</th>
                        <th class="px-4 py-3.5 min-w-[140px]" style="min-width: 140px;">Bulan</th>
                        <th class="px-4 py-3.5 min-w-[155px]" style="min-width: 155px;">Status</th>
                        <th class="px-4 py-3.5 min-w-[175px]">Estimasi Revenue</th>
                        <th class="px-4 py-3.5 min-w-[175px]">Estimasi Pengeluaran</th>
                        <th class="px-4 py-3.5 min-w-[160px] text-right">Net Profit</th>
                        <th class="px-4 py-3.5 w-24 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($events as $item)
                        @php
                            $statusPillClass = match ($item->status) {
                                \App\Models\EventTracking::STATUS_SELESAI => 'bg-emerald-700 text-white border-emerald-700',
                                \App\Models\EventTracking::STATUS_ON_PROGRESS => 'bg-amber-100 text-amber-900 border-amber-300',
                                \App\Models\EventTracking::STATUS_CANCELLED => 'bg-red-700 text-white border-red-700',
                                default => 'bg-[#4A3728] text-amber-50 border-[#4A3728]',
                            };
                            $netProfit = $item->net_profit;
                            $hasFinancials = $item->estimasi_revenue !== null || $item->estimasi_pengeluaran !== null;
                        @endphp
                        <tr wire:key="event-row-{{ $item->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3 text-center font-semibold text-slate-700">
                                {{ $item->no_urut ?? '-' }}
                            </td>

                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $item->data }}
                            </td>

                            <td class="px-4 py-3">
                                @if ($item->link && \App\Support\SafeUrl::isHttp($item->link))
                                    <a href="{{ $item->link }}" target="_blank" rel="noopener noreferrer"
                                        title="{{ $item->link }}"
                                        class="inline-flex items-center gap-1.5 max-w-[230px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium border border-slate-200 transition">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776" />
                                        </svg>
                                        <span class="truncate">{{ ($item->no_urut ? $item->no_urut . ' - ' : '') . $item->data }}</span>
                                    </a>
                                @else
                                    <span class="text-slate-400 text-xs">-</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-slate-700 text-xs whitespace-pre-line">
                                {{ $item->pelaksanaan ?: '-' }}
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <select
                                    wire:change="updateBulan({{ $item->id }}, $event.target.value)"
                                    style="min-width: 120px;"
                                    class="w-full h-8 px-2.5 rounded-lg border border-slate-200 bg-slate-50/60 focus:bg-white text-xs font-medium text-slate-700 outline-none cursor-pointer focus:border-[#146C94]">
                                    <option value="">- Pilih Bulan -</option>
                                    @foreach ($bulanOptions as $bln)
                                        <option value="{{ $bln }}" @selected($item->bulan === $bln)>
                                            {{ $bln }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <select
                                    wire:change="updateStatus({{ $item->id }}, $event.target.value)"
                                    style="min-width: 140px;"
                                    class="min-w-[135px] w-full px-3 py-1.5 rounded-full text-xs font-semibold border outline-none cursor-pointer transition {{ $statusPillClass }}">
                                    @foreach ($statusOptions as $key => $label)
                                        <option value="{{ $key }}" @selected($item->status === $key) class="bg-white text-slate-800">
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>

                            <td class="px-4 py-3">
                                <div class="relative flex items-center">
                                    <span class="absolute left-2.5 text-xs text-slate-400 pointer-events-none">Rp</span>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        value="{{ $item->estimasi_revenue !== null ? number_format($item->estimasi_revenue, 0, ',', '.') : '' }}"
                                        placeholder="0"
                                        wire:change="updateFinance({{ $item->id }}, 'estimasi_revenue', $event.target.value)"
                                        class="w-full h-8 pl-8 pr-2.5 rounded-lg border border-slate-200 bg-slate-50/50 focus:bg-white text-right text-xs font-medium text-slate-800 outline-none focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]/15">
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <div class="relative flex items-center">
                                    <span class="absolute left-2.5 text-xs text-slate-400 pointer-events-none">Rp</span>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        value="{{ $item->estimasi_pengeluaran !== null ? number_format($item->estimasi_pengeluaran, 0, ',', '.') : '' }}"
                                        placeholder="0"
                                        wire:change="updateFinance({{ $item->id }}, 'estimasi_pengeluaran', $event.target.value)"
                                        class="w-full h-8 pl-8 pr-2.5 rounded-lg border border-slate-200 bg-slate-50/50 focus:bg-white text-right text-xs font-medium text-slate-800 outline-none focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]/15">
                                </div>
                            </td>

                            <td class="px-4 py-3 text-right font-bold whitespace-nowrap {{ ! $hasFinancials ? 'text-slate-400' : ($netProfit < 0 ? 'text-rose-600' : ($netProfit > 0 ? 'text-emerald-700' : 'text-slate-700')) }}">
                                @if (! $hasFinancials)
                                    Rp 0
                                @elseif ($netProfit < 0)
                                    -Rp {{ number_format(abs($netProfit), 0, ',', '.') }}
                                @else
                                    Rp {{ number_format($netProfit, 0, ',', '.') }}
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" wire:click="openEditModal({{ $item->id }})"
                                        title="Edit Event"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-[#146C94] hover:bg-sky-50 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                        </svg>
                                    </button>
                                    <button type="button"
                                        wire:click="delete({{ $item->id }})"
                                        wire:confirm="Hapus event '{{ $item->data }}'?"
                                        title="Hapus Event"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data tracking event.</p>
                                <p class="text-xs mt-1">Klik tombol <strong>Tambah Event</strong> untuk menambahkan event baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($events->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $events->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

    {{-- Modal Tambah / Edit Event --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-[rgba(15,40,55,.45)] p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl overflow-hidden border border-slate-200">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $editingId ? 'Edit Tracking Event' : 'Tambah Tracking Event' }}
                    </h2>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No</label>
                            <input type="number" wire:model="no_urut" min="1"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('no_urut') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Data (Nama Event) <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="data" placeholder="Contoh: Drive Webinar Series"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('data') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Link (Google Drive / Folder)</label>
                        <input type="url" wire:model="link" placeholder="https://drive.google.com/..."
                            class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        @error('link') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pelaksanaan</label>
                        <textarea wire:model="pelaksanaan" rows="2" placeholder="Contoh: MVP Webinar Series #42&#10;16 Mei 2026"
                            class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]"></textarea>
                        @error('pelaksanaan') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bulan Pelaksanaan</label>
                            <select wire:model="bulan"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm outline-none focus:border-[#146C94]">
                                <option value="">- Pilih Bulan -</option>
                                @foreach ($bulanOptions as $bln)
                                    <option value="{{ $bln }}">{{ $bln }}</option>
                                @endforeach
                            </select>
                            @error('bulan') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                            <select wire:model="status"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm outline-none focus:border-[#146C94]">
                                @foreach ($statusOptions as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Revenue (Rp)</label>
                            <input type="number" wire:model.live="estimasi_revenue" min="0" placeholder="0"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('estimasi_revenue') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Pengeluaran (Rp)</label>
                            <input type="number" wire:model.live="estimasi_pengeluaran" min="0" placeholder="0"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('estimasi_pengeluaran') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @php
                        $previewRev = (int) (preg_replace('/\D+/', '', $estimasi_revenue) ?: 0);
                        $previewExp = (int) (preg_replace('/\D+/', '', $estimasi_pengeluaran) ?: 0);
                        $previewProfit = $previewRev - $previewExp;
                    @endphp
                    <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-600">Perkiraan Net Profit</span>
                        <span class="text-sm font-bold {{ $previewProfit < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                            {{ $previewProfit < 0 ? '-Rp ' . number_format(abs($previewProfit), 0, ',', '.') : 'Rp ' . number_format($previewProfit, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeModal"
                            class="h-10 px-4 rounded-xl border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="h-10 px-5 rounded-xl bg-[#146C94] hover:bg-[#0f5778] text-white text-sm font-semibold cursor-pointer">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan Event' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
