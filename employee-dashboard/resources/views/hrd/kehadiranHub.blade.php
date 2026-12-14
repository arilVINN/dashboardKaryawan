<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kehadiran - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include('component_hrd.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'parentText' => 'Dashboard',
                'parentUrl' => route('hrd.dashboard'),
                'currentPage' => 'Kehadiran',
                'inline' => true,
            ])

            <div class="mb-5">
                <x-page-heading title="Kehadiran Karyawan" icon="calendar" />
                <p class="mt-1 text-sm text-slate-500">{{ now()->locale('id')->translatedFormat('l, d F Y') }} · {{ $todayCounts['alpha'] ?? 0 }} alpha hari ini</p>
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Ringkasan hari ini --}}
            <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7">
                @foreach (\App\Support\StatusPalette::ATTENDANCE as $key => $palette)
                    <div class="rounded-xl border border-[#E2E8EC] bg-white p-3 shadow-sm">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $palette['dot'] }}"></span>
                            {{ $palette['label'] }}
                        </div>
                        <div class="mt-1 text-xl font-bold leading-tight {{ $key === 'alpha' && ($todayCounts[$key] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ $todayCounts[$key] ?? 0 }}</div>
                    </div>
                @endforeach
            </div>

            {{-- Pintasan halaman kehadiran --}}
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <a href="{{ route('hrd.daftarKehadiran') }}" class="group rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm transition hover:border-[#146C94] hover:shadow">
                    <span class="inline-flex rounded-lg bg-[#E3F1F7] p-2.5 text-[#146C94]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" /></svg>
                    </span>
                    <h2 class="mt-3 text-base font-semibold text-slate-800">Monitoring Harian</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">Pantau kehadiran berdasarkan tanggal: status tiap karyawan, alpha yang belum terkonfirmasi, dan kandidat SP.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-[#146C94]">Buka monitoring
                        <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </span>
                </a>

                <a href="{{ route('hrd.lembarKehadiran') }}" class="group rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm transition hover:border-[#146C94] hover:shadow">
                    <span class="inline-flex rounded-lg bg-[#E3F1F7] p-2.5 text-[#146C94]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 3.487a2.25 2.25 0 0 1 3.182 0l2.469 2.469a2.25 2.25 0 0 1 0 3.182l-10.01 10.01-4.91 1.314 1.314-4.91 10.01-10.01Zm-3.182 0L5.62 11.547" /></svg>
                    </span>
                    <h2 class="mt-3 text-base font-semibold text-slate-800">Input Kehadiran</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">Lembar harian untuk checklist dan status tiap karyawan. Baris dari pengajuan disetujui terkunci otomatis.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-[#146C94]">Isi lembar hari ini
                        <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </span>
                </a>

                <a href="{{ route('hrd.rekapKehadiran') }}" class="group rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm transition hover:border-[#146C94] hover:shadow">
                    <span class="inline-flex rounded-lg bg-[#E3F1F7] p-2.5 text-[#146C94]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>
                    </span>
                    <h2 class="mt-3 text-base font-semibold text-slate-800">Rekap Bulanan</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">Matriks kehadiran sebulan per karyawan dengan total dan persentase — untuk monitoring dan rekap payroll.</p>
                    <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-[#146C94]">Lihat rekap
                        <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </span>
                </a>

                <a href="{{ route('hrd.suratPeringatan.index') }}" class="group rounded-xl border border-red-200 bg-white p-5 shadow-sm transition hover:border-red-400 hover:shadow">
                    <span class="inline-flex rounded-lg bg-red-50 p-2.5 text-red-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.01M10.28 3.39a1.85 1.85 0 0 1 3.44 0l7.5 13a1.85 1.85 0 0 1-1.6 2.77H4.38a1.85 1.85 0 0 1-1.6-2.77l7.5-13Z" /></svg>
                    </span>
                    <h2 class="mt-3 text-base font-semibold text-slate-800">Surat Peringatan</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                        @if ($kandidatCount > 0)
                            <span class="font-semibold text-red-600">{{ $kandidatCount }} kandidat</span> menunggu diteruskan ke Legal.
                        @else
                            Kandidat SP dari alpha terkonfirmasi yang diteruskan ke Legal.
                        @endif
                    </p>
                    <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-red-600">Cek detail
                        <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </span>
                </a>
            </div>
        </main>
    </div>
</body>

</html>
