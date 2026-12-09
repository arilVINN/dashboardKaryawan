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
    <section class="mb-6 rounded-xl border border-[#E2E8EC] bg-white p-4" aria-label="Absensi hari ini">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-medium text-slate-800">Absensi Hari Ini</h2>
                <p class="mt-0.5 text-xs text-slate-400">
                    {{ now()->translatedFormat('l, d M Y') }} · <span id="absensiClock">{{ now()->format('H:i:s') }}</span>
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('staff.kehadiran.index') }}" class="text-xs font-medium text-[#146C94] hover:underline">Lihat rekap</a>
                @if ($widgetToday)
                    <x-status-badge :status="$widgetToday->status" :palette="\App\Support\StatusPalette::attendance($widgetToday->status)" :label="\App\Support\StatusPalette::attendance($widgetToday->status)['label'] ?? $widgetToday->status" :dot="true" />
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-3 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="mt-3 text-sm text-slate-600">
            @if ($widgetHasOut)
                Sudah pulang pukul <span class="font-semibold text-slate-800">{{ substr($widgetToday->clock_out, 0, 5) }}</span>
                @if ($widgetHasIn)
                    <span class="text-slate-400">(masuk {{ substr($widgetToday->clock_in, 0, 5) }})</span>
                @endif
            @elseif ($widgetHasIn)
                Sudah masuk pukul <span class="font-semibold text-slate-800">{{ substr($widgetToday->clock_in, 0, 5) }}</span>
                @if ($widgetToday->status === 'terlambat')
                    <span class="text-amber-600">· tercatat terlambat{{ $widgetToday->late_minutes ? ' '.$widgetToday->late_minutes.' menit' : '' }}</span>
                @endif
            @else
                Belum absen hari ini.
                @if ($widgetLateNow)
                    <span class="font-medium text-amber-600">Check-in sekarang akan tercatat Terlambat (setelah {{ config('attendance.late_after') }}).</span>
                @endif
            @endif
        </div>

        <p id="absensiGeoError" class="mt-3 hidden rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">Lokasi wajib untuk absen. Aktifkan lokasi perangkat lalu coba lagi.</p>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('staff.kehadiran.masuk') }}" class="js-geo-form">
                @csrf
                <input type="hidden" name="latitude" class="js-geo-lat" />
                <input type="hidden" name="longitude" class="js-geo-lng" />
                <input type="hidden" name="accuracy_m" class="js-geo-acc" />
                <button type="submit" @disabled($widgetHasIn)
                    class="rounded-lg bg-[#146C94] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0F5A7A] disabled:cursor-not-allowed disabled:bg-slate-300">
                    Masuk
                </button>
            </form>
            <form method="POST" action="{{ route('staff.kehadiran.pulang') }}" class="js-geo-form">
                @csrf
                <input type="hidden" name="latitude" class="js-geo-lat" />
                <input type="hidden" name="longitude" class="js-geo-lng" />
                <input type="hidden" name="accuracy_m" class="js-geo-acc" />
                <button type="submit" @disabled(! $widgetHasIn || $widgetHasOut)
                    class="rounded-lg border border-[#D5DEE3] bg-white px-5 py-2.5 text-sm font-semibold text-[#146C94] transition hover:bg-[#F1F5F9] disabled:cursor-not-allowed disabled:text-slate-300">
                    Pulang
                </button>
            </form>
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
                        if (form.dataset.geoDone || !navigator.geolocation) return;
                        event.preventDefault();
                        var finish = function (pos) {
                            if (!pos) {
                                var err = document.getElementById('absensiGeoError');
                                if (err) err.classList.remove('hidden');
                                return;
                            }
                            var lat = form.querySelector('.js-geo-lat');
                            var lng = form.querySelector('.js-geo-lng');
                            var acc = form.querySelector('.js-geo-acc');
                            if (lat) lat.value = pos.coords.latitude;
                            if (lng) lng.value = pos.coords.longitude;
                            if (acc) acc.value = Math.round(pos.coords.accuracy || 0);
                            form.dataset.geoDone = '1';
                            form.submit();
                        };
                        navigator.geolocation.getCurrentPosition(finish, function () { finish(null); }, { timeout: 3000, maximumAge: 60000 });
                    });
                });
            })();
        </script>
    </section>
@endif
