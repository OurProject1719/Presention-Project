@extends('layouts.app')

@section('title', 'Absensi Karyawan - PT Rakit Teknologi Sembada')

@php
    $user = Auth::user();
    $officeData = $office ?? $officeSetting ?? \App\Models\OfficeSetting::first();
    $todayLog = $todayAttendance ?? $attendance ?? \App\Models\Attendance::where('user_id', $user->id)->whereDate('date', today())->first();
    $historyLogs = $histories ?? $recentAttendances ?? $attendances ?? \App\Models\Attendance::where('user_id', $user->id)->orderByDesc('date')->limit(7)->get();

    $officeLat = $officeData->latitude ?? $officeData->lat ?? -7.747033;
    $officeLng = $officeData->longitude ?? $officeData->lng ?? 110.422481;
    $officeRadius = (int) ($officeData->radius_meters ?? $officeData->radius ?? $officeData->max_distance ?? 100);
    $officeName = $officeData->office_name ?? 'Kantor Pusat';
    $workStart = isset($officeData->work_start_time) ? \Carbon\Carbon::parse($officeData->work_start_time)->format('H:i') : '08:00';
    $workEnd = isset($officeData->work_end_time) ? \Carbon\Carbon::parse($officeData->work_end_time)->format('H:i') : '17:00';

    $isClockedIn = $todayLog && $todayLog->clock_in_at;
    $isClockedOut = $todayLog && $todayLog->clock_out_at;

    // Deteksi otomatis rute absensi yang terdaftar di routes/web.php
    $candidateNames = ($isClockedIn && !$isClockedOut)
        ? ['absensi.clock-out', 'absensi.clockOut', 'absensi.pulang', 'attendance.clock-out', 'attendance.clockOut', 'attendance.pulang', 'absensi.store', 'attendance.store']
        : ['absensi.clock-in', 'absensi.clockIn', 'absensi.masuk', 'attendance.clock-in', 'attendance.clockIn', 'attendance.masuk', 'absensi.store', 'attendance.store'];

    $formAction = null;
    foreach ($candidateNames as $routeName) {
        if (\Illuminate\Support\Facades\Route::has($routeName)) {
            $formAction = route($routeName);
            break;
        }
    }

    if (!$formAction) {
        $postRoutes = \Illuminate\Support\Facades\Route::getRoutes()->getRoutesByMethod()['POST'] ?? [];
        foreach ($postRoutes as $uri => $routeObj) {
            if (str_contains($uri, 'absensi') || str_contains($uri, 'attendance')) {
                if ($isClockedIn && !$isClockedOut && (str_contains($uri, 'out') || str_contains($uri, 'pulang'))) {
                    $formAction = url($uri);
                    break;
                }
                if (!$isClockedIn && !str_contains($uri, 'out') && !str_contains($uri, 'pulang')) {
                    $formAction = url($uri);
                    break;
                }
            }
        }
    }

    $formAction = $formAction ?? url('/absensi');
    $myLeaves = \App\Models\LeaveRequest::where('user_id', $user->id)
    ->orderByDesc('created_at')
    ->limit(5)
    ->get();
@endphp

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-5 sm:py-7 pb-12">
    <div class="max-w-5xl mx-auto space-y-5">

        {{-- Header Kartu Korporat Putih (Tanpa Navbar Terpisah) --}}
        <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-rakit-blue via-rakit-blue-bright to-rakit-green"></div>

            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                {{-- Kiri: Logo & Identitas Karyawan --}}
                <div class="flex items-start sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <x-company-logo class="w-9 h-10" />
                        <div>
                            <p class="text-xs font-bold text-rakit-blue tracking-tight">
                                PT Rakit Teknologi Sembada
                            </p>
                            <h1 class="text-base sm:text-lg font-bold text-rakit-navy leading-snug">
                                {{ $user->name }}
                            </h1>
                            <p class="text-xs text-slate-500">
                                {{ $user->nip ?? '-' }} • {{ $user->position ?? 'Karyawan' }}
                            </p>
                        </div>
                    </div>

                    {{-- Tombol Keluar khusus tampilan mobile --}}
                    <form method="POST" action="{{ route('logout') }}" class="sm:hidden">
                        @csrf
                        <button type="submit"
                            class="px-2.5 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold transition cursor-pointer">
                            Keluar
                        </button>
                        <button type="button" onclick="openPasswordModal()"
    class="px-3 py-1.5 sm:py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold transition cursor-pointer">
    Ganti Password
</button>
                    </form>
                </div>

                {{-- Kanan: Jam Digital, Info Shift & Tombol Keluar Desktop --}}
                <div class="flex items-center justify-between sm:justify-end gap-4 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                    <div class="sm:text-right">
                        <div class="flex items-center sm:justify-end gap-2">
                            <span id="live-clock" class="text-lg sm:text-xl font-extrabold text-rakit-blue tabular-nums tracking-tight">
                                {{ now()->format('H:i:s') }}
                            </span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-rakit-green-soft text-rakit-green-dark">
                                {{ $workStart }} – {{ $workEnd }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ now()->translatedFormat('l, d F Y') }} &bull; {{ $officeName }} ({{ $officeRadius }} m)
                        </p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                        @csrf
                        <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold transition cursor-pointer">
                            Keluar
                        </button>
                        <button type="button" onclick="openPasswordModal()"
    class="px-3 py-1.5 sm:py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-semibold transition cursor-pointer">
    Ganti Password
</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Notifikasi Sukses / Error --}}
        @if (session('success'))
            <div class="p-3.5 rounded-xl bg-rakit-green-soft border border-emerald-200 text-xs sm:text-sm text-rakit-green-dark font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm text-red-600 font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-600">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Grid Utama: 2 Kolom di Desktop, 1 Kolom di Ponsel --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            {{-- KOLOM KIRI (7 Kolom): Form Absensi Kamera & GPS --}}
            <div class="lg:col-span-7">
                @if (!$isClockedOut)
                    <form id="attendance-form" method="POST" action="{{ $formAction }}" enctype="multipart/form-data"
                        class="bg-white rounded-2xl p-4 sm:p-6 shadow-xs border border-slate-200/80 space-y-4">
                        @csrf

                        <input type="hidden" name="latitude" id="input-lat">
                        <input type="hidden" name="longitude" id="input-lng">
                        <input type="hidden" name="accuracy" id="input-accuracy">
                        <input type="hidden" name="photo" id="input-photo">
                        <input type="hidden" name="image" id="input-image">

                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-rakit-navy">
                                    {{ !$isClockedIn ? 'Formulir Absen Masuk' : 'Formulir Absen Pulang' }}
                                </h2>
                                <p class="text-xs text-slate-500">Verifikasi lokasi GPS dan bukti foto selfie</p>
                            </div>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ !$isClockedIn ? 'bg-rakit-green-soft text-rakit-green-dark' : 'bg-rakit-blue-soft text-rakit-blue' }}">
                                {{ !$isClockedIn ? 'Sesi Masuk' : 'Sesi Pulang' }}
                            </span>
                        </div>

                        {{-- Pilih Mode Kehadiran (Hanya saat Absen Masuk) --}}
                        @if (!$isClockedIn)
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">Mode Kehadiran</label>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="attendance_type" value="wfo" class="peer sr-only" checked onchange="handleModeChange()">
                                        <div class="rounded-xl border-2 border-slate-200 p-3 text-center transition peer-checked:border-rakit-blue peer-checked:bg-rakit-blue-soft peer-checked:text-rakit-blue">
                                            <p class="text-xs sm:text-sm font-bold">WFO (Kantor)</p>
                                            <p class="text-[11px] text-slate-500 mt-0.5">Maks. {{ $officeRadius }} m dari kantor</p>
                                        </div>
                                    </label>

                                    <label class="cursor-pointer">
                                        <input type="radio" name="attendance_type" value="dinas_luar" class="peer sr-only" onchange="handleModeChange()">
                                        <div class="rounded-xl border-2 border-slate-200 p-3 text-center transition peer-checked:border-rakit-blue peer-checked:bg-rakit-blue-soft peer-checked:text-rakit-blue">
                                            <p class="text-xs sm:text-sm font-bold">Dinas Luar</p>
                                            <p class="text-[11px] text-slate-500 mt-0.5">Kunjungan / luar kantor</p>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Catatan Dinas Luar --}}
                            <div id="notes-wrapper" class="hidden">
                                <label for="notes" class="block text-xs font-bold text-slate-700 mb-1">
                                    Keterangan / Lokasi Dinas Luar <span class="text-red-500">*</span>
                                </label>
                                <textarea id="notes" name="notes" rows="2"
                                    placeholder="Contoh: Meeting implementasi sistem di kantor klien"
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">{{ old('notes') }}</textarea>
                            </div>
                        @else
                            <input type="hidden" name="attendance_type" value="{{ $todayLog->attendance_type ?? 'wfo' }}">
                        @endif

                        {{-- Status Lokasi GPS --}}
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-700">Status Lokasi GPS</span>
                                <button type="button" onclick="detectLocation()"
                                    class="text-xs font-semibold text-rakit-blue hover:underline cursor-pointer">
                                    Perbarui Lokasi ↻
                                </button>
                            </div>

                            <div class="text-xs text-slate-600 flex items-center gap-2">
                                <span id="gps-dot" class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse shrink-0"></span>
                                <span id="gps-message">Mendeteksi koordinat GPS Anda...</span>
                            </div>

                            <p id="gps-coords" class="text-[11px] text-slate-400 tabular-nums hidden"></p>
                        </div>

                        {{-- Kamera Selfie --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-700">Bukti Foto Selfie</span>
                                <span id="camera-badge" class="text-[11px] text-slate-400">Menyiapkan kamera...</span>
                            </div>

                            <div class="relative rounded-2xl overflow-hidden bg-slate-900 aspect-[4/3] border border-slate-200">
                                <video id="camera-video" autoplay playsinline muted
                                    class="w-full h-full object-cover scale-x-[-1]"></video>
                                <img id="photo-preview" alt="Hasil Selfie"
                                    class="w-full h-full object-cover hidden">
                                <canvas id="camera-canvas" class="hidden"></canvas>
                            </div>

                            <div class="flex gap-2.5">
                                <button type="button" id="btn-capture" onclick="capturePhoto()"
                                    class="flex-1 bg-rakit-blue hover:bg-rakit-blue-dark text-white text-xs sm:text-sm font-semibold py-2.5 rounded-xl transition cursor-pointer">
                                    Ambil Foto Selfie
                                </button>
                                <button type="button" id="btn-retake" onclick="retakePhoto()"
                                    class="hidden flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold py-2.5 rounded-xl transition cursor-pointer">
                                    Ulangi Foto
                                </button>
                            </div>
                        </div>

                        {{-- Tombol Kirim Absensi --}}
                        <div class="pt-1">
                            @if (!$isClockedIn)
                                <button type="submit" id="btn-submit" disabled
                                    class="w-full bg-rakit-green hover:bg-rakit-green-dark disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold py-3 rounded-xl text-sm shadow-xs transition cursor-pointer">
                                    Konfirmasi Absen Masuk
                                </button>
                            @else
                                <button type="submit" id="btn-submit" disabled
                                    class="w-full bg-rakit-blue hover:bg-rakit-blue-dark disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold py-3 rounded-xl text-sm shadow-xs transition cursor-pointer">
                                    Konfirmasi Absen Pulang
                                </button>
                            @endif
                            <p id="submit-hint" class="text-[11px] text-center text-slate-400 mt-2">
                                Pastikan GPS aktif dan foto selfie sudah diambil sebelum mengirim.
                            </p>
                        </div>
                    </form>
                @else
                    <div class="bg-white rounded-2xl p-6 shadow-xs border border-slate-200/80 text-center space-y-2">
                        <div class="w-12 h-12 rounded-full bg-rakit-green-soft text-rakit-green-dark font-bold flex items-center justify-center mx-auto text-lg">
                            ✓
                        </div>
                        <h2 class="text-base font-bold text-rakit-navy">Absensi Hari Ini Selesai</h2>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                            Terima kasih, {{ $user->name }}. Catatan jam masuk dan jam pulang Anda hari ini sudah tersimpan lengkap.
                        </p>
                    </div>
                @endif
            </div>

            {{-- KOLOM KANAN (5 Kolom): Status Hari Ini & Riwayat Kehadiran --}}
            <div class="lg:col-span-5 space-y-5">

                {{-- Kartu Ringkasan Status Hari Ini --}}
                <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-xs border border-slate-200/80 space-y-3.5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-rakit-navy">Status Kehadiran Hari Ini</h2>
                        @if (!$isClockedIn)
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-700">
                                Belum Masuk
                            </span>
                        @elseif (!$isClockedOut)
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-rakit-blue-soft text-rakit-blue">
                                {{ $todayLog->attendance_type === 'dinas_luar' ? 'Dinas Luar' : 'WFO' }}
                            </span>
                        @else
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-rakit-green-soft text-rakit-green-dark">
                                Selesai
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-center">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                            <p class="text-[11px] text-slate-500">Jam Masuk</p>
                            <p class="text-base sm:text-lg font-bold text-rakit-navy mt-0.5 tabular-nums">
                                {{ $todayLog?->clock_in_at?->format('H:i:s') ?? '--:--:--' }}
                            </p>
                            @if ($isClockedIn)
                                <span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $todayLog->status === 'terlambat' ? 'bg-red-100 text-red-700' : 'bg-rakit-green-soft text-rakit-green-dark' }}">
                                    {{ $todayLog->status === 'terlambat' ? 'Terlambat' : 'Tepat Waktu' }}
                                </span>
                            @endif
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                            <p class="text-[11px] text-slate-500">Jam Pulang</p>
                            <p class="text-base sm:text-lg font-bold text-rakit-navy mt-0.5 tabular-nums">
                                {{ $todayLog?->clock_out_at?->format('H:i:s') ?? '--:--:--' }}
                            </p>
                            @if ($isClockedOut && $todayLog->clock_in_at)
                                @php
                                    $mins = (int) $todayLog->clock_in_at->diffInMinutes($todayLog->clock_out_at);
                                @endphp
                                <span class="inline-block mt-1 text-[10px] font-medium text-slate-500">
                                    Durasi: {{ intdiv($mins, 60) }}j {{ $mins % 60 }}m
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Kartu Riwayat Kehadiran Terakhir --}}
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                    <div class="px-4 sm:px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-rakit-navy">Riwayat Kehadiran Terakhir</h2>
                        <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-rakit-blue-soft text-rakit-blue">
                            {{ $historyLogs->count() }} hari
                        </span>
                    </div>

                    @if ($historyLogs->isEmpty())
                        <div class="p-6 text-center text-xs text-slate-400">
                            Belum ada riwayat absensi tercatat.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($historyLogs as $log)
                                <div class="p-3.5 sm:px-5 flex items-center justify-between gap-3 hover:bg-slate-50/70">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="text-xs font-bold text-rakit-navy">
                                                {{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }}
                                            </p>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $log->attendance_type === 'dinas_luar' ? 'bg-amber-100 text-amber-700' : 'bg-rakit-blue-soft text-rakit-blue' }}">
                                                {{ $log->attendance_type === 'dinas_luar' ? 'Dinas Luar' : 'WFO' }}
                                            </span>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $log->status === 'terlambat' ? 'bg-red-100 text-red-700' : 'bg-rakit-green-soft text-rakit-green-dark' }}">
                                                {{ $log->status === 'terlambat' ? 'Terlambat' : 'Tepat Waktu' }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 tabular-nums">
                                            Masuk: <strong class="text-slate-700">{{ $log->clock_in_at?->format('H:i') ?? '-' }}</strong>
                                            &bull;
                                            Pulang: <strong class="text-slate-700">{{ $log->clock_out_at?->format('H:i') ?? 'Belum pulang' }}</strong>
                                        </p>
                                    </div>

                                    @if ($log->clock_in_photo)
                                        <img src="{{ asset('storage/' . $log->clock_in_photo) }}" alt="Selfie"
                                            class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                {{-- Kartu Pengajuan Izin / Sakit / Cuti --}}
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                    <div class="px-4 sm:px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-rakit-navy">Izin, Sakit &amp; Cuti</h2>
                            <p class="text-[11px] text-slate-400">Ajukan ketidakhadiran &amp; pantau status</p>
                        </div>
                        <button type="button" onclick="document.getElementById('leave-form-box').classList.toggle('hidden')"
                            class="px-3 py-1.5 rounded-lg bg-rakit-blue hover:bg-rakit-blue-dark text-white text-xs font-semibold transition cursor-pointer">
                            + Ajukan
                        </button>
                    </div>

                    {{-- Form Pengajuan (Tersembunyi sampai tombol + Ajukan diklik) --}}
                    <form id="leave-form-box" method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data"
                        class="hidden p-4 sm:p-5 bg-slate-50/80 border-b border-slate-200/80 space-y-3">
                        @csrf

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Pengajuan</label>
                            <select name="type" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                                <option value="izin">Izin Keperluan Pribadi / Keluarga</option>
                                <option value="sakit">Sakit</option>
                                <option value="cuti">Cuti Tahunan / Khusus</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                                <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-rakit-blue focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                                <input type="date" name="end_date" value="{{ date('Y-m-d') }}" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-rakit-blue focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan / Keterangan <span class="text-red-500">*</span></label>
                            <textarea name="reason" rows="2" required
                                placeholder="Tuliskan alasan pengajuan izin, sakit, atau cuti..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-rakit-blue focus:outline-none"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Lampiran Bukti (Opsional, maks. 2MB)</label>
                            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf"
                                class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-rakit-blue-soft file:text-rakit-blue hover:file:bg-blue-100">
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <button type="submit"
                                class="flex-1 bg-rakit-green hover:bg-rakit-green-dark text-white font-bold py-2 rounded-xl text-xs transition cursor-pointer">
                                Kirim Pengajuan
                            </button>
                            <button type="button" onclick="document.getElementById('leave-form-box').classList.add('hidden')"
                                class="px-3 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                Batal
                            </button>
                        </div>
                    </form>

                    {{-- Daftar Status Pengajuan Karyawan --}}
                    @if ($myLeaves->isEmpty())
                        <div class="p-4 text-center text-xs text-slate-400">
                            Belum ada riwayat pengajuan izin/cuti.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($myLeaves as $leave)
                                <div class="p-3.5 sm:px-5 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-rakit-navy">
                                            {{ $leave->type_label }} ({{ $leave->total_days }} hari)
                                        </span>
                                        @if ($leave->status === 'pending')
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">
                                                Menunggu Persetujuan
                                            </span>
                                        @elseif ($leave->status === 'approved')
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-rakit-green-soft text-rakit-green-dark">
                                                Disetujui
                                            </span>
                                        @else
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-red-100 text-red-700">
                                                Ditolak
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-[11px] text-slate-500">
                                        {{ $leave->start_date->translatedFormat('d M Y') }}
                                        @if (!$leave->start_date->equalTo($leave->end_date))
                                            – {{ $leave->end_date->translatedFormat('d M Y') }}
                                        @endif
                                    </p>
                                    <p class="text-[11px] text-slate-600 line-clamp-2">{{ $leave->reason }}</p>

                                    @if ($leave->admin_note)
                                        <p class="text-[11px] text-slate-500 italic bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100">
                                            Catatan Admin: {{ $leave->admin_note }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>
        </div>

    </div>
</div>
<x-change-password-modal />
@endsection

@push('scripts')
<script>
// 1. Jam Digital Live
setInterval(() => {
    const clockEl = document.getElementById('live-clock');
    if (clockEl) {
        const now = new Date();
        clockEl.textContent = now.toTimeString().split(' ')[0];
    }
}, 1000);

// 2. State Validasi GPS & Kamera
const OFFICE_LAT = {{ (float) $officeLat }};
const OFFICE_LNG = {{ (float) $officeLng }};
const MAX_RADIUS = {{ (int) $officeRadius }};
const IS_CLOCKED_IN = {{ $isClockedIn ? 'true' : 'false' }};
const LOCKED_MODE = @json($todayLog->attendance_type ?? 'wfo');

let gpsReady = false;
let withinRadius = false;
let currentDistance = null;
let photoReady = false;
let mediaStream = null;

function getSelectedMode() {
    if (IS_CLOCKED_IN) return LOCKED_MODE;
    const checked = document.querySelector('input[name="attendance_type"]:checked');
    return checked ? checked.value : 'wfo';
}

function handleModeChange() {
    const mode = getSelectedMode();
    const notesWrapper = document.getElementById('notes-wrapper');
    const notesInput = document.getElementById('notes');

    if (notesWrapper && notesInput) {
        if (mode === 'dinas_luar') {
            notesWrapper.classList.remove('hidden');
            notesInput.required = true;
        } else {
            notesWrapper.classList.add('hidden');
            notesInput.required = false;
        }
    }

    updateGpsUI();
    validateSubmitState();
}

// Rumus Haversine (meter)
function calculateDistanceMeters(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = (deg) => deg * Math.PI / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return Math.round(R * c);
}

function updateGpsUI() {
    if (!gpsReady || currentDistance === null) return;

    const mode = getSelectedMode();
    const dot = document.getElementById('gps-dot');
    const msg = document.getElementById('gps-message');

    withinRadius = currentDistance <= MAX_RADIUS;

    if (withinRadius) {
        dot.className = 'w-2.5 h-2.5 rounded-full bg-rakit-green shrink-0';
        msg.className = 'text-xs font-semibold text-rakit-green-dark';
        msg.textContent = `Lokasi valid (${currentDistance} m dari kantor)`;
    } else if (mode === 'dinas_luar') {
        dot.className = 'w-2.5 h-2.5 rounded-full bg-rakit-blue shrink-0';
        msg.className = 'text-xs font-semibold text-rakit-blue';
        msg.textContent = `Mode Dinas Luar aktif (${currentDistance.toLocaleString('id-ID')} m dari kantor)`;
    } else {
        dot.className = 'w-2.5 h-2.5 rounded-full bg-red-500 shrink-0';
        msg.className = 'text-xs font-semibold text-red-600';
        msg.textContent = `Di luar radius kantor (${currentDistance.toLocaleString('id-ID')} m / maks. ${MAX_RADIUS} m). Pilih Dinas Luar jika bertugas di luar.`;
    }
}

function detectLocation() {
    const dot = document.getElementById('gps-dot');
    const msg = document.getElementById('gps-message');
    const coordsEl = document.getElementById('gps-coords');

    if (!dot || !msg) return;

    gpsReady = false;
    dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse shrink-0';
    msg.className = 'text-xs text-slate-600';
    msg.textContent = 'Mendeteksi koordinat GPS Anda...';

    if (!navigator.geolocation) {
        dot.className = 'w-2.5 h-2.5 rounded-full bg-red-500 shrink-0';
        msg.className = 'text-xs text-red-600 font-medium';
        msg.textContent = 'Browser Anda tidak mendukung GPS.';
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            const acc = Math.round(pos.coords.accuracy);

            document.getElementById('input-lat').value = lat;
            document.getElementById('input-lng').value = lng;
            document.getElementById('input-accuracy').value = acc;

            if (coordsEl) {
                coordsEl.classList.remove('hidden');
                coordsEl.textContent = `Koordinat: ${lat.toFixed(6)}, ${lng.toFixed(6)} (Akurasi ±${acc} m)`;
            }

            // Tolak jika akurasi tidak wajar (Fake GPS sering bernilai 0 atau > 200m)
            if (acc <= 0 || acc > MAX_GPS_ACCURACY) {
                gpsReady = false;
                dot.className = 'w-2.5 h-2.5 rounded-full bg-red-500 shrink-0';
                msg.className = 'text-xs font-semibold text-red-600';
                msg.textContent = `Sinyal GPS tidak valid/kurang akurat (±${acc} m). Matikan Fake GPS atau pindah ke area terbuka lalu klik Perbarui Lokasi.`;
                validateSubmitState();
                return;
            }

            currentDistance = calculateDistanceMeters(lat, lng, OFFICE_LAT, OFFICE_LNG);
            gpsReady = true;

            updateGpsUI();
            validateSubmitState();
        },
        (err) => {
            gpsReady = false;
            dot.className = 'w-2.5 h-2.5 rounded-full bg-red-500 shrink-0';
            msg.className = 'text-xs text-red-600 font-medium';
            msg.textContent = 'Gagal mengakses GPS. Pastikan izin lokasi browser & GPS perangkat aktif.';
            validateSubmitState();
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}

// 3. Kamera Selfie
async function startCamera() {
    const video = document.getElementById('camera-video');
    const badge = document.getElementById('camera-badge');
    if (!video) return;

    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
            audio: false
        });
        video.srcObject = mediaStream;
        if (badge) badge.textContent = 'Kamera siap';
    } catch (e) {
        if (badge) {
            badge.textContent = 'Izin kamera ditolak';
            badge.className = 'text-[11px] text-red-600 font-semibold';
        }
    }
}

function capturePhoto() {
    const video = document.getElementById('camera-video');
    const canvas = document.getElementById('camera-canvas');
    const preview = document.getElementById('photo-preview');
    const inputPhoto = document.getElementById('input-photo');
    const inputImage = document.getElementById('input-image');
    const btnCapture = document.getElementById('btn-capture');
    const btnRetake = document.getElementById('btn-retake');
    const badge = document.getElementById('camera-badge');

    if (!video || !video.videoWidth) {
        alert('Kamera belum siap. Pastikan izin kamera sudah diaktifkan.');
        return;
    }

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');

    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

    const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
    inputPhoto.value = dataUrl;
    if (inputImage) inputImage.value = dataUrl;

    preview.src = dataUrl;
    preview.classList.remove('hidden');
    video.classList.add('hidden');

    btnCapture.classList.add('hidden');
    btnRetake.classList.remove('hidden');

    if (badge) {
        badge.textContent = 'Foto tersimpan';
        badge.className = 'text-[11px] text-rakit-green-dark font-semibold';
    }

    photoReady = true;
    validateSubmitState();
}

function retakePhoto() {
    const video = document.getElementById('camera-video');
    const preview = document.getElementById('photo-preview');
    const inputPhoto = document.getElementById('input-photo');
    const inputImage = document.getElementById('input-image');
    const btnCapture = document.getElementById('btn-capture');
    const btnRetake = document.getElementById('btn-retake');
    const badge = document.getElementById('camera-badge');

    inputPhoto.value = '';
    if (inputImage) inputImage.value = '';
    preview.classList.add('hidden');
    video.classList.remove('hidden');

    btnRetake.classList.add('hidden');
    btnCapture.classList.remove('hidden');

    if (badge) {
        badge.textContent = 'Kamera siap';
        badge.className = 'text-[11px] text-slate-400';
    }

    photoReady = false;
    validateSubmitState();
}

function validateSubmitState() {
    const btnSubmit = document.getElementById('btn-submit');
    const hint = document.getElementById('submit-hint');
    if (!btnSubmit) return;

    const mode = getSelectedMode();
    const locationValid = gpsReady && (withinRadius || mode === 'dinas_luar');
    const ready = locationValid && photoReady;

    btnSubmit.disabled = !ready;

    if (hint) {
        if (!gpsReady) {
            hint.textContent = 'Menunggu sinyal lokasi GPS...';
        } else if (!locationValid) {
            hint.textContent = 'Anda berada di luar radius kantor. Ubah mode ke Dinas Luar jika bertugas di luar.';
        } else if (!photoReady) {
            hint.textContent = 'Ambil foto selfie terlebih dahulu untuk mengaktifkan tombol kirim.';
        } else {
            hint.textContent = 'Data lokasi dan foto selfie lengkap. Silakan kirim absensi.';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('attendance-form')) {
        handleModeChange();
        detectLocation();
        startCamera();
    }
});
</script>
@endpush