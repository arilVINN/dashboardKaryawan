<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Notifikasi - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden text-slate-800">
    @include('component_direktur.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
            @include('component.breadcrumbs', [
                'parentText' => 'Dashboard',
                'parentUrl' => route('direktur.dashboard'),
                'currentPage' => 'Pusat Notifikasi',
                'inline' => true,
            ])

            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                @if ($notifikasi->isEmpty())
                    <p class="px-4 py-8 text-center text-[13px] text-[#4B5563]">Belum ada notifikasi.</p>
                @else
                    <div class="divide-y divide-[#EEF2F5]">
                        @foreach ($notifikasi as $item)
                            <a href="{{ $item->urlFor(auth()->user()) }}"
                                class="block px-4 py-3 transition hover:bg-[#F5FAFC] sm:px-5">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-[13px] font-medium text-[#172B36]">{{ $item->judul_notifikasi }}</p>
                                    <span class="shrink-0 text-[11px] text-[#94A3B8]">
                                        {{ $item->created_at?->locale('id')->translatedFormat('j M Y, H:i') ?? $item->tanggal_notifikasi }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[12px] leading-[1.45] text-[#4B5563]">{{ $item->displayMessage() }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </main>
    </div>
</body>

</html>
