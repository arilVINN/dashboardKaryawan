@props(['suratPeringatan'])

@php
    $spPalette = \App\Support\StatusPalette::sp($suratPeringatan->status);
    $steps = [
        ['label' => 'Diteruskan ke Legal', 'at' => $suratPeringatan->forwarded_to_legal_at, 'note' => $suratPeringatan->legalKaryawan?->nama ? 'Ditugaskan ke '.$suratPeringatan->legalKaryawan->nama : null, 'done' => (bool) $suratPeringatan->forwarded_to_legal_at],
        ['label' => 'Diterbitkan', 'at' => $suratPeringatan->issued_at, 'note' => $suratPeringatan->file ? null : 'Menunggu unggahan surat', 'done' => (bool) $suratPeringatan->issued_at],
        ['label' => 'Selesai', 'at' => $suratPeringatan->status === \App\Models\SuratPeringatan::STATUS_SELESAI ? $suratPeringatan->updated_at : null, 'note' => null, 'done' => $suratPeringatan->status === \App\Models\SuratPeringatan::STATUS_SELESAI],
    ];
@endphp

<div class="mb-5 rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-800">{{ $suratPeringatan->karyawan?->nama ?? '-' }}</h2>
            <p class="text-sm text-slate-400">
                {{ $suratPeringatan->karyawan?->divisi?->nama_divisi ?? '-' }}
                @if ($suratPeringatan->sp_number) · {{ $suratPeringatan->sp_number }}@endif
                · {{ $suratPeringatan->trigger_start?->locale('id')->translatedFormat('d M Y') }} – {{ $suratPeringatan->trigger_end?->locale('id')->translatedFormat('d M Y') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-md border border-[#D5DEE3] bg-[#F8FAFC] px-2 py-0.5 text-[11px] font-semibold text-slate-600">SP{{ $suratPeringatan->level }}</span>
            <x-status-badge :status="$suratPeringatan->status" :palette="$spPalette" :label="$spPalette['label'] ?? $suratPeringatan->statusLabel()" :dot="true" />
        </div>
    </div>

    @if ($suratPeringatan->catatan)
        <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Catatan: {{ $suratPeringatan->catatan }}</p>
    @endif
    @if ($suratPeringatan->file)
        <p class="mt-2 text-sm">
            <a href="{{ route('suratPeringatan.file', $suratPeringatan) }}" target="_blank" class="font-medium text-[#0097B2] hover:underline">Lihat file SP terbitan</a>
        </p>
    @endif

    {{-- Linimasa proses --}}
    <ol class="mt-4 grid gap-3 border-t border-[#EEF2F5] pt-4 sm:grid-cols-3">
        @foreach ($steps as $index => $step)
            <li class="flex gap-2.5">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $step['done'] ? 'bg-[#146C94] text-white' : 'border border-[#D5DEE3] bg-white text-slate-400' }}">{{ $index + 1 }}</span>
                <span class="min-w-0">
                    <span class="block text-xs font-semibold {{ $step['done'] ? 'text-slate-800' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                    <span class="block text-[11px] {{ $step['done'] ? 'text-slate-500' : 'text-slate-400' }}">
                        {{ $step['at'] ? $step['at']->locale('id')->translatedFormat('d M Y H:i') : ($step['note'] ?? 'Menunggu') }}
                    </span>
                </span>
            </li>
        @endforeach
    </ol>
</div>
