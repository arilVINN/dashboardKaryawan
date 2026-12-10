<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan & Informasi - PT Silindo</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">

    @include('component_kadiv.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">

        {{-- TOPBAR --}}
        @include('component.topbar')

        {{-- MAIN CONTENT --}}
        <main class="flex-1 overflow-y-auto p-6 pt-6 pb-6 sm:p-8 sm:pt-6">
            @include('component.breadcrumbs', [
                'parentText' => 'Dashboard',
                'parentUrl' => url('/kadiv/dashboard'),
                'currentPage' => 'Pesan & Informasi',
                'inline' => true,
            ])
            @if (session('success'))
                <div role="status" class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            <div x-data="{ tab: 'pesan' }" @pesan-aktif.window="tab = 'pesan'">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    {{-- Segmented control: Pesan / Status Booking --}}
                    <div class="inline-flex items-center rounded-lg border border-[#E2E8EC] bg-[#F1F5F9] p-1"
                        role="tablist" aria-label="Tampilan pesan">
                        <button type="button" role="tab" @click="tab = 'pesan'"
                            :aria-selected="tab === 'pesan' ? 'true' : 'false'"
                            :class="tab === 'pesan' ? 'bg-white text-[#0B4A66] shadow-sm' : 'text-[#475569] hover:text-[#172B36]'"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md px-3 text-[13px] font-medium transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                            Pesan
                        </button>
                        <button type="button" role="tab" @click="tab = 'booking'"
                            :aria-selected="tab === 'booking' ? 'true' : 'false'"
                            :class="tab === 'booking' ? 'bg-white text-[#0B4A66] shadow-sm' : 'text-[#475569] hover:text-[#172B36]'"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md px-3 text-[13px] font-medium transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                            Status Booking
                        </button>
                    </div>

                    {{-- Page actions --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="Livewire.dispatch('open-compose-message')" @click="tab = 'pesan'"
                            class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg bg-[#0097B2] px-4 text-sm font-medium text-white transition hover:bg-[#008199]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            Pesan baru
                        </button>

                        <button type="button" data-modal-open="modalBooking"
                            class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg bg-[#149463] px-4 text-sm font-medium text-white transition hover:bg-[#0f5878]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
                            </svg>
                            Booking
                        </button>
                    </div>
                </div>

                <div x-show="tab === 'pesan'" x-cloak role="tabpanel">
                    <livewire:pesan.conversation-workspace mode="kadiv" :message-id="$activeMessageId ?? null" />
                </div>

                <div x-show="tab === 'booking'" x-cloak role="tabpanel">
                    <x-request-status-tables :booking-status="$bookingStatus" flush />
                </div>
            </div>

            @include('components.modalBooking')

        </main>

    </div>
</body>

</html>
