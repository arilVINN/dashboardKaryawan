@php
    $role = strtolower(auth()->user()?->role?->nama_role ?? 'staff');
    $sidebar = match (true) {
        auth()->user()?->isDirektur() => 'component_direktur.sidebar',
        $role === 'kadiv' => 'component_kadiv.sidebar',
        $role === 'hrd' => 'component_hrd.sidebar',
        default => 'component.sidebar',
    };
    $dashboardUrl = match (true) {
        auth()->user()?->isDirektur() => route('direktur.dashboard'),
        $role === 'kadiv' => route('kadiv.dashboard'),
        $role === 'hrd' => route('hrd.dashboard'),
        default => url('/'),
    };
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Tracking Buku - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include($sidebar)

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-6 sm:p-8 pt-6 space-y-6">
            <div>
                @include('component.breadcrumbs', [
                    'parentText' => 'Dashboard',
                    'parentUrl' => $dashboardUrl,
                    'currentPage' => 'Project Tracking Buku',
                    'inline' => true,
                ])
                <div class="flex items-center gap-3 mt-1">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">Project Tracking Buku</h1>
                        <p class="text-xs text-slate-500">Pemantauan alur produksi naskah &amp; kelengkapan berkas Divisi Publikasi Buku</p>
                    </div>
                </div>
            </div>

            <livewire:book-tracking-table />
        </main>
    </div>

    @livewireScripts
</body>

</html>
