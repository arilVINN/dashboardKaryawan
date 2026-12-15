<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Kehadiran - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    {{-- Each role gets its own sidebar (HRD / Legal staff / Kadiv Finance). --}}
    @include($sidebarView ?? (($canManage ?? true) ? 'component_hrd.sidebar' : 'component.sidebar'))

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'parentText' => $breadcrumbParentText ?? 'Dashboard',
                'parentUrl' => $breadcrumbParentUrl ?? $dashboardUrl ?? route('hrd.dashboard'),
                'currentPage' => 'Rekap Kehadiran',
                'inline' => true,
            ])

            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <x-page-heading title="Rekap Kehadiran Bulanan" icon="calendar" />
                    <div class="mt-3 inline-flex rounded-lg border border-[#D5DEE3] bg-white p-0.5" role="tablist" aria-label="Tampilan kehadiran">
                        <a href="{{ $attendanceIndexRoute ?? route('hrd.daftarKehadiran') }}" role="tab" aria-selected="false" class="rounded-md px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Harian</a>
                        <span class="rounded-md bg-[#146C94] px-3 py-1.5 text-xs font-semibold text-white" role="tab" aria-selected="true">Rekap Bulanan</span>
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ $rekapRoute ?? route($canManage ? 'hrd.rekapKehadiran' : 'legal.rekapKehadiran') }}" class="mb-5 flex flex-wrap items-center gap-2">
                @php
                    $selectedMonth = \Carbon\Carbon::createFromFormat('Y-m', $filters['month'])->locale('id')->translatedFormat('M Y');
                @endphp
                <div class="relative h-9 w-32">
                    <span class="pointer-events-none absolute inset-0 flex items-center justify-between gap-2 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <span class="js-native-month-display tabular-nums">{{ $selectedMonth }}</span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" /></svg>
                    </span>
                    <input type="month" name="month" aria-label="Bulan" value="{{ $filters['month'] }}"
                        class="js-native-month absolute inset-0 h-full w-full cursor-pointer opacity-0" />
                </div>
                <label><span class="sr-only">Divisi</span>
                    <select name="divisi_id" aria-label="Divisi" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua divisi</option>
                        @foreach ($divisis as $divisi)
                            <option value="{{ $divisi->id_divisi }}" @selected($filters['divisi_id'] == $divisi->id_divisi)>{{ $divisi->nama_divisi }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span class="sr-only">Cari nama</span>
                    <input type="search" name="q" aria-label="Cari nama" value="{{ $filters['q'] }}" placeholder="Cari nama…" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700" />
                </label>
                <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-[#146C94] px-3.5 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Tampilkan</button>
                <a href="{{ $rekapRoute ?? route($canManage ? 'hrd.rekapKehadiran' : 'legal.rekapKehadiran') }}" class="inline-flex h-9 items-center rounded-lg border border-[#D5DEE3] bg-white px-3.5 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Reset</a>
            </form>

            {{-- Legenda status --}}
            <div class="mb-3 flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                @foreach (\App\Support\StatusPalette::ATTENDANCE as $key => $palette)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $palette['dot'] }}"></span>
                        {{ $palette['label'] }}
                    </span>
                @endforeach
                <span class="text-slate-400">· {{ $monthStart->locale('id')->translatedFormat('F Y') }} · {{ count($workdays) }} hari kerja</span>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="max-h-[70vh] overflow-auto">
                    <table class="w-full border-collapse text-left text-sm text-slate-600">
                        <thead class="sticky top-0 z-20 bg-[#EAF4F8] text-[11px] text-[#334155]">
                            <tr>
                                <th class="sticky left-0 z-30 min-w-[220px] border-b border-r border-[#DCE7EC] bg-[#EAF4F8] px-4 py-2.5 font-medium">Karyawan</th>
                                @foreach ($workdays as $day)
                                    <th class="border-b border-[#DCE7EC] px-1.5 py-2 text-center font-medium {{ $day->isToday() ? 'bg-[#DCEEFE]' : '' }}" title="{{ $day->locale('id')->translatedFormat('l, d F Y') }}">
                                        <div class="text-[10px] font-normal text-slate-400">{{ $day->locale('id')->translatedFormat('D') }}</div>
                                        <div>{{ $day->day }}</div>
                                    </th>
                                @endforeach
                                <th class="border-b border-l border-[#DCE7EC] px-3 py-2 text-center font-medium" title="Hadir + Terlambat / hari kerja">Hadir %</th>
                                <th class="border-b border-[#DCE7EC] px-2 py-2 text-center font-medium">H</th>
                                <th class="border-b border-[#DCE7EC] px-2 py-2 text-center font-medium">T</th>
                                <th class="border-b border-[#DCE7EC] px-2 py-2 text-center font-medium">I</th>
                                <th class="border-b border-[#DCE7EC] px-2 py-2 text-center font-medium">S</th>
                                <th class="border-b border-[#DCE7EC] px-2 py-2 text-center font-medium">C</th>
                                <th class="border-b border-[#DCE7EC] px-2 py-2 text-center font-medium">D</th>
                                <th class="border-b border-[#DCE7EC] px-2 py-2 text-center font-medium">A</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($matrix as $row)
                                <tr class="border-b border-[#EEF2F5] transition hover:bg-[#F5FAFC]">
                                    <td class="sticky left-0 z-10 border-r border-[#EEF2F5] bg-white px-4 py-2">
                                        <div class="font-medium text-slate-800">{{ $row['employee']->nama }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $row['employee']->divisi?->nama_divisi ?? '-' }}</div>
                                    </td>
                                    @foreach ($workdays as $day)
                                        @php
                                            $cell = $row['cells'][$day->toDateString()] ?? null;
                                            $palette = $cell ? \App\Support\StatusPalette::attendance($cell->status) : null;
                                            $cellUrl = ($attendanceIndexRoute ?? route('hrd.daftarKehadiran')).'?'.http_build_query([
                                                'from' => $day->toDateString(),
                                                'to' => $day->toDateString(),
                                                'karyawan_id' => $row['employee']->id_karyawan,
                                            ]);
                                            $tooltip = $day->locale('id')->translatedFormat('d M').' · '.($palette['label'] ?? 'Belum ada data');
                                            if ($cell && ($cell->clock_in || $cell->clock_out)) {
                                                $tooltip .= ' · '.($cell->clock_in ? substr($cell->clock_in, 0, 5) : '–').'–'.($cell->clock_out ? substr($cell->clock_out, 0, 5) : '–');
                                            }
                                            if ($cell?->late_minutes) {
                                                $tooltip .= ' · telat '.$cell->late_minutes.' mnt';
                                            }
                                        @endphp
                                        <td class="px-1 py-2 text-center">
                                            @if ($cell)
                                                <a href="{{ $cellUrl }}" title="{{ $tooltip }}" aria-label="{{ $tooltip }}"
                                                   class="mx-auto flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-bold"
                                                   style="background-color: {{ $palette['bg'] }}; border: 1px solid {{ $palette['border'] }}; color: {{ $palette['dot'] }};">
                                                    {{ strtoupper(substr($palette['label'], 0, 1)) }}
                                                </a>
                                            @else
                                                <span class="text-slate-300" title="{{ $tooltip }}">–</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="border-l border-[#EEF2F5] px-3 py-2 text-center">
                                        <span class="font-semibold {{ $row['percentage'] >= 80 ? 'text-emerald-600' : ($row['percentage'] >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $row['percentage'] }}%</span>
                                    </td>
                                    @foreach (['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'dinas', 'alpha'] as $status)
                                        <td class="px-2 py-2 text-center {{ $status === 'alpha' && $row['totals']['alpha'] > 0 ? 'font-semibold text-red-600' : 'text-slate-600' }}">{{ $row['totals'][$status] ?? 0 }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($workdays) + 9 }}" class="px-6 py-10 text-center text-sm text-slate-400">Belum ada karyawan / data pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="mt-3 text-[11px] text-slate-400">
                Persentase = (Hadir + Terlambat) ÷ hari kerja yang sudah berjalan. Klik sel untuk melihat detail harian karyawan tersebut.
            </p>
        </main>
    </div>

    <script>
        // Format tampilan bulan sebagai MMM yyyy (Indonesia) dari nilai yyyy-mm input month.
        (function () {
            var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            document.querySelectorAll('.js-native-month').forEach(function (input) {
                var display = input.closest('.relative')?.querySelector('.js-native-month-display');
                if (!display) return;
                input.addEventListener('change', function () {
                    var parts = (input.value || '').split('-').map(Number);
                    if (parts.length === 2 && parts[0] && parts[1] >= 1 && parts[1] <= 12) {
                        display.textContent = MONTHS[parts[1] - 1] + ' ' + parts[0];
                    }
                });
            });
        })();
    </script>
</body>

</html>
