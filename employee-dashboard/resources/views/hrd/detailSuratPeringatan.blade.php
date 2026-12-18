<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Surat Peringatan - PT Silindo</title>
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
                'parentText' => 'Surat Peringatan',
                'parentUrl' => route('hrd.suratPeringatan.index'),
                'currentPage' => 'Detail SP',
                'inline' => true,
            ])

            <div class="mb-5">
                <x-page-heading title="Detail Surat Peringatan" icon="document" />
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

            @include('hrd.partials.sp-header', ['suratPeringatan' => $suratPeringatan])

            @include('hrd.partials.sp-evidence', ['suratPeringatan' => $suratPeringatan, 'attendances' => $attendances, 'evidenceValid' => $evidenceValid])

            @php($hrdDecidable = in_array($suratPeringatan->status, \App\Services\SuratPeringatanService::HRD_DECIDABLE, true))

            @if ($canAct && $hrdDecidable)
                <div class="mt-5 grid gap-5 lg:grid-cols-2">
                    @if ($evidenceValid)
                        <form method="POST" action="{{ route('hrd.suratPeringatan.forward', $suratPeringatan) }}" class="rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                            @csrf
                            <h3 class="text-sm font-medium text-slate-800">Teruskan ke Legal</h3>
                            <p class="mt-1 text-xs text-slate-500">
                                SP akan ditugaskan ke Kepala Legal untuk diterbitkan. Pastikan bukti alpha di atas sudah sesuai.
                            </p>
                            <button type="submit" class="mt-3 inline-flex h-9 items-center rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">
                                {{ $suratPeringatan->status === \App\Models\SuratPeringatan::STATUS_KEMBALI_KE_HRD ? 'Teruskan Lagi ke Legal' : 'Teruskan ke Legal' }}
                            </button>
                        </form>
                    @else
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                            Penerusan dikunci karena bukti alpha tidak lagi valid. Perbaiki absensi terkait atau batalkan SP ini.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('hrd.suratPeringatan.cancel', $suratPeringatan) }}" id="cancelSpForm" class="rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-medium text-slate-800">Batalkan SP</h3>
                        <p class="mt-1 text-xs text-slate-500">Kandidat yang dibatalkan tidak dikirim ke Legal dan tidak menaikkan level SP berikutnya.</p>
                        <input type="text" name="catatan" maxlength="500" placeholder="Alasan batal (opsional)"
                            class="mt-3 w-full rounded-lg border border-[#D5DEE3] px-3 py-2 text-sm" />
                        <button type="button" data-modal-open="modalKonfirmasiBatalkan"
                            class="mt-3 inline-flex h-9 items-center rounded-lg border border-red-200 bg-white px-4 text-sm font-semibold text-red-600 transition hover:bg-red-50">Batalkan SP</button>
                    </form>
                </div>

                {{-- Modal konfirmasi pembatalan --}}
                <div id="modalKonfirmasiBatalkan"
                     class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)] transition-opacity duration-150 ease-in-out"
                     role="presentation">
                    <div data-modal-panel role="dialog" aria-modal="true" aria-labelledby="modalKonfirmasiBatalkanTitle"
                         class="w-full max-w-md scale-95 translate-y-2 rounded-xl bg-white p-6 shadow-[0_8px_16px_rgba(0,0,0,0.12)] transition-all duration-150 ease-in-out">
                        <h3 id="modalKonfirmasiBatalkanTitle" class="text-[15px] font-semibold text-[#172B36]">Batalkan SP ini?</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            SP{{ $suratPeringatan->level }} untuk {{ $suratPeringatan->karyawan?->nama ?? '-' }} akan dibatalkan dan tidak diteruskan ke Legal.
                        </p>
                        <div class="mt-4 flex items-center justify-end gap-2">
                            <button type="button" data-modal-close="modalKonfirmasiBatalkan"
                                class="rounded-lg border border-[#D5DEE3] bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Tidak</button>
                            <button type="button" id="confirmCancelSpButton"
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700">Ya, Batalkan</button>
                        </div>
                    </div>
                </div>

                <script>
                    document.getElementById('confirmCancelSpButton')?.addEventListener('click', function () {
                        document.getElementById('cancelSpForm')?.submit();
                    });
                </script>
            @endif

            <a href="{{ route('hrd.suratPeringatan.index') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-[#146C94] hover:underline">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" /></svg>
                Kembali ke daftar SP
            </a>
        </main>
    </div>
</body>

</html>
