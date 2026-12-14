<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kehadiran Karyawan - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    {{-- Each role gets its own sidebar: HRD, Legal (staff), or Kadiv Finance.
         Falling back on canManage alone gives Finance the staff sidebar. --}}
    @include($sidebarView ?? (($canManage ?? true) ? 'component_hrd.sidebar' : 'component.sidebar'))

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'parentText' => $breadcrumbParentText ?? 'Dashboard',
                'parentUrl' => $breadcrumbParentUrl ?? $dashboardUrl ?? route('hrd.dashboard'),
                'currentPage' => $canManage ?? true ? 'Monitoring Harian' : 'Monitoring Kehadiran',
                'inline' => true,
            ])

            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <x-page-heading title="Kehadiran Karyawan" icon="calendar" />
                    {{-- Segmented dua-arah: tampilan monitoring saja. Input
                         kehadiran adalah aksi terpisah di kanan. --}}
                    <div class="mt-3 inline-flex rounded-lg border border-[#D5DEE3] bg-white p-0.5" role="tablist" aria-label="Tampilan kehadiran">
                        <span class="rounded-md bg-[#146C94] px-3 py-1.5 text-xs font-semibold text-white" role="tab" aria-selected="true">Harian</span>
                        <a href="{{ $rekapRoute ?? route('hrd.rekapKehadiran') }}" role="tab" aria-selected="false" class="rounded-md px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Rekap Bulanan</a>
                    </div>
                </div>
                @if ($canManage ?? true)
                    <a href="{{ route('hrd.lembarKehadiran') }}"
                        class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 3.487a2.25 2.25 0 0 1 3.182 0l2.469 2.469a2.25 2.25 0 0 1 0 3.182l-10.01 10.01-4.91 1.314 1.314-4.91 10.01-10.01Zm-3.182 0L5.62 11.547" />
                        </svg>
                        Input Kehadiran
                    </a>
                @endif
            </div>


            @if (session('success'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ session('error') }}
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

            {{-- Ringkasan: kartu statistik ringkas --}}
            <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
                @foreach (\App\Support\StatusPalette::ATTENDANCE as $key => $palette)
                    <div class="rounded-xl border border-[#E2E8EC] bg-white p-3 shadow-sm">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $palette['dot'] }}"></span>
                            {{ $palette['label'] }}
                        </div>
                        <div class="mt-1 text-xl font-bold leading-tight {{ $key === 'alpha' && ($counts[$key] ?? 0) > 0 ? 'text-red-700' : 'text-slate-900' }}">{{ $counts[$key] ?? 0 }}</div>
                        @if ($key === 'alpha')
                            <div class="mt-0.5 text-[10px] leading-tight {{ ($alphaUnconfirmedCount ?? 0) > 0 ? 'font-semibold text-rose-600' : 'text-slate-400' }}">
                                {{ $alphaConfirmedCount ?? 0 }} terkonfirmasi · {{ $alphaUnconfirmedCount ?? 0 }} belum
                            </div>
                        @endif
                    </div>
                @endforeach
                @if ($showSpCard ?? true)
                    <a href="{{ $spIndexRoute ?? route('hrd.suratPeringatan.index') }}" class="rounded-xl border border-red-200 bg-white p-3 shadow-sm transition hover:bg-red-50/50">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-red-600">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.01M10.28 3.39a1.85 1.85 0 0 1 3.44 0l7.5 13a1.85 1.85 0 0 1-1.6 2.77H4.38a1.85 1.85 0 0 1-1.6-2.77l7.5-13Z" />
                            </svg>
                            {{ $spCardLabel ?? 'Kandidat SP' }}
                        </div>
                        <div class="mt-1 text-xl font-bold leading-tight text-red-700">{{ $spCandidateCount }}</div>
                        <div class="mt-1 flex items-center gap-1 text-[11px] font-medium text-red-500">
                            Cek detail
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                        </div>
                    </a>
                @endif
            </div>

            {{-- Filter --}}
            <form method="GET" action="{{ $attendanceIndexRoute ?? route('hrd.daftarKehadiran') }}" class="mb-5 flex flex-wrap items-center gap-2">
                <label><span class="sr-only">Dari</span>
                    <input type="date" name="from" aria-label="Dari" value="{{ $filters['from'] }}" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700" />
                </label>
                <label><span class="sr-only">Sampai</span>
                    <input type="date" name="to" aria-label="Sampai" value="{{ $filters['to'] }}" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700" />
                </label>
                <label><span class="sr-only">Divisi</span>
                    <select name="divisi_id" aria-label="Divisi" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua divisi</option>
                        @foreach ($divisis as $divisi)
                            <option value="{{ $divisi->id_divisi }}" @selected($filters['divisi_id'] == $divisi->id_divisi)>{{ $divisi->nama_divisi }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span class="sr-only">Karyawan</span>
                    <select name="karyawan_id" aria-label="Karyawan" class="block h-9 max-w-52 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua karyawan</option>
                        @foreach ($karyawans as $karyawan)
                            <option value="{{ $karyawan->id_karyawan }}" @selected($filters['karyawan_id'] == $karyawan->id_karyawan)>{{ $karyawan->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span class="sr-only">Status</span>
                    <select name="status" aria-label="Status" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \App\Support\StatusPalette::ATTENDANCE[$status]['label'] ?? ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-[#146C94] px-3.5 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Tampilkan</button>
                <a href="{{ $attendanceIndexRoute ?? route('hrd.daftarKehadiran') }}" class="inline-flex h-9 items-center rounded-lg border border-[#D5DEE3] bg-white px-3.5 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Reset</a>
            </form>

            {{-- Tabel kehadiran --}}
            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-5 py-3 font-medium">Karyawan</th>
                                <th class="px-5 py-3 font-medium">Jam</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Keterangan</th>
                                <th class="px-5 py-3 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($attendances->groupBy(fn ($a) => $a->date?->toDateString() ?? '') as $dateKey => $dayAttendances)
                                @php
                                    $dayCounts = $dayAttendances->groupBy('status')->map(fn ($group) => $group->count());
                                    $dayAlphaConfirmed = $dayAttendances->where('status', 'alpha')->where('is_confirmed', true)->count();
                                @endphp
                                <tr class="bg-[#F8FAFC]">
                                    <td colspan="5" class="px-5 py-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-semibold text-[#334155]">
                                                {{ \Carbon\Carbon::parse($dateKey)->locale('id')->translatedFormat('l, d F Y') }}
                                                @if ($dateKey === now()->toDateString())
                                                    <span class="ml-1.5 rounded-full bg-[#146C94] px-1.5 py-0.5 text-[10px] font-bold text-white">Hari ini</span>
                                                @endif
                                                <span class="ml-2 font-normal text-slate-400">{{ $dayAttendances->count() }} karyawan</span>
                                            </span>
                                            <span class="text-[11px] font-normal text-slate-500">
                                                Hadir <span class="font-semibold text-slate-700">{{ $dayCounts->get('hadir', 0) }}</span>
                                                · Terlambat <span class="font-semibold text-slate-700">{{ $dayCounts->get('terlambat', 0) }}</span>
                                                · Izin <span class="font-semibold text-slate-700">{{ ($dayCounts->get('izin', 0) + $dayCounts->get('sakit', 0)) }}</span>
                                                · Alpha <span class="font-semibold {{ ($dayCounts->get('alpha', 0) - $dayAlphaConfirmed) > 0 ? 'text-rose-600' : ($dayCounts->get('alpha', 0) > 0 ? 'text-slate-700' : 'text-slate-400') }}">{{ $dayCounts->get('alpha', 0) }}</span>
                                                @if (($dayCounts->get('alpha', 0) - $dayAlphaConfirmed) > 0)
                                                    <span class="text-rose-500">({{ $dayCounts->get('alpha', 0) - $dayAlphaConfirmed }} belum terkonfirmasi)</span>
                                                @endif
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                @foreach ($dayAttendances as $attendance)
                                <tr class="transition hover:bg-[#F5FAFC]">
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-slate-800">{{ $attendance->karyawan?->nama ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $attendance->karyawan?->divisi?->nama_divisi ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-2.5 whitespace-nowrap text-slate-700">
                                        @if ($attendance->clock_in || $attendance->clock_out)
                                            <div class="text-[10px] font-medium uppercase tracking-wide text-slate-400">Masuk</div>
                                            <div class="font-semibold tabular-nums text-slate-800">{{ $attendance->clock_in ? substr($attendance->clock_in, 0, 5) : '–' }}</div>
                                            <div class="mt-1 text-[10px] font-medium uppercase tracking-wide text-slate-400">Pulang</div>
                                            <div class="tabular-nums">{{ $attendance->clock_out ? substr($attendance->clock_out, 0, 5) : '–' }}</div>
                                            @if ($attendance->late_minutes)
                                                <span class="mt-1 inline-block rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">Telat {{ $attendance->late_minutes }} mnt</span>
                                            @endif
                                        @else
                                            <span class="text-slate-300">–</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <x-status-badge :status="$attendance->status" :palette="\App\Support\StatusPalette::attendance($attendance->status)" :label="\App\Support\StatusPalette::attendance($attendance->status)['label'] ?? $attendance->status" :dot="true" />
                                    </td>
                                    <td class="max-w-xs px-5 py-3 text-xs leading-relaxed">
                                        @if ($attendance->source)
                                            <div><span class="rounded-full border border-[#E2E8EC] bg-[#F8FAFC] px-1.5 py-0.5 font-medium text-slate-500">{{ ['web' => 'Web', 'fingerprint' => 'Fingerprint', 'manual_hr' => 'Manual HRD'][$attendance->source] ?? $attendance->source }}</span></div>
                                        @endif
                                        @if ($attendance->status === 'alpha')
                                            <div class="mb-1 rounded-md border px-2 py-1.5 {{ $attendance->is_confirmed ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-slate-200 bg-slate-50 text-slate-600' }}">
                                                <div class="flex items-center gap-1 font-semibold">
                                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.01M10.28 3.39a1.85 1.85 0 0 1 3.44 0l7.5 13a1.85 1.85 0 0 1-1.6 2.77H4.38a1.85 1.85 0 0 1-1.6-2.77l7.5-13Z" /></svg>
                                                    {{ $attendance->is_confirmed ? 'Alpha terkonfirmasi' : 'Alpha belum terkonfirmasi' }}
                                                </div>
                                                <div class="mt-0.5 text-[11px] font-normal leading-snug opacity-80">
                                                    @if ($attendance->is_confirmed)
                                                        Terhitung menuju kandidat SP bila 3 hari kerja berturut-turut.
                                                    @else
                                                        Finalisasi lewat Input Kehadiran pada tanggal ini.
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                        @if ($attendance->suratIzin)
                                            <div class="truncate text-slate-500" title="{{ $attendance->suratIzin->judul_surat }}">{{ $attendance->suratIzin->judul_surat }}</div>
                                        @endif
                                        @if ($attendance->keterangan)
                                            <div class="text-slate-500">Catatan: {{ $attendance->keterangan }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-right">
                                        <span class="text-xs text-slate-300">—</span>
                                    </td>
                                </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <p class="text-sm text-slate-400">Belum ada data pada periode ini.</p>
                                        @if ($canManage ?? true)
                                            <a href="{{ route('hrd.lembarKehadiran') }}"
                                                class="mt-3 inline-flex h-9 items-center rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">
                                                Input Kehadiran
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF2F5] px-5 py-3">
                    <p class="text-xs text-slate-400">
                        @if (isset($dayPaginator))
                            Menampilkan {{ $dayPaginator->firstItem() ?? 0 }}–{{ $dayPaginator->lastItem() ?? 0 }} dari {{ $dayPaginator->total() }} hari
                            · {{ $attendances->count() }} data
                        @else
                            Menampilkan {{ $attendances->firstItem() ?? 0 }}–{{ $attendances->lastItem() ?? 0 }} dari {{ $attendances->total() }} data
                        @endif
                    </p>
                    {{ isset($dayPaginator) ? $dayPaginator->links('vendor.pagination.custom-links') : $attendances->links('vendor.pagination.custom-links') }}
                </div>
            </div>


        </main>
    </div>

    <script>
    </script>
</body>

</html>
