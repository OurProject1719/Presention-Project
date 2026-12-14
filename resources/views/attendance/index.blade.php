@extends('layouts.app')

@section('title', 'Absensi Karyawan')

@section('content')
<div class="max-w-md mx-auto min-h-screen bg-slate-50 pb-10 shadow-sm">
    <div class="bg-blue-600 text-white px-5 pt-6 pb-8 rounded-b-3xl shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-blue-100 uppercase tracking-wider">Sistem Absensi</p>
                <h1 class="text-lg font-bold mt-0.5">{{ $user->name }}</h1>
                <p class="text-xs text-blue-100">{{ $user->nip ?? '-' }} • {{ $user->position ?? 'Karyawan' }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="text-xs bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg font-medium transition cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>

        <div class="mt-5 bg-white/10 backdrop-blur-sm rounded-2xl p-3.5 flex items-center justify-between">
            <div>
                <p class="text-xs text-blue-100">{{ now()->translatedFormat('l, d F Y') }}</p>
                <p id="live-clock" class="text-2xl font-bold tracking-tight mt-0.5">--:--:--</p>
            </div>
            <div class="text-right text-xs text-blue-100">
                <p>Jam Masuk: <span class="font-semibold text-white">{{ substr($office->clock_in_time, 0, 5) }}</span></p>
                <p>Jam Pulang: <span class="font-semibold text-white">{{ substr($office->clock_out_time, 0, 5) }}</span></p>
            </div>
        </div>
    </div>

    <div class="px-4 -mt-4 space-y-4">
        @if (session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-700 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm text-red-600">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-slate-800">Status Kehadiran Hari Ini</h2>
                @if ($todayAttendance)
                    <span class="text-xs px-2.5 py-0.5 rounded-full font-medium {{ $todayAttendance->attendance_type === 'dinas_luar' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                        {{ $todayAttendance->attendance_type === 'dinas_luar' ? 'Dinas Luar' : 'WFO' }}
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                    <p class="text-xs text-slate-500">Jam Masuk</p>
                    <p class="text-base font-bold text-slate-800 mt-0.5">
                        {{ $todayAttendance?->clock_in_at ? $todayAttendance->clock_in_at->format('H:i') : '--:--' }}
                    </p>
                    @if ($todayAttendance)
                        <span class="inline-block mt-1 text-[11px] font-medium {{ $todayAttendance->status === 'terlambat' ? 'text-red-600' : 'text-emerald-600' }}">
                            {{ $todayAttendance->status === 'terlambat' ? 'Terlambat' : 'Tepat Waktu' }}
                        </span>
                    @endif
                </div>

                <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                    <p class="text-xs text-slate-500">Jam Pulang</p>
                    <p class="text-base font-bold text-slate-800 mt-0.5">
                        {{ $todayAttendance?->clock_out_at ? $todayAttendance->clock_out_at->format('H:i') : '--:--' }}
                    </p>
                    <span class="inline-block mt-1 text-[11px] text-slate-400">
                        {{ $todayAttendance?->clock_out_at ? 'Selesai' : 'Belum absen' }}
                    </span>
                </div>
            </div>
        </div>

        @if (!$todayAttendance || !$todayAttendance->clock_out_at)
            @php
                $isClockOut = (bool) $todayAttendance;
                $formAction = $isClockOut ? route('absensi.clockOut') : route('absensi.clockIn');
            @endphp

            <form method="POST" action="{{ $formAction }}" id="attendance-form"
                class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 space-y-4">
                @csrf
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                <input type="hidden" name="photo" id="photo">

                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800">
                        {{ $isClockOut ? 'Form Absen Pulang' : 'Form Absen Masuk' }}
                    </h2>
                    <span class="text-xs text-slate-400">GPS & Selfie Wajib</span>
                </div>

                @if (!$isClockOut)
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-2">Mode Kehadiran</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="attendance_type" value="wfo" class="peer sr-only"
                                    {{ old('attendance_type', 'wfo') === 'wfo' ? 'checked' : '' }}>
                                <div class="p-3 rounded-xl border border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50/70 transition">
                                    <p class="text-sm font-semibold text-slate-800">WFO (Kantor)</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Maks. {{ $office->radius_meters }}m dari kantor</p>
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="attendance_type" value="dinas_luar" class="peer sr-only"
                                    {{ old('attendance_type') === 'dinas_luar' ? 'checked' : '' }}>
                                <div class="p-3 rounded-xl border border-slate-200 peer-checked:border-amber-500 peer-checked:bg-amber-50/70 transition">
                                    <p class="text-sm font-semibold text-slate-800">Dinas Luar</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Bebas radius + catatan</p>
                                </div>
                            </label>
                        </div>
                    </div>
                @endif

                <div id="notes-wrapper" class="{{ (!$isClockOut && old('attendance_type', 'wfo') === 'wfo') || ($isClockOut && $todayAttendance->attendance_type === 'wfo') ? 'hidden' : '' }}">
                    <label for="notes" class="block text-xs font-medium text-slate-700 mb-1">
                        Keterangan / Lokasi Dinas {{ !$isClockOut ? '(Wajib)' : '(Opsional)' }}
                    </label>
                    <textarea id="notes" name="notes" rows="2"
                        placeholder="Contoh: Meeting klien di PT Maju Jaya, Jakarta Selatan"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">{{ old('notes') }}</textarea>
                </div>

                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/80">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-700">Lokasi GPS Anda</span>
                        <button type="button" id="refresh-gps"
                            class="text-xs text-blue-600 hover:underline font-medium cursor-pointer">
                            Perbarui GPS
                        </button>
                    </div>
                    <p id="gps-status" class="text-xs text-slate-500 mt-1">Mendeteksi koordinat lokasi...</p>
                    <p id="distance-info" class="text-xs font-medium mt-1 hidden"></p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-medium text-slate-700">Foto Selfie Langsung</span>
                        <span id="camera-status" class="text-[11px] text-slate-400">Menyalakan kamera...</span>
                    </div>

                    <div class="relative w-full aspect-[4/3] bg-slate-900 rounded-xl overflow-hidden">
                        <video id="camera-preview" autoplay playsinline class="w-full h-full object-cover -scale-x-100"></video>
                        <canvas id="photo-canvas" class="w-full h-full object-cover hidden"></canvas>
                    </div>

                    <div class="mt-2.5 flex gap-2">
                        <button type="button" id="capture-btn"
                            class="flex-1 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold py-2.5 rounded-xl transition cursor-pointer">
                            Ambil Foto Selfie
                        </button>
                        <button type="button" id="retake-btn"
                            class="hidden flex-1 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-semibold py-2.5 rounded-xl transition cursor-pointer">
                            Foto Ulang
                        </button>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" id="submit-btn" disabled
                        class="w-full py-3 rounded-xl font-semibold text-sm text-white transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer {{ $isClockOut ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-600 hover:bg-blue-700' }}">
                        {{ $isClockOut ? 'Kirim Absen Pulang' : 'Kirim Absen Masuk' }}
                    </button>
                    <p id="submit-hint" class="text-center text-[11px] text-slate-400 mt-1.5">
                        Lengkapi deteksi GPS dan foto selfie untuk mengaktifkan tombol.
                    </p>
                </div>
            </form>
        @else
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-center">
                <p class="text-sm font-bold text-emerald-800">Absensi Hari Ini Sudah Lengkap</p>
                <p class="text-xs text-emerald-600 mt-1">Anda telah mencatat jam masuk dan jam pulang untuk hari ini.</p>
            </div>
        @endif

        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100">
            <h2 class="text-sm font-semibold text-slate-800 mb-3">Riwayat Kehadiran Terakhir</h2>
            @if ($histories->isEmpty())
                <p class="text-xs text-slate-400 text-center py-4">Belum ada riwayat absensi.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($histories as $item)
                        <div class="py-2.5 flex items-center justify-between text-xs">
                            <div>
                                <p class="font-semibold text-slate-800">{{ $item->date->translatedFormat('d M Y') }}</p>
                                <p class="text-slate-500 mt-0.5">
                                    {{ $item->attendance_type === 'dinas_luar' ? 'Dinas Luar' : 'WFO' }}
                                    • {{ $item->status === 'terlambat' ? 'Terlambat' : 'Tepat Waktu' }}
                                </p>
                            </div>
                            <div class="text-right font-medium text-slate-700">
                                <p>Masuk: {{ $item->clock_in_at?->format('H:i') ?? '--:--' }}</p>
                                <p class="text-slate-400">Pulang: {{ $item->clock_out_at?->format('H:i') ?? '--:--' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const clockEl = document.getElementById('live-clock');
    const updateClock = () => {
        const now = new Date();
        clockEl.textContent = now.toLocaleTimeString('id-ID', { hour12: false });
    };
    updateClock();
    setInterval(updateClock, 1000);

    const form = document.getElementById('attendance-form');
    if (!form) return;

    const officeLat = {{ $office->latitude }};
    const officeLng = {{ $office->longitude }};
    const maxRadius = {{ $office->radius_meters }};

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const photoInput = document.getElementById('photo');
    const gpsStatus = document.getElementById('gps-status');
    const distanceInfo = document.getElementById('distance-info');
    const submitBtn = document.getElementById('submit-btn');
    const submitHint = document.getElementById('submit-hint');
    const notesWrapper = document.getElementById('notes-wrapper');

    document.querySelectorAll('input[name="attendance_type"]').forEach((radio) => {
        radio.addEventListener('change', (e) => {
            if (e.target.value === 'dinas_luar') {
                notesWrapper.classList.remove('hidden');
            } else {
                notesWrapper.classList.add('hidden');
            }
        });
    });

    const checkReady = () => {
        const ready = latInput.value !== '' && lngInput.value !== '' && photoInput.value !== '';
        submitBtn.disabled = !ready;
        submitHint.textContent = ready
            ? 'GPS dan selfie siap. Silakan kirim absensi.'
            : 'Lengkapi deteksi GPS dan foto selfie untuk mengaktifkan tombol.';
    };

    const calcDistance = (lat1, lon1, lat2, lon2) => {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLon / 2) ** 2;
        return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    };

    const detectGPS = () => {
        gpsStatus.textContent = 'Mencari titik GPS akurat...';
        if (!navigator.geolocation) {
            gpsStatus.textContent = 'Browser tidak mendukung GPS.';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude.toFixed(8);
                const lng = pos.coords.longitude.toFixed(8);
                latInput.value = lat;
                lngInput.value = lng;

                const dist = calcDistance(parseFloat(lat), parseFloat(lng), officeLat, officeLng);
                gpsStatus.textContent = `Koordinat: ${lat}, ${lng}`;
                distanceInfo.classList.remove('hidden');

                if (dist <= maxRadius) {
                    distanceInfo.className = 'text-xs font-medium mt-1 text-emerald-600';
                    distanceInfo.textContent = `Jarak ke kantor: ${dist} meter (Di dalam radius WFO)`;
                } else {
                    distanceInfo.className = 'text-xs font-medium mt-1 text-amber-600';
                    distanceInfo.textContent = `Jarak ke kantor: ${dist} meter (Di luar radius kantor — gunakan mode Dinas Luar)`;
                }

                checkReady();
            },
            (err) => {
                gpsStatus.textContent = 'Gagal mengakses GPS. Pastikan izin lokasi di browser diaktifkan.';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    };

    detectGPS();
    document.getElementById('refresh-gps').addEventListener('click', detectGPS);

    const video = document.getElementById('camera-preview');
    const canvas = document.getElementById('photo-canvas');
    const captureBtn = document.getElementById('capture-btn');
    const retakeBtn = document.getElementById('retake-btn');
    const cameraStatus = document.getElementById('camera-status');

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
            .then((stream) => {
                video.srcObject = stream;
                cameraStatus.textContent = 'Kamera aktif';
            })
            .catch(() => {
                cameraStatus.textContent = 'Izin kamera ditolak/tidak tersedia';
            });
    }

    captureBtn.addEventListener('click', () => {
        if (!video.videoWidth) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;

        const ctx = canvas.getContext('2d');
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        photoInput.value = canvas.toDataURL('image/jpeg', 0.85);

        video.classList.add('hidden');
        canvas.classList.remove('hidden');
        captureBtn.classList.add('hidden');
        retakeBtn.classList.remove('hidden');
        cameraStatus.textContent = 'Foto tersimpan';
        checkReady();
    });

    retakeBtn.addEventListener('click', () => {
        photoInput.value = '';
        canvas.classList.add('hidden');
        video.classList.remove('hidden');
        retakeBtn.classList.add('hidden');
        captureBtn.classList.remove('hidden');
        cameraStatus.textContent = 'Kamera aktif';
        checkReady();
    });
});
</script>
@endpush