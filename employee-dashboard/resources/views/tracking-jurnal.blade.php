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
    <title>Data Publish Jurnal - PT Silindo</title>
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
                    'currentPage' => 'Data Publish Jurnal',
                    'inline' => true,
                ])
                <div class="flex items-center gap-3 mt-1">
                    <span class="w-9 h-9 rounded-xl bg-[#E3F1F7] text-[#146C94] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">Data Publish Jurnal</h1>
                        <p class="text-xs text-slate-500">Pemantauan naskah publikasi jurnal Non-Meira &amp; Meira Divisi Publikasi Jurnal</p>
                    </div>
                </div>
            </div>

            <livewire:journal-tracking-table />
        </main>
    </div>

    @livewireScripts
</body>

</html>
