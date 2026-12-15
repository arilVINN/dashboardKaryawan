<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Peringatan - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include('component_hrd.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'rootText' => 'Dashboard',
                'rootUrl' => route('hrd.dashboard'),
                'parentText' => 'Kehadiran',
                'parentUrl' => route('hrd.kehadiran.hub'),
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

            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-[#EEF2F5] px-5 py-3">
                    <svg class="h-4 w-4 shrink-0 text-red-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.01M10.28 3.39a1.85 1.85 0 0 1 3.44 0l7.5 13a1.85 1.85 0 0 1-1.6 2.77H4.38a1.85 1.85 0 0 1-1.6-2.77l7.5-13Z" />
                    </svg>
                    <h2 class="text-sm font-medium text-slate-800">Surat Peringatan dari Alpha Terkonfirmasi</h2>
                    @if (($kandidatCount ?? 0) > 0)
                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">{{ $kandidatCount }} kandidat</span>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-5 py-3 font-medium">Karyawan</th>
                                <th class="px-5 py-3 font-medium">Level</th>
                                <th class="px-5 py-3 font-medium">Periode Alpha</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Legal</th>
                                <th class="px-5 py-3 font-medium text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($suratPeringatans as $sp)
                                <tr class="transition hover:bg-[#F5FAFC]">
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-slate-800">{{ $sp->karyawan?->nama ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $sp->karyawan?->divisi?->nama_divisi ?? '-' }}@if ($sp->sp_number) · {{ $sp->sp_number }}@endif</div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap"><x-status-badge :status="'menunggu'" :label="'SP'.$sp->level" :dot="true" /></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs">{{ $sp->trigger_start?->format('d M Y') }} – {{ $sp->trigger_end?->format('d M Y') }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs font-medium">
                                        {{ $sp->statusLabel() }}
                                        @if ($sp->status === 'kembali_ke_hrd' && $sp->catatan)
                                            <div class="mt-0.5 max-w-56 whitespace-normal font-normal text-slate-400" title="{{ $sp->catatan }}">{{ $sp->catatan }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs">
                                        {{ $sp->legalKaryawan?->nama ?? '-' }}
                                        @if ($sp->file)
                                            <div><a href="{{ route('suratPeringatan.file', $sp) }}" target="_blank" class="font-medium text-[#0097B2] hover:underline">Lihat file</a></div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-right">
                                        @if (($canAct ?? true) && in_array($sp->status, ['kandidat', 'kembali_ke_hrd'], true))
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                @if ($sp->evidence_valid ?? true)
                                                    <form method="POST" action="{{ route('hrd.suratPeringatan.forward', $sp) }}">
                                                        @csrf
                                                        <button type="submit" class="rounded-md bg-[#146C94] px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0F5A7A]">{{ $sp->status === 'kembali_ke_hrd' ? 'Teruskan Lagi ke Legal' : 'Teruskan ke Legal' }}</button>
                                                    </form>
                                                @else
                                                    <span class="rounded-md bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-700">Bukti alpha tidak valid</span>
                                                @endif
                                                <button type="button" class="js-sp-cancel-btn rounded-md border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50" data-target="spCancel{{ $sp->id }}">Batalkan</button>
                                            </div>
                                            <form method="POST" action="{{ route('hrd.suratPeringatan.cancel', $sp) }}" id="spCancel{{ $sp->id }}" class="mt-2 hidden items-center justify-end gap-1.5">
                                                @csrf
                                                <input type="text" name="catatan" maxlength="500" placeholder="Alasan batal (opsional)" class="w-44 rounded-md border border-[#D5DEE3] px-2 py-1.5 text-xs" />
                                                <button type="submit" class="rounded-md bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700">Ya, Batalkan</button>
                                            </form>
                                        @elseif (in_array($sp->status, ['kandidat', 'kembali_ke_hrd'], true))
                                            <span class="text-xs italic text-slate-400">Hanya baca</span>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">Belum ada kandidat SP.</td>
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

        </main>
    </div>

    <script>
        // Form alasan batal SP hanya tampil setelah Batalkan diklik.
        document.querySelectorAll('.js-sp-cancel-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var form = document.getElementById(btn.dataset.target);
                if (form) {
                    form.classList.toggle('hidden');
                    form.classList.toggle('flex');
                }
            });
        });
    </script>
</body>

</html>
