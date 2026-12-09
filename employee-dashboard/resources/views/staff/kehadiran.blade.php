<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kehadiran Saya - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include('component.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'parentText' => 'Dashboard',
                'parentUrl' => url('/'),
                'currentPage' => 'Kehadiran Saya',
                'inline' => true,
            ])

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <x-page-heading title="Kehadiran Saya" icon="calendar" />
                <form method="GET" action="{{ route('staff.kehadiran.index') }}" class="flex items-end gap-2">
                    <label><span class="sr-only">Bulan</span>
                        <input type="month" name="month" aria-label="Bulan" value="{{ $monthStart->format('Y-m') }}" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700" />
                    </label>
                    <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-[#146C94] px-3.5 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Tampilkan</button>
                </form>
            </div>

            <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7">
                @foreach (\App\Support\StatusPalette::ATTENDANCE as $key => $palette)
                    <div class="rounded-xl border border-[#E2E8EC] bg-white p-3 shadow-sm">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $palette['dot'] }}"></span>
                            {{ $palette['label'] }}
                        </div>
                        <div class="mt-1 text-xl font-bold leading-tight text-slate-900">{{ $counts[$key] ?? 0 }}</div>
                    </div>
                @endforeach
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-5 py-3 font-medium">Jam</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($attendances->groupBy(fn ($a) => $a->date?->toDateString() ?? '') as $dateKey => $dayAttendances)
                                <tr class="bg-[#F8FAFC]">
                                    <td colspan="3" class="px-5 py-2 text-xs font-semibold text-[#334155]">
                                        {{ \Carbon\Carbon::parse($dateKey)->locale('id')->translatedFormat('l, d F Y') }}
                                    </td>
                                </tr>
                                @foreach ($dayAttendances as $attendance)
                                    <tr class="transition hover:bg-[#F5FAFC]">
                                        <td class="px-5 py-3 whitespace-nowrap text-slate-700">
                                            @if ($attendance->clock_in || $attendance->clock_out)
                                                {{ $attendance->clock_in ? substr($attendance->clock_in, 0, 5) : '–' }} – {{ $attendance->clock_out ? substr($attendance->clock_out, 0, 5) : '–' }}
                                            @else
                                                <span class="text-slate-300">–</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 whitespace-nowrap">
                                            <x-status-badge :status="$attendance->status" :palette="\App\Support\StatusPalette::attendance($attendance->status)" :label="\App\Support\StatusPalette::attendance($attendance->status)['label'] ?? $attendance->status" :dot="true" />
                                        </td>
                                        <td class="max-w-md px-5 py-3 text-xs leading-relaxed">
                                            @if ($attendance->source)
                                                <div><span class="rounded-full border border-[#E2E8EC] bg-[#F8FAFC] px-1.5 py-0.5 font-medium text-slate-500">{{ $sourceLabels[$attendance->source] ?? $attendance->source }}</span></div>
                                            @endif
                                            @if ($attendance->outside_geofence)
                                                <div class="font-medium text-amber-600">Di luar area{{ $attendance->distance_m ? ' ('.$attendance->distance_m.' m)' : '' }}</div>
                                            @endif
                                            @if ($attendance->has_missing_location)
                                                <div class="font-medium text-amber-600">Tanpa lokasi</div>
                                            @endif
                                            @if ($attendance->has_low_accuracy)
                                                <div class="font-medium text-amber-600">Akurasi lokasi rendah</div>
                                            @endif
                                            @if ($attendance->late_minutes)
                                                <div>Telat {{ $attendance->late_minutes }} menit</div>
                                            @endif
                                            @if ($attendance->suratIzin)
                                                <div class="truncate text-slate-500" title="{{ $attendance->suratIzin->judul_surat }}">{{ $attendance->suratIzin->judul_surat }}</div>
                                            @endif
                                            @if ($attendance->manual_note)
                                                <div class="text-slate-500">Catatan HRD: {{ $attendance->manual_note }}</div>
                                            @endif
                                            @if ($attendance->punch_note)
                                                <div class="text-slate-500">Catatan manual: {{ $attendance->punch_note }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-sm text-slate-400">Belum ada data pada bulan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF2F5] px-5 py-3">
                    <p class="text-xs text-slate-400">
                        Menampilkan {{ $attendances->firstItem() ?? 0 }}–{{ $attendances->lastItem() ?? 0 }} dari {{ $attendances->total() }} data
                    </p>
                    {{ $attendances->links('vendor.pagination.custom-links') }}
                </div>
            </div>
        </main>
    </div>
</body>

</html>
