<div class="space-y-5">
    {{-- Tab Switcher: Non-Meira vs Meira --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-1.5 shadow-2xs inline-flex flex-wrap gap-1.5">
        <button type="button" wire:click="switchTab('non_meira')"
            class="px-4 py-2 rounded-xl text-sm font-semibold inline-flex items-center gap-2 transition cursor-pointer {{ $activeTab === 'non_meira' ? 'bg-[#146C94] text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Data Publish Non-Meira</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $activeTab === 'non_meira' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                {{ $countsByTab['non_meira'] ?? 0 }}
            </span>
        </button>

        <button type="button" wire:click="switchTab('meira')"
            class="px-4 py-2 rounded-xl text-sm font-semibold inline-flex items-center gap-2 transition cursor-pointer {{ $activeTab === 'meira' ? 'bg-[#146C94] text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Data Publish Meira</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $activeTab === 'meira' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                {{ $countsByTab['meira'] ?? 0 }}
            </span>
        </button>
    </div>

    {{-- 4 Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    Total {{ $activeTab === 'non_meira' ? 'Non-Meira' : 'Meira' }}
                </p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1.5">{{ $stats['total'] }} Artikel</p>
                <p class="text-xs text-slate-500 mt-1">Seluruh data publikasi masuk</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-[#EAF4F8] text-[#146C94] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Dalam Proses</p>
                <p class="text-2xl font-extrabold text-[#146C94] mt-1.5">{{ $stats['pending'] }} Artikel</p>
                <p class="text-xs text-slate-500 mt-1">Belum ditandai Done</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-[#EAF4F8] text-[#146C94] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Selesai (Done)</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1.5">{{ $stats['done'] }} Artikel</p>
                <p class="text-xs text-slate-500 mt-1">Sudah terbit / tuntas</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>

        @if ($activeTab === 'non_meira')
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Harga Jual</p>
                    <p class="text-xl font-extrabold text-slate-900 mt-1.5">Rp {{ number_format($stats['total_harga_jual'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-500 mt-1">Akumulasi tabel Non-Meira</p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                    </svg>
                </span>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Link Published</p>
                    <p class="text-2xl font-extrabold text-indigo-700 mt-1.5">{{ $stats['published'] }} Artikel</p>
                    <p class="text-xs text-slate-500 mt-1">Sudah memiliki tautan terbit</p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                    </svg>
                </span>
            </div>
        @endif
    </div>

    {{-- Search, Filters & Add Button --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-2xs flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[260px]">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                <path stroke-linecap="round" stroke-width="1.8" d="m20 20-3.5-3.5" />
            </svg>
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="Cari Nama, {{ $activeTab === 'non_meira' ? 'No Invoice, Publisher,' : 'Receipt,' }} Afiliasi, Email, Judul, atau PIC..."
                class="w-full h-10 pl-10 pr-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]/20">
        </div>

        <select wire:model.live="filterBahasa"
            class="h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 outline-none focus:border-[#146C94]">
            <option value="">Bahasa: Semua</option>
            @foreach ($bahasaOptions as $opt)
                <option value="{{ $opt }}">{{ $opt }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterDone"
            class="h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 outline-none focus:border-[#146C94]">
            <option value="">Status: Semua</option>
            <option value="pending">Proses (Belum Done)</option>
            <option value="done">Selesai (Done)</option>
        </select>

        @if ($search !== '' || $filterBahasa !== '' || $filterDone !== '')
            <button type="button" wire:click="resetFilters"
                class="h-10 px-3 text-sm font-medium text-[#146C94] hover:underline cursor-pointer">
                Reset
            </button>
        @endif

        <a href="{{ route('tracking-jurnal.export', ['kategori' => $activeTab, 'search' => $search, 'bahasa' => $filterBahasa, 'done' => $filterDone]) }}"
            download data-no-loader
            class="h-10 px-3.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-sm font-semibold inline-flex items-center gap-1.5 transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            Export Excel
        </a>

        <button type="button" wire:click="openCreateModal"
            class="h-10 px-4 rounded-xl bg-[#0097B2] hover:bg-[#008199] text-white text-sm font-semibold inline-flex items-center gap-2 transition cursor-pointer shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Tambah Data {{ $activeTab === 'non_meira' ? 'Non-Meira' : 'Meira' }}
        </button>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-white">
            <span class="text-xs font-bold text-[#146C94]">
                {{ $activeTab === 'non_meira' ? 'Tabel Data Publish — Non-Meira' : 'Tabel Data Publish — Meira' }}
            </span>
            <span class="text-xs text-slate-500">Geser tabel ke kanan/kiri untuk melihat seluruh kolom</span>
        </div>

        <div class="overflow-x-auto">
            @if ($activeTab === 'non_meira')
                {{-- TABEL 1: NON-MEIRA --}}
                <table class="min-w-[2450px] w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#D5DEE3] bg-[#EAF4F8] text-[11px] font-bold uppercase tracking-wider text-[#334155]">
                            <th class="px-4 py-3 w-12">No</th>
                            <th class="px-4 py-3 min-w-[200px]">Nama</th>
                            <th class="px-4 py-3 min-w-[120px]">No Invoice</th>
                            <th class="px-4 py-3 min-w-[120px]">Receipt</th>
                            <th class="px-4 py-3 min-w-[190px]">Afiliasi</th>
                            <th class="px-4 py-3 min-w-[210px]">Alamat Email</th>
                            <th class="px-4 py-3 min-w-[260px]">Judul</th>
                            <th class="px-4 py-3 min-w-[110px]">Bahasa</th>
                            <th class="px-4 py-3 min-w-[130px]">Scope</th>
                            <th class="px-4 py-3 min-w-[130px]">Indeksasi</th>
                            <th class="px-4 py-3 min-w-[140px]">Link Jurnal</th>
                            <th class="px-4 py-3 min-w-[150px]">Publisher</th>
                            <th class="px-4 py-3 min-w-[140px]">Kontak PIC</th>
                            <th class="px-4 py-3 min-w-[165px]">LOA</th>
                            <th class="px-4 py-3 min-w-[175px]">Bukti TF Invoice</th>
                            <th class="px-4 py-3 min-w-[130px]">Target Terbit</th>
                            <th class="px-4 py-3 min-w-[150px]">Link Published</th>
                            <th class="px-4 py-3 min-w-[140px] text-right">Harga Pub</th>
                            <th class="px-4 py-3 min-w-[140px] text-right">Harga Jual</th>
                            <th class="px-4 py-3 w-20 text-center">Done</th>
                            <th class="px-4 py-3 min-w-[110px] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-[13px] text-slate-700">
                        @forelse ($items as $item)
                            @php
                                $loaUrl = $item->loa_file ? \App\Support\FileStorage::url($item->loa_file) : null;
                                $loaName = $item->loa_file ? \App\Support\FileStorage::originalFilename($item->loa_file) : null;
                                $invoiceUrl = $item->no_invoice ? \App\Support\FileStorage::url($item->no_invoice) : null;
                                $invoiceName = $item->no_invoice ? \App\Support\FileStorage::originalFilename($item->no_invoice) : null;
                                $receiptUrl = $item->receipt ? \App\Support\FileStorage::url($item->receipt) : null;
                                $receiptName = $item->receipt ? \App\Support\FileStorage::originalFilename($item->receipt) : null;
                                $tfUrl = $item->bukti_tf_file ? \App\Support\FileStorage::url($item->bukti_tf_file) : null;
                                $tfName = $item->bukti_tf_file ? \App\Support\FileStorage::originalFilename($item->bukti_tf_file) : null;
                            @endphp
                            <tr wire:key="journal-nm-{{ $item->id }}" class="hover:bg-slate-50/70 align-top {{ $item->is_done ? 'bg-emerald-50/20' : '' }}">
                                <td class="px-4 py-3.5 text-slate-400 font-medium">
                                    {{ ($items->firstItem() ?? 1) + $loop->index }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $item->nama }}</td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($invoiceUrl)
                                        <a href="{{ $invoiceUrl }}" target="_blank" title="{{ $invoiceName }}" class="text-[#146C94] hover:underline">{{ $invoiceName }}</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($receiptUrl)
                                        <a href="{{ $receiptUrl }}" target="_blank" title="{{ $receiptName }}" class="text-[#146C94] hover:underline">{{ $receiptName }}</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700">{{ $item->afiliasi ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 break-all">{{ $item->alamat_email ?: '-' }}</td>
                                <td class="px-4 py-3.5 font-medium text-slate-800">{{ $item->judul }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                                        {{ $item->bahasa }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($item->scope)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            {{ $item->scope }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($item->indeksasi)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                            {{ $item->indeksasi }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($item->link_jurnal && \App\Support\SafeUrl::isHttp($item->link_jurnal))
                                        <a href="{{ $item->link_jurnal }}" target="_blank" rel="noopener noreferrer"
                                            class="text-[#146C94] hover:underline inline-flex items-center gap-1 font-medium">
                                            <span>Buka Link</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                            </svg>
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs font-medium text-slate-800">{{ $item->publisher ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $item->kontak_pic ?: '-' }}</td>

                                {{-- LOA --}}
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-col gap-1">
                                        @if ($loaUrl)
                                            <a href="{{ $loaUrl }}" target="_blank" title="{{ $loaName }}"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-indigo-200 bg-indigo-50/70 text-indigo-700 hover:bg-indigo-100 text-xs font-medium max-w-[155px]">
                                                <span class="truncate">{{ $loaName }}</span>
                                            </a>
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'loa_file')"
                                                class="text-[11px] font-medium text-emerald-700 hover:underline text-left cursor-pointer">
                                                Ganti file
                                            </button>
                                        @else
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'loa_file')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-dashed border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium w-fit cursor-pointer">
                                                Upload LOA
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                {{-- Bukti TF Invoice --}}
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-col gap-1">
                                        @if ($tfUrl)
                                            <a href="{{ $tfUrl }}" target="_blank" title="{{ $tfName }}"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-[#D5DEE3] bg-[#EAF4F8] text-[#146C94] hover:bg-[#D4EAF3] text-xs font-medium max-w-[165px]">
                                                <span class="truncate">{{ $tfName }}</span>
                                            </a>
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'bukti_tf_file')"
                                                class="text-[11px] font-medium text-emerald-700 hover:underline text-left cursor-pointer">
                                                Ganti file
                                            </button>
                                        @else
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'bukti_tf_file')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-dashed border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium w-fit cursor-pointer">
                                                Upload Bukti TF
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $item->target_terbit ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($item->link_published && \App\Support\SafeUrl::isHttp($item->link_published))
                                        <a href="{{ $item->link_published }}" target="_blank" rel="noopener noreferrer"
                                            class="text-emerald-700 hover:underline inline-flex items-center gap-1 font-medium">
                                            <span>Lihat Terbit</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                            </svg>
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs font-medium text-slate-800 text-right whitespace-nowrap">
                                    {{ $item->harga_pub !== null ? 'Rp '.number_format($item->harga_pub, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-xs font-semibold text-slate-900 text-right whitespace-nowrap">
                                    {{ $item->harga_jual !== null ? 'Rp '.number_format($item->harga_jual, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <input type="checkbox" wire:click="toggleDone({{ $item->id }})" @checked($item->is_done)
                                        class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <button type="button" wire:click="openEditModal({{ $item->id }})"
                                        class="text-xs font-semibold text-[#146C94] hover:underline mr-2 cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="delete({{ $item->id }})"
                                        wire:confirm="Hapus data '{{ $item->judul }}'?"
                                        class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="21" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada data Non-Meira. Klik tombol <strong>+ Tambah Data Non-Meira</strong> untuk mulai menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                {{-- TABEL 2: MEIRA --}}
                <table class="min-w-[1950px] w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#D5DEE3] bg-[#EAF4F8] text-[11px] font-bold uppercase tracking-wider text-[#334155]">
                            <th class="px-4 py-3 w-12">No</th>
                            <th class="px-4 py-3 min-w-[200px]">Nama</th>
                            <th class="px-4 py-3 min-w-[120px]">No Invoice</th>
                            <th class="px-4 py-3 min-w-[130px]">Receipt</th>
                            <th class="px-4 py-3 min-w-[190px]">Afiliasi</th>
                            <th class="px-4 py-3 min-w-[210px]">Alamat Email</th>
                            <th class="px-4 py-3 min-w-[260px]">Judul</th>
                            <th class="px-4 py-3 min-w-[110px]">Bahasa</th>
                            <th class="px-4 py-3 min-w-[130px]">Scope</th>
                            <th class="px-4 py-3 min-w-[140px]">Jurnal</th>
                            <th class="px-4 py-3 min-w-[150px]">Kontak PIC</th>
                            <th class="px-4 py-3 min-w-[165px]">LOA</th>
                            <th class="px-4 py-3 min-w-[150px]">Link Published</th>
                            <th class="px-4 py-3 min-w-[175px]">Bukti TF</th>
                            <th class="px-4 py-3 w-20 text-center">Done</th>
                            <th class="px-4 py-3 min-w-[110px] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-[13px] text-slate-700">
                        @forelse ($items as $item)
                            @php
                                $loaUrl = $item->loa_file ? \App\Support\FileStorage::url($item->loa_file) : null;
                                $loaName = $item->loa_file ? \App\Support\FileStorage::originalFilename($item->loa_file) : null;
                                $invoiceUrl = $item->no_invoice ? \App\Support\FileStorage::url($item->no_invoice) : null;
                                $invoiceName = $item->no_invoice ? \App\Support\FileStorage::originalFilename($item->no_invoice) : null;
                                $receiptUrl = $item->receipt ? \App\Support\FileStorage::url($item->receipt) : null;
                                $receiptName = $item->receipt ? \App\Support\FileStorage::originalFilename($item->receipt) : null;
                                $tfUrl = $item->bukti_tf_file ? \App\Support\FileStorage::url($item->bukti_tf_file) : null;
                                $tfName = $item->bukti_tf_file ? \App\Support\FileStorage::originalFilename($item->bukti_tf_file) : null;
                            @endphp
                            <tr wire:key="journal-m-{{ $item->id }}" class="hover:bg-slate-50/70 align-top {{ $item->is_done ? 'bg-emerald-50/20' : '' }}">
                                <td class="px-4 py-3.5 text-slate-400 font-medium">
                                    {{ ($items->firstItem() ?? 1) + $loop->index }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $item->nama }}</td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($invoiceUrl)
                                        <a href="{{ $invoiceUrl }}" target="_blank" title="{{ $invoiceName }}" class="text-[#146C94] hover:underline">{{ $invoiceName }}</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($receiptUrl)
                                        <a href="{{ $receiptUrl }}" target="_blank" title="{{ $receiptName }}" class="text-[#146C94] hover:underline">{{ $receiptName }}</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700">{{ $item->afiliasi ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 break-all">{{ $item->alamat_email ?: '-' }}</td>
                                <td class="px-4 py-3.5 font-medium text-slate-800">{{ $item->judul }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                                        {{ $item->bahasa }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($item->scope)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#EAF4F8] text-[#146C94]">
                                            {{ $item->scope }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($item->jurnal)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                            {{ $item->jurnal }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700 whitespace-nowrap">{{ $item->kontak_pic ?: '-' }}</td>

                                {{-- LOA --}}
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-col gap-1">
                                        @if ($loaUrl)
                                            <a href="{{ $loaUrl }}" target="_blank" title="{{ $loaName }}"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-indigo-200 bg-indigo-50/70 text-indigo-700 hover:bg-indigo-100 text-xs font-medium max-w-[155px]">
                                                <span class="truncate">{{ $loaName }}</span>
                                            </a>
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'loa_file')"
                                                class="text-[11px] font-medium text-emerald-700 hover:underline text-left cursor-pointer">
                                                Ganti file
                                            </button>
                                        @else
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'loa_file')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-dashed border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium w-fit cursor-pointer">
                                                Upload LOA
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 text-xs">
                                    @if ($item->link_published && \App\Support\SafeUrl::isHttp($item->link_published))
                                        <a href="{{ $item->link_published }}" target="_blank" rel="noopener noreferrer"
                                            class="text-emerald-700 hover:underline inline-flex items-center gap-1 font-medium">
                                            <span>Lihat Terbit</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                            </svg>
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                {{-- Bukti TF --}}
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-col gap-1">
                                        @if ($tfUrl)
                                            <a href="{{ $tfUrl }}" target="_blank" title="{{ $tfName }}"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-[#D5DEE3] bg-[#EAF4F8] text-[#146C94] hover:bg-[#D4EAF3] text-xs font-medium max-w-[165px]">
                                                <span class="truncate">{{ $tfName }}</span>
                                            </a>
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'bukti_tf_file')"
                                                class="text-[11px] font-medium text-emerald-700 hover:underline text-left cursor-pointer">
                                                Ganti file
                                            </button>
                                        @else
                                            <button type="button" wire:click="openFileUploadModal({{ $item->id }}, 'bukti_tf_file')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-dashed border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium w-fit cursor-pointer">
                                                Upload Bukti TF
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    <input type="checkbox" wire:click="toggleDone({{ $item->id }})" @checked($item->is_done)
                                        class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <button type="button" wire:click="openEditModal({{ $item->id }})"
                                        class="text-xs font-semibold text-[#146C94] hover:underline mr-2 cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="delete({{ $item->id }})"
                                        wire:confirm="Hapus data '{{ $item->judul }}'?"
                                        class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="16" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada data Meira. Klik tombol <strong>+ Tambah Data Meira</strong> untuk mulai menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        @if ($items->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $items->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

    {{-- Modal Tambah / Edit Data Jurnal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)]">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            {{ $editingId ? 'Edit Data' : 'Tambah Data' }} {{ $activeTab === 'non_meira' ? 'Non-Meira' : 'Meira' }}
                        </h3>
                        <p class="text-xs text-slate-500">Lengkapi informasi artikel publikasi jurnal</p>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="save" class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Penulis *</label>
                            <input type="text" wire:model="nama" placeholder="Contoh: Maria Goretti Catur Yuantari..."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('nama') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No Invoice</label>
                            <input type="file" wire:model="no_invoice" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.zip,.rar"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            @if (!empty($existingFiles['no_invoice']))
                                <p class="text-[11px] text-slate-500 mt-1">Saat ini: {{ \App\Support\FileStorage::originalFilename($existingFiles['no_invoice']) }}</p>
                            @endif
                            @error('no_invoice') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Receipt</label>
                            <input type="file" wire:model="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.zip,.rar"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            @if (!empty($existingFiles['receipt']))
                                <p class="text-[11px] text-slate-500 mt-1">Saat ini: {{ \App\Support\FileStorage::originalFilename($existingFiles['receipt']) }}</p>
                            @endif
                            @error('receipt') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Afiliasi</label>
                            <input type="text" wire:model="afiliasi" placeholder="Contoh: Universitas Dian Nuswantoro"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                            <input type="text" wire:model="alamat_email" placeholder="email@domain.ac.id"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Artikel *</label>
                            <input type="text" wire:model="judul" placeholder="Judul lengkap artikel jurnal"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('judul') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bahasa *</label>
                            <select wire:model="bahasa"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm outline-none focus:border-[#146C94]">
                                @foreach ($bahasaOptions as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Scope</label>
                            <input type="text" wire:model="scope" list="scope-options" placeholder="Contoh: Kesehatan, Hukum..."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            <datalist id="scope-options">
                                @foreach ($scopeOptions as $opt)
                                    <option value="{{ $opt }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        @if ($activeTab === 'non_meira')
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Indeksasi</label>
                                <input type="text" wire:model="indeksasi" list="indeksasi-options" placeholder="Contoh: Scopus Q3, Sinta 2"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                                <datalist id="indeksasi-options">
                                    @foreach ($indeksasiOptions as $opt)
                                        <option value="{{ $opt }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Publisher</label>
                                <input type="text" wire:model="publisher" placeholder="Contoh: Nusa Agency"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Link Jurnal</label>
                                <input type="url" wire:model="link_jurnal" placeholder="https://..."
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Terbit</label>
                                <input type="text" wire:model="target_terbit" placeholder="Contoh: March / Juni 2026"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Pub (Rp)</label>
                                <input type="number" min="0" wire:model="harga_pub" placeholder="18000000"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Jual (Rp)</label>
                                <input type="number" min="0" wire:model="harga_jual" placeholder="28000000"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            </div>
                        @else
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jurnal</label>
                                <input type="text" wire:model="jurnal" list="jurnal-meira-options" placeholder="Contoh: Internasional"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                                <datalist id="jurnal-meira-options">
                                    @foreach ($jurnalMeiraOptions as $opt)
                                        <option value="{{ $opt }}"></option>
                                    @endforeach
                                </datalist>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kontak PIC</label>
                            <input type="text" wire:model="kontak_pic" placeholder="Contoh: Admin - Sabil"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Link Published</label>
                            <input type="url" wire:model="link_published" placeholder="https://..."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>
                    </div>

                    {{-- Upload No. Invoice, Receipt, LOA & Bukti TF --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">File No. Invoice</label>
                            <input type="file" wire:model="no_invoice"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            @if (!empty($existingFiles['no_invoice']))
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Saat ini: {{ \App\Support\FileStorage::originalFilename($existingFiles['no_invoice']) }}
                                </p>
                            @endif
                            @error('no_invoice') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">File Receipt</label>
                            <input type="file" wire:model="receipt"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            @if (!empty($existingFiles['receipt']))
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Saat ini: {{ \App\Support\FileStorage::originalFilename($existingFiles['receipt']) }}
                                </p>
                            @endif
                            @error('receipt') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">File LOA</label>
                            <input type="file" wire:model="loa_file"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            @if (!empty($existingFiles['loa_file']))
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Saat ini: {{ \App\Support\FileStorage::originalFilename($existingFiles['loa_file']) }}
                                </p>
                            @endif
                            @error('loa_file') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                File {{ $activeTab === 'non_meira' ? 'Bukti TF Invoice' : 'Bukti TF' }}
                            </label>
                            <input type="file" wire:model="bukti_tf_file"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            @if (!empty($existingFiles['bukti_tf_file']))
                                <p class="text-[11px] text-slate-500 mt-1">
                                    Saat ini: {{ \App\Support\FileStorage::originalFilename($existingFiles['bukti_tf_file']) }}
                                </p>
                            @endif
                            @error('bukti_tf_file') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <input type="checkbox" id="journal-is-done" wire:model="is_done"
                            class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <label for="journal-is-done" class="text-sm font-medium text-slate-700">Tandai sebagai Done (Selesai)</label>
                    </div>

                    <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeModal"
                            class="h-10 px-4 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="h-10 px-5 rounded-xl bg-[#0097B2] hover:bg-[#008199] text-white text-sm font-semibold cursor-pointer">
                            <span wire:loading.remove wire:target="save">Simpan</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Quick Upload File (LOA / Bukti TF) --}}
    @if ($showFileModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)]">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Upload {{ $fileTargetLabel }}</h3>
                        <p class="text-xs text-slate-500 truncate max-w-[280px]">{{ $fileTargetTitle }}</p>
                    </div>
                    <button type="button" wire:click="closeFileModal" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveQuickFile" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Berkas (PDF / Dokumen / Gambar, maks 20 MB)</label>
                        <input type="file" wire:model="quickFile"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        @error('quickFile') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeFileModal"
                            class="h-9 px-4 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="h-9 px-4 rounded-xl bg-[#0097B2] hover:bg-[#008199] text-white text-xs font-semibold cursor-pointer">
                            <span wire:loading.remove wire:target="saveQuickFile">Unggah</span>
                            <span wire:loading wire:target="saveQuickFile">Mengunggah...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
