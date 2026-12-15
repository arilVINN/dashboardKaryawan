<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Peringatan Legal - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include('component.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'parentText' => 'Monitoring Kehadiran',
                'parentUrl' => route('legal.kehadiran'),
                'currentPage' => 'Surat Peringatan',
                'inline' => true,
            ])

            <div class="mb-5">
                <x-page-heading title="Surat Peringatan" icon="document" />
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('legal.suratPeringatan.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
                <label><span class="sr-only">Status</span>
                    <select name="status" aria-label="Status" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $value => $palette)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $palette['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span class="sr-only">Cari karyawan</span>
                    <input type="search" name="q" aria-label="Cari karyawan" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama karyawan…"
                        class="block h-9 w-56 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700" />
                </label>
                <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-[#146C94] px-3.5 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Tampilkan</button>
                <a href="{{ route('legal.suratPeringatan.index') }}" class="inline-flex h-9 items-center rounded-lg border border-[#D5DEE3] bg-white px-3.5 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Reset</a>
            </form>

            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-[#EEF2F5] px-5 py-3">
                    <svg class="h-4 w-4 shrink-0 text-red-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.01M10.28 3.39a1.85 1.85 0 0 1 3.44 0l7.5 13a1.85 1.85 0 0 1-1.6 2.77H4.38a1.85 1.85 0 0 1-1.6-2.77l7.5-13Z" />
                    </svg>
                    <h2 class="text-sm font-medium text-slate-800">Antrean Surat Peringatan</h2>
                    @if (($pendingCount ?? 0) > 0)
                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">{{ $pendingCount }} menunggu</span>
                    @endif
                    @foreach ($statusOptions as $value => $palette)
                        @if (($value !== 'diteruskan_legal') && (($statusCounts[$value] ?? 0) > 0))
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" style="background-color: {{ $palette['bg'] }}; color: {{ $palette['dot'] }};">{{ $palette['label'] }} {{ $statusCounts[$value] }}</span>
                        @endif
                    @endforeach
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-5 py-3 font-medium">Karyawan</th>
                                <th class="px-5 py-3 font-medium">Level</th>
                                <th class="px-5 py-3 font-medium">Periode Alpha</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($suratPeringatans as $sp)
                                <tr class="transition hover:bg-[#F5FAFC]">
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-slate-800">{{ $sp->karyawan?->nama ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $sp->karyawan?->divisi?->nama_divisi ?? '-' }}@if ($sp->sp_number) · {{ $sp->sp_number }}@endif</div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md border border-[#D5DEE3] bg-[#F8FAFC] px-2 py-0.5 text-[11px] font-semibold text-slate-600">SP{{ $sp->level }}</span>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs">{{ $sp->trigger_start?->format('d M Y') }} – {{ $sp->trigger_end?->format('d M Y') }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        @php($spPalette = \App\Support\StatusPalette::sp($sp->status))
                                        <x-status-badge :status="$sp->status" :palette="$spPalette" :label="$spPalette['label'] ?? $sp->statusLabel()" :dot="true" />
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-right">
                                        <a href="{{ route('legal.suratPeringatan.show', $sp) }}" aria-label="Lihat detail SP {{ $sp->karyawan?->nama }}"
                                            class="inline-flex items-center gap-1 rounded-md border border-[#D5DEE3] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#146C94] transition hover:bg-[#F1F5F9]">
                                            Detail
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                        Tidak ada SP pada filter ini.
                                        <a href="{{ route('legal.suratPeringatan.index') }}" class="font-medium text-[#146C94] hover:underline">Hapus filter</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF2F5] px-5 py-3">
                    <p class="text-xs text-slate-400">
                        Menampilkan {{ $suratPeringatans->firstItem() ?? 0 }}–{{ $suratPeringatans->lastItem() ?? 0 }} dari {{ $suratPeringatans->total() }} data
                    </p>
                    {{ $suratPeringatans->links('vendor.pagination.custom-links') }}
                </div>
            </div>

            <a href="{{ route('legal.kehadiran') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-[#146C94] hover:underline">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" /></svg>
                Kembali ke Monitoring Kehadiran
            </a>
        </main>
    </div>
</body>

</html>
