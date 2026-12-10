@php
    $widgetKaryawan = auth()->user()?->karyawan;
    $widgetToday = $widgetKaryawan
        ? \App\Models\Attendance::query()
            ->where('karyawan_id_karyawan', $widgetKaryawan->id_karyawan)
            ->whereDate('date', now()->toDateString())
            ->first()
        : null;
    $widgetHasIn = (bool) ($widgetToday?->clock_in);
    $widgetHasOut = (bool) ($widgetToday?->clock_out);
    $widgetLateNow = now()->format('H:i') > config('attendance.late_after', '07:45');
@endphp

@if ($widgetKaryawan)
    <section class="relative mb-6 overflow-hidden rounded-2xl bg-gradient-to-r from-[#044564] to-[#19A7CE] p-6 text-white shadow-sm sm:p-8" aria-label="Absensi hari ini">
        <svg class="pointer-events-none absolute -right-6 -top-6 h-44 w-44 text-white/10" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>

        <div class="relative flex flex-wrap items-center justify-between gap-6">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-white/70">Absensi Hari Ini</p>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <span id="absensiClock" class="text-4xl font-bold leading-none tabular-nums sm:text-5xl">{{ now()->format('H:i:s') }}</span>
                    @if ($widgetToday)
                        <x-status-badge :status="$widgetToday->status" :palette="\App\Support\StatusPalette::attendance($widgetToday->status)" :label="\App\Support\StatusPalette::attendance($widgetToday->status)['label'] ?? $widgetToday->status" :dot="true" />
                    @endif
                </div>
                <p class="mt-2 text-sm text-white/85">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>

                <p class="mt-3 text-base">
                    @if ($widgetHasOut)
                        Sudah pulang pukul <span class="font-bold">{{ substr($widgetToday->clock_out, 0, 5) }}</span>
                        @if ($widgetHasIn)
                            <span class="text-white/70">(masuk {{ substr($widgetToday->clock_in, 0, 5) }})</span>
                        @endif
                    @elseif ($widgetHasIn)
                        Sudah masuk pukul <span class="font-bold">{{ substr($widgetToday->clock_in, 0, 5) }}</span>
                        @if ($widgetToday->status === 'terlambat')
                            <span class="font-semibold text-amber-200">· tercatat terlambat{{ $widgetToday->late_minutes ? ' '.$widgetToday->late_minutes.' menit' : '' }}</span>
                        @endif
                    @else
                        Belum absen hari ini.
                        @if ($widgetLateNow)
                            <span class="mt-1 block w-fit rounded-md bg-white/15 px-2 py-0.5 text-sm font-medium text-amber-100">Check-in sekarang akan tercatat Terlambat (setelah {{ config('attendance.late_after') }}).</span>
                        @endif
                    @endif
                </p>
            </div>

            <div class="flex w-full min-w-[11rem] flex-col gap-2 sm:w-auto">
                <form method="POST" action="{{ route('staff.kehadiran.masuk') }}" class="js-geo-form">
                    @csrf
                    <input type="hidden" name="latitude" class="js-geo-lat" />
                    <input type="hidden" name="longitude" class="js-geo-lng" />
                    <input type="hidden" name="accuracy_m" class="js-geo-acc" />
                    <button type="submit" @disabled($widgetHasIn)
                        class="w-full rounded-xl bg-white px-8 py-3.5 text-base font-bold text-[#044564] shadow-sm transition hover:bg-[#EAF4F8] disabled:cursor-not-allowed disabled:bg-white/25 disabled:text-white/60 disabled:shadow-none">
                        Masuk
                    </button>
                </form>
                <form method="POST" action="{{ route('staff.kehadiran.pulang') }}" class="js-geo-form">
                    @csrf
                    <input type="hidden" name="latitude" class="js-geo-lat" />
                    <input type="hidden" name="longitude" class="js-geo-lng" />
                    <input type="hidden" name="accuracy_m" class="js-geo-acc" />
                    <button type="submit" @disabled(! $widgetHasIn || $widgetHasOut)
                        class="w-full rounded-xl border border-white/60 bg-white/10 px-8 py-3.5 text-base font-semibold text-white transition hover:bg-white/20 disabled:cursor-not-allowed disabled:border-white/20 disabled:text-white/40">
                        Pulang
                    </button>
                </form>
                <a href="{{ route('staff.kehadiran.index') }}" class="text-center text-sm font-medium text-white/85 underline-offset-4 transition hover:text-white hover:underline">Lihat rekap</a>
            </div>
        </div>

        <div class="relative">
            @if (session('success'))
                <div class="mt-4 rounded-lg bg-white px-4 py-2.5 text-sm font-medium text-emerald-700 shadow-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mt-4 rounded-lg bg-white px-4 py-2.5 text-sm font-medium text-red-700 shadow-sm">{{ session('error') }}</div>
            @endif
            <p id="absensiGeoError" class="mt-4 hidden rounded-lg bg-white px-4 py-2.5 text-sm font-medium text-amber-700 shadow-sm">Lokasi tidak terdeteksi — absen tetap dicatat dan ditandai "Tanpa lokasi" untuk HRD.</p>
        </div>

        <script>
            (function () {
                var clock = document.getElementById('absensiClock');
                if (clock) {
                    setInterval(function () {
                        clock.textContent = new Date().toLocaleTimeString('id-ID', { hour12: false });
                    }, 1000);
                }

                document.querySelectorAll('.js-geo-form').forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (form.dataset.geoDone) return;

                        // Geolocation may be unavailable (permission denied,
                        // insecure context) or slow; the punch must still go
                        // through, so fall back after a short notice.
                        if (!navigator.geolocation || !window.isSecureContext) {
                            event.preventDefault();
                            finish(form, null);
                            return;
                        }

                        event.preventDefault();

                        var done = false;
                        var fallback = function (pos) {
                            if (done) return;
                            done = true;
                            finish(form, pos);
                        };

                        // Long enough to allow the browser permission prompt to
                        // be answered; the old 3s timeout always expired first.
                        navigator.geolocation.getCurrentPosition(fallback, function () { fallback(null); }, {
                            enableHighAccuracy: false,
                            timeout: 15000,
                            maximumAge: 30000,
                        });

                        // Hard stop so a hung GPS never blocks the punch.
                        setTimeout(function () { fallback(null); }, 16000);
                    });
                });

                function finish(form, pos) {
                    if (pos && pos.coords) {
                        var lat = form.querySelector('.js-geo-lat');
                        var lng = form.querySelector('.js-geo-lng');
                        var acc = form.querySelector('.js-geo-acc');
                        if (lat) lat.value = pos.coords.latitude;
                        if (lng) lng.value = pos.coords.longitude;
                        if (acc) acc.value = Math.round(pos.coords.accuracy || 0);
                    } else {
                        var err = document.getElementById('absensiGeoError');
                        if (err) err.classList.remove('hidden');
                    }
                    form.dataset.geoDone = '1';

                    if (pos) {
                        form.submit();
                    } else {
                        // Show the notice briefly, then record the punch.
                        setTimeout(function () { form.submit(); }, 1200);
                    }
                }
            })();
        </script>
    </section>
@endif
