@props(['suratPeringatan', 'attendances', 'evidenceValid' => true])

@if (! $evidenceValid && in_array($suratPeringatan->status, ['diteruskan_legal', 'diterbitkan', 'selesai'], true))
    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Bukti alpha untuk SP ini sudah berubah (mis. izin disetujui atau absensi dikoreksi).
        @if ($suratPeringatan->status === 'diteruskan_legal')
            Kembalikan SP ini ke HRD untuk ditinjau sebelum menerbitkan.
        @else
            SP sudah final; catat temuan ini untuk ditinjau HRD/Legal.
        @endif
    </div>
@endif

<div class="mb-2 flex flex-wrap items-end justify-between gap-2">
    <h3 class="text-sm font-medium text-slate-800">Bukti Kehadiran Periode Alpha</h3>
    <p class="text-xs text-slate-500">{{ $attendances->count() }} hari kerja · {{ $attendances->where('is_confirmed', true)->count() }} alpha terkonfirmasi HRD</p>
</div>
<div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600">
            <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                <tr>
                    <th class="px-5 py-3 font-medium">Tanggal</th>
                    <th class="px-5 py-3 font-medium">Jam</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#EEF2F5]">
                @forelse ($attendances as $attendance)
                    <tr class="transition hover:bg-[#F5FAFC]">
                        <td class="px-5 py-3 whitespace-nowrap font-medium text-slate-800">
                            {{ $attendance->date?->locale('id')->translatedFormat('l, d F Y') }}
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            {{ $attendance->clock_in ? substr($attendance->clock_in, 0, 5) : '–' }} – {{ $attendance->clock_out ? substr($attendance->clock_out, 0, 5) : '–' }}
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <x-status-badge :status="$attendance->status" :palette="\App\Support\StatusPalette::attendance($attendance->status)" :label="\App\Support\StatusPalette::attendance($attendance->status)['label'] ?? $attendance->status" :dot="true" />
                        </td>
                        <td class="max-w-xs px-5 py-3 text-xs leading-relaxed">
                            @if ($attendance->suratIzin)
                                <div class="text-slate-500">{{ $attendance->suratIzin->judul_surat }}</div>
                            @endif
                            @if ($attendance->keterangan)
                                <div class="text-slate-500">Catatan: {{ $attendance->keterangan }}</div>
                            @endif
                            @if ($attendance->is_confirmed)
                                <div class="font-medium text-rose-700">Alpha terkonfirmasi HRD</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data bukti pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
