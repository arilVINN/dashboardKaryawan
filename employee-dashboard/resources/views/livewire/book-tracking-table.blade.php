<div class="space-y-5">
    {{-- 4 Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Project Naskah</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1.5">{{ $stats['total'] }} Project</p>
                <p class="text-xs text-slate-500 mt-1">Seluruh judul buku yang masuk</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sedang Berjalan (Aktif)</p>
                <p class="text-2xl font-extrabold text-[#0B6E99] mt-1.5">{{ $stats['berjalan'] }} Project</p>
                <p class="text-xs text-slate-500 mt-1">Tahap DP s/d Pengiriman</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-sky-50 text-[#0B6E99] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Project Selesai</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1.5">{{ $stats['selesai'] }} Project</p>
                <p class="text-xs text-slate-500 mt-1">Naskah terbit & diterima penulis</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-start justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status On Hold</p>
                <p class="text-2xl font-extrabold text-rose-700 mt-1.5">{{ $stats['on_hold'] }} Project</p>
                <p class="text-xs text-slate-500 mt-1">Menunggu konfirmasi / tertunda</p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.25 9v6m-4.5 0V9M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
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
                placeholder="Cari Penulis, Judul, Asal Lead, Penerbit, Sumber, atau Keterangan..."
                class="w-full h-10 pl-10 pr-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]/20">
        </div>

        <select wire:model.live="filterProses"
            class="h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 outline-none focus:border-[#146C94]">
            <option value="">Proses: Semua Tahap</option>
            @foreach ($prosesOptions as $opt)
                <option value="{{ $opt }}">{{ $opt }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterJenis"
            class="h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm text-slate-700 outline-none focus:border-[#146C94]">
            <option value="">Jenis Buku: Semua</option>
            @foreach ($jenisOptions as $jenis)
                <option value="{{ $jenis }}">{{ $jenis }}</option>
            @endforeach
        </select>

        @if ($search !== '' || $filterProses !== '' || $filterJenis !== '')
            <button type="button" wire:click="resetFilters"
                class="h-10 px-3 text-sm font-medium text-[#146C94] hover:underline">
                Reset
            </button>
        @endif

        <a href="{{ route('tracking-buku.export', ['search' => $search, 'proses' => $filterProses, 'jenis' => $filterJenis]) }}"
            download data-no-loader
            class="h-10 px-3.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-sm font-semibold inline-flex items-center gap-1.5 transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            Export Excel
        </a>

        <button type="button" wire:click="openCreateModal"
            class="h-10 px-4 rounded-xl bg-[#146C94] hover:bg-[#0F5678] text-white text-sm font-semibold inline-flex items-center gap-2 transition cursor-pointer shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Tambah Naskah
        </button>
    </div>

    {{-- Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        {{-- Group Legend Header --}}
        <div class="px-5 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
            <div class="flex flex-wrap items-center gap-4 text-xs font-semibold">
                <span class="inline-flex items-center gap-1.5 text-indigo-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-indigo-500"></span>
                    Identitas &amp; Jadwal Project
                </span>
                <span class="inline-flex items-center gap-1.5 text-emerald-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600"></span>
                    Kelengkapan Naskah &amp; Berkas Produksi
                </span>
            </div>
            <span class="text-xs text-slate-500">Geser tabel ke kanan/kiri untuk melihat seluruh kolom</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[2300px] w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                        <th class="px-4 py-3 bg-indigo-50/60 w-12">No</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[200px]">Penulis</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[230px]">Judul</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[140px]">Proses</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[150px]">Jenis Buku</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[280px]">Timeline Pengerjaan</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[130px]">Tanggal Request</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[120px]">Deadline</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[150px]">Asal Lead</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[170px]">Penulisan</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[160px]">Penerbit</th>
                        <th class="px-4 py-3 bg-indigo-50/60 min-w-[140px]">Sumber</th>

                        {{-- Green Production File Columns --}}
                        @foreach ($fileColumns as $colKey => $colLabel)
                            <th class="px-4 py-3 bg-emerald-50 text-emerald-900 min-w-[190px]">{{ $colLabel }}</th>
                        @endforeach
                        <th class="px-4 py-3 bg-emerald-50 text-emerald-900 min-w-[220px]">Keterangan</th>
                        <th class="px-4 py-3 bg-emerald-50 text-emerald-900 min-w-[120px] text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-[13px] text-slate-700">
                    @forelse ($books as $book)
                        @php
                            $prosesClass = match ($book->proses) {
                                'Selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'On Hold' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'Layouting', 'ISBN' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'Drafting', 'DP' => 'bg-sky-50 text-sky-700 border-sky-200',
                                'Cetak', 'Pengiriman' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr wire:key="book-{{ $book->id }}" class="hover:bg-slate-50/70 align-top">
                            <td class="px-4 py-3.5 text-slate-400 font-medium">
                                {{ ($books->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $book->penulis }}</td>
                            <td class="px-4 py-3.5 italic font-medium text-slate-800">{{ $book->judul }}</td>
                            <td class="px-4 py-3.5">
                                <select wire:change="updateProses({{ $book->id }}, $event.target.value)"
                                    class="text-xs font-semibold px-2.5 py-1 rounded-full border outline-none cursor-pointer {{ $prosesClass }}">
                                    @foreach ($prosesOptions as $opt)
                                        <option value="{{ $opt }}" @selected($book->proses === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $book->jenis_buku }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-pre-line leading-relaxed">{{ $book->timeline ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                {{ $book->tanggal_request ? $book->tanggal_request->translatedFormat('d M Y') : '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                {{ $book->deadline ? $book->deadline->translatedFormat('d M Y') : '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-700">{{ $book->asal_lead ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-700">{{ $book->penulisan ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-xs font-medium text-slate-800">{{ $book->penerbit ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-700">{{ $book->sumber ?: '-' }}</td>

                            {{-- 6 Green File Columns --}}
                            @foreach ($fileColumns as $colKey => $colLabel)
                                @php
                                    $filePath = $book->{$colKey};
                                    $fileUrl = $filePath ? \App\Support\FileStorage::url($filePath) : null;
                                    $fileName = $filePath ? \App\Support\FileStorage::originalFilename($filePath) : null;
                                @endphp
                                <td class="px-4 py-3.5 bg-emerald-50/20">
                                    <div class="flex flex-col gap-1.5">
                                        @if ($fileUrl)
                                            <a href="{{ $fileUrl }}" target="_blank" title="{{ $fileName }}"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-indigo-200 bg-indigo-50/70 text-indigo-700 hover:bg-indigo-100 text-xs font-medium max-w-[175px]">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                </svg>
                                                <span class="truncate">{{ $fileName }}</span>
                                            </a>
                                            <button type="button" wire:click="openFileUploadModal({{ $book->id }}, '{{ $colKey }}')"
                                                class="text-[11px] font-medium text-emerald-700 hover:underline text-left cursor-pointer">
                                                Ganti file
                                            </button>
                                        @else
                                            <button type="button" wire:click="openFileUploadModal({{ $book->id }}, '{{ $colKey }}')"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-dashed border-emerald-400 bg-white hover:bg-emerald-50 text-emerald-700 text-xs font-medium w-fit cursor-pointer transition">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                                </svg>
                                                Upload file
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endforeach

                            <td class="px-4 py-3.5 text-xs text-slate-600 bg-emerald-50/20">{{ $book->keterangan ?: '-' }}</td>
                            <td class="px-4 py-3.5 bg-emerald-50/20 text-center whitespace-nowrap">
                                <button type="button" wire:click="openEditModal({{ $book->id }})"
                                    class="text-xs font-semibold text-[#146C94] hover:underline mr-2 cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="delete({{ $book->id }})"
                                    wire:confirm="Hapus naskah '{{ $book->judul }}'?"
                                    class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="20" class="px-6 py-12 text-center text-sm text-slate-500">
                                Belum ada naskah buku. Klik tombol <strong>+ Tambah Naskah</strong> untuk mulai menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($books->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $books->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>

    {{-- Modal Tambah / Edit Naskah --}}
    @if ($showModal)
        <div wire:click.self="closeModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[rgba(15,40,55,.45)] p-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#146C94]">Project Tracking Buku</p>
                        <h3 class="text-lg font-bold text-slate-900">
                            {{ $editingId ? 'Edit Naskah Buku' : 'Tambah Naskah Baru' }}
                        </h3>
                    </div>
                    <button type="button" wire:click="closeModal"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">
                        ✕
                    </button>
                </div>

                <form wire:submit="save" class="flex-1 overflow-y-auto p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Penulis <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="penulis" placeholder="Contoh: Dr. Hendra Wijaya, M.Pd."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('penulis') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Buku <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="judul" placeholder="Judul naskah buku..."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            @error('judul') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tahap Proses <span class="text-rose-500">*</span></label>
                            <select wire:model="proses"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-sm outline-none focus:border-[#146C94]">
                                @foreach ($prosesOptions as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Buku <span class="text-rose-500">*</span></label>
                            <input type="text" list="jenisBukuList" wire:model="jenis_buku"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                            <datalist id="jenisBukuList">
                                @foreach ($jenisOptions as $jenis)
                                    <option value="{{ $jenis }}"></option>
                                @endforeach
                            </datalist>
                            @error('jenis_buku') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Request</label>
                            <input type="date" wire:model="tanggal_request"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Deadline</label>
                            <input type="date" wire:model="deadline"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Asal Lead</label>
                            <input type="text" wire:model="asal_lead" placeholder="Instagram Ads / WhatsApp / Referral..."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Penulisan</label>
                            <input type="text" wire:model="penulisan" placeholder="Konversi Disertasi / Naskah Siap Terbit..."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Penerbit</label>
                            <input type="text" wire:model="penerbit" placeholder="PT Penerbit Silindo"
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber</label>
                            <input type="text" wire:model="sumber" placeholder="Naskah / Komunitas / Wawancara..."
                                class="w-full h-10 px-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Timeline Pengerjaan</label>
                        <textarea wire:model="timeline" rows="3"
                            placeholder="• Menyusun Isi Materi: ...&#10;• Desain Cover & Layout: ..."
                            class="w-full p-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]"></textarea>
                    </div>

                    {{-- Kelengkapan Naskah & Berkas Produksi (Green Upload Section) --}}
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">
                            Kelengkapan Naskah &amp; Berkas Produksi
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($fileColumns as $colKey => $colLabel)
                                <div class="bg-white rounded-xl border border-emerald-200/80 p-3">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $colLabel }}</label>
                                    @if (! empty($existingFiles[$colKey]))
                                        <div class="flex items-center justify-between gap-2 mb-2 text-xs">
                                            <span class="truncate text-indigo-700 font-medium">
                                                {{ \App\Support\FileStorage::originalFilename($existingFiles[$colKey]) }}
                                            </span>
                                            @if ($editingId)
                                                <button type="button" wire:click="removeFile({{ $editingId }}, '{{ $colKey }}')"
                                                    class="text-rose-600 hover:underline shrink-0 cursor-pointer">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                    <input type="file" wire:model="{{ $colKey }}"
                                        class="block w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200">
                                    @error($colKey) <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                        <textarea wire:model="keterangan" rows="2" placeholder="Catatan tambahan produksi/pengiriman..."
                            class="w-full p-3 rounded-xl border border-slate-300 text-sm outline-none focus:border-[#146C94]"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeModal"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-5 py-2 rounded-xl bg-[#146C94] hover:bg-[#0F5678] text-white text-sm font-semibold cursor-pointer">
                            {{ $editingId ? 'Simpan Perubahan' : 'Simpan Naskah' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Quick Upload File (Green Column Slot) --}}
    @if ($showFileModal)
        <div wire:click.self="closeFileModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[rgba(15,40,55,.45)] p-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-emerald-50/70">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">{{ $fileTargetLabel }}</p>
                        <h3 class="text-sm font-bold text-slate-900 truncate max-w-[320px]">{{ $fileTargetTitle }}</h3>
                    </div>
                    <button type="button" wire:click="closeFileModal"
                        class="p-1 rounded-lg text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
                </div>
                <form wire:submit="saveQuickFile" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih File (maks. 20 MB)</label>
                        <input type="file" wire:model="quickFile"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200">
                        @error('quickFile') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeFileModal"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                            Upload Berkas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
