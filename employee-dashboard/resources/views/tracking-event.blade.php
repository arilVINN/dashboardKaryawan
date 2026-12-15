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
    <title>Tracking Event - PT Silindo</title>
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
                    'currentPage' => 'Tracking Event',
                    'inline' => true,
                ])
                <div class="flex items-center gap-3 mt-1">
                    <span class="w-9 h-9 rounded-xl bg-sky-50 text-[#0B6E99] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">Tracking Event</h1>
                        <p class="text-xs text-slate-500">Pemantauan pelaksanaan event, estimasi revenue, pengeluaran &amp; net profit Divisi Academic Event</p>
                    </div>
                </div>
            </div>

            <livewire:event-tracking-table />
        </main>
    </div>

    @livewireScripts
</body>

</html>
