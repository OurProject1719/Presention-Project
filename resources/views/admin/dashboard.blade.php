@extends('layouts.app')

@section('title', 'Dashboard Admin - Rekap Absensi')

@section('content')
    <div class="min-h-screen bg-slate-100 pb-12">
        {{-- Navbar Korporat PT Rakit Teknologi Sembada --}}
        <nav class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-6xl mx-auto px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <x-company-logo class="w-9 h-10" />
                    <div>
                        <h1 class="text-sm sm:text-base font-bold text-rakit-blue leading-tight">PT Rakit Teknologi Sembada
                        </h1>
                        <p class="text-xs text-slate-500">Panel Admin • Halo, {{ Auth::user()->name }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-xs sm:text-sm">
                    <a href="{{ route('admin.dashboard') }}"
                        class="px-3 py-1.5 rounded-lg bg-rakit-green-soft text-rakit-green font-semibold border-b-2 border-rakit-green">
                        Rekap Absensi
                    </a>
                    @php
                        $pendingLeaveCount = \App\Models\LeaveRequest::where('status', 'pending')->count();
                    @endphp
                    <a href="{{ route('admin.leaves') }}"
                        class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-rakit-blue font-medium transition inline-flex items-center gap-1.5">
                        <span>Izin &amp; Cuti</span>
                        @if ($pendingLeaveCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full bg-amber-500 text-white text-[10px] font-bold">
                                {{ $pendingLeaveCount }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('admin.employees') }}"
                        class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-rakit-blue font-medium transition">
                        Data Karyawan
                    </a>
                    <a href="{{ route('admin.office') }}"
                        class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-rakit-blue font-medium transition">
                        Pengaturan Kantor
                    </a>
                    <button type="button" onclick="openPasswordModal()"
                        class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-medium transition cursor-pointer">
                        Password
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 font-medium transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </nav>

        <div class="max-w-6xl mx-auto px-4 mt-6 space-y-6">
            {{-- Notifikasi Sukses / Error --}}
            @if (session('success'))
                <div
                    class="p-3.5 rounded-xl bg-rakit-green-soft border border-emerald-200 text-xs sm:text-sm text-rakit-green-dark font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm text-red-600 font-medium">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Kartu Ringkasan --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/70">
                    <p class="text-xs text-slate-500">Total Karyawan</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ $totalEmployees }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/70">
                    <p class="text-xs text-slate-500">Total Hadir (Periode)</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $presentCount }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/70">
                    <p class="text-xs text-slate-500">Terlambat</p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ $lateCount }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/70">
                    <p class="text-xs text-slate-500">Dinas Luar Kota</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ $dinasLuarCount }}</p>
                </div>
            </div>

            {{-- Filter Rentang Tanggal, Mode & Tombol Aksi --}}
            <form method="GET" action="{{ route('admin.dashboard') }}"
                class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/70 flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="start_date" class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                        <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="end_date" class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                        <input type="date" id="end_date" name="end_date" value="{{ $endDate }}"
                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="type" class="block text-xs font-medium text-slate-600 mb-1">Mode Kehadiran</label>
                        <select id="type" name="type"
                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                            <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Semua Mode</option>
                            <option value="wfo" {{ $type === 'wfo' ? 'selected' : '' }}>WFO (Kantor)</option>
                            <option value="dinas_luar" {{ $type === 'dinas_luar' ? 'selected' : '' }}>Dinas Luar Kota</option>
                        </select>
                    </div>

                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition cursor-pointer">
                        Tampilkan
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.export', ['start_date' => $startDate, 'end_date' => $endDate, 'type' => $type]) }}"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">
                        Export Excel
                    </a>
                    <button type="button" onclick="openManualModal()"
                        class="px-4 py-2 rounded-xl bg-rakit-blue hover:bg-rakit-blue-dark text-white text-sm font-semibold shadow-xs transition cursor-pointer">
                        + Input Absen Manual
                    </button>
                </div>
            </form>

            {{-- Tabel Data Absensi --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/70 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800">
                        Log Kehadiran —
                        @if ($startDate === $endDate)
                            {{ \Carbon\Carbon::parse($startDate)->translatedFormat('l, d F Y') }}
                        @else
                            {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d
                            {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                        @endif
                    </h2>
                    <span class="text-xs text-slate-500">{{ $attendances->count() }} data</span>
                </div>

                @if ($attendances->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-400">
                        Belum ada data absensi pada rentang tanggal dan filter ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                                    <th class="py-3 px-4">Tanggal & Karyawan</th>
                                    <th class="py-3 px-4">Mode & Status</th>
                                    <th class="py-3 px-4">Jam Masuk / Pulang</th>
                                    <th class="py-3 px-4">Lokasi & Jarak</th>
                                    <th class="py-3 px-4">Bukti Selfie</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($attendances as $item)
                                    @php
                                        $typeMap = [
                                            'wfo' => ['label' => 'WFO', 'class' => 'bg-blue-100 text-blue-700'],
                                            'dinas_luar' => ['label' => 'Dinas Luar', 'class' => 'bg-amber-100 text-amber-700'],
                                            'izin' => ['label' => 'Izin', 'class' => 'bg-slate-100 text-slate-700'],
                                            'sakit' => ['label' => 'Sakit', 'class' => 'bg-amber-100 text-amber-700'],
                                            'cuti' => ['label' => 'Cuti', 'class' => 'bg-indigo-100 text-indigo-700'],
                                        ];
                                        $statusMap = [
                                            'tepat_waktu' => ['label' => 'Tepat Waktu', 'class' => 'bg-emerald-100 text-emerald-700'],
                                            'terlambat' => ['label' => 'Terlambat', 'class' => 'bg-red-100 text-red-700'],
                                            'izin' => ['label' => 'Izin', 'class' => 'bg-slate-100 text-slate-700'],
                                            'sakit' => ['label' => 'Sakit', 'class' => 'bg-amber-100 text-amber-700'],
                                            'cuti' => ['label' => 'Cuti', 'class' => 'bg-indigo-100 text-indigo-700'],
                                        ];
                                        $typeBadge = $typeMap[$item->attendance_type] ?? ['label' => strtoupper($item->attendance_type ?? 'WFO'), 'class' => 'bg-blue-100 text-blue-700'];
                                        $statusBadge = $statusMap[$item->status] ?? ['label' => 'Tepat Waktu', 'class' => 'bg-emerald-100 text-emerald-700'];
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 align-top">
                                        <td class="py-3.5 px-4">
                                            <p class="text-[11px] font-semibold text-blue-600">
                                                {{ $item->date->translatedFormat('d M Y') }}
                                            </p>
                                            <p class="font-semibold text-slate-800">{{ $item->user->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $item->user->nip ?? '-' }} •
                                                {{ $item->user->position ?? '-' }}
                                            </p>
                                            @if ($item->notes)
                                                <p
                                                    class="mt-1.5 text-xs bg-amber-50 text-amber-800 border border-amber-200/80 rounded-lg px-2.5 py-1">
                                                    <span class="font-semibold">Catatan:</span> {{ $item->notes }}
                                                </p>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 space-y-1">
                                            <span
                                                class="inline-block text-xs px-2.5 py-0.5 rounded-full font-medium {{ $typeBadge['class'] }}">
                                                {{ $typeBadge['label'] }}
                                            </span>
                                            <br>
                                            <span
                                                class="inline-block text-xs px-2.5 py-0.5 rounded-full font-medium {{ $statusBadge['class'] }}">
                                                {{ $statusBadge['label'] }}
                                            </span>
                                        </td>

                                        <td class="py-3.5 px-4 text-xs space-y-1">
                                            <p><span class="text-slate-400">Masuk:</span> <span
                                                    class="font-semibold text-slate-800">{{ $item->clock_in_at?->format('H:i:s') ?? '-' }}</span>
                                            </p>
                                            <p><span class="text-slate-400">Pulang:</span> <span
                                                    class="font-semibold text-slate-800">{{ $item->clock_out_at?->format('H:i:s') ?? 'Belum pulang' }}</span>
                                            </p>
                                        </td>

                                        <td class="py-3.5 px-4 text-xs space-y-1">
                                            <p class="text-slate-600">
                                                Jarak: <span
                                                    class="font-semibold">{{ number_format($item->clock_in_distance ?? 0) }}
                                                    m</span>
                                            </p>
                                            @if ($item->clock_in_lat && $item->clock_in_lng)
                                                <a href="https://www.google.com/maps?q={{ $item->clock_in_lat }},{{ $item->clock_in_lng }}"
                                                    target="_blank" class="inline-block text-blue-600 hover:underline font-medium">
                                                    Lihat Titik Masuk ↗
                                                </a>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center gap-2">
                                                @if ($item->clock_in_photo)
                                                    <a href="{{ asset('storage/' . $item->clock_in_photo) }}" target="_blank"
                                                        title="Selfie Masuk">
                                                        <img src="{{ asset('storage/' . $item->clock_in_photo) }}" alt="Masuk"
                                                            class="w-11 h-11 rounded-lg object-cover border border-slate-200 hover:opacity-80">
                                                    </a>
                                                @endif
                                                @if ($item->clock_out_photo)
                                                    <a href="{{ asset('storage/' . $item->clock_out_photo) }}" target="_blank"
                                                        title="Selfie Pulang">
                                                        <img src="{{ asset('storage/' . $item->clock_out_photo) }}" alt="Pulang"
                                                            class="w-11 h-11 rounded-lg object-cover border border-slate-200 hover:opacity-80">
                                                    </a>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            <button type="button" data-url="{{ route('admin.attendances.update', $item) }}"
                                                data-name="{{ $item->user->name ?? '-' }}"
                                                data-date="{{ \Carbon\Carbon::parse($item->date)->translatedFormat('d M Y') }}"
                                                data-type="{{ $item->attendance_type ?? 'wfo' }}"
                                                data-status="{{ $item->status ?? 'tepat_waktu' }}"
                                                data-in="{{ $item->clock_in_at ? \Carbon\Carbon::parse($item->clock_in_at)->format('H:i') : '' }}"
                                                data-out="{{ $item->clock_out_at ? \Carbon\Carbon::parse($item->clock_out_at)->format('H:i') : '' }}"
                                                data-notes="{{ $item->notes ?? '' }}" onclick="openEditAttendanceModal(this)"
                                                class="px-3 py-1.5 rounded-lg bg-rakit-blue-soft hover:bg-blue-100 text-rakit-blue text-xs font-semibold transition cursor-pointer">
                                                Koreksi
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @php
        $employeeList = \App\Models\User::where('role', '!=', 'admin')->orderBy('name')->get();
    @endphp

    {{-- Modal Input Absen Manual --}}
    <div id="manual-attendance-modal" onclick="if(event.target === this) closeAttendanceModals()"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-lg w-full overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-rakit-blue to-rakit-green"></div>

            <form method="POST" action="{{ route('admin.attendances.manual') }}" class="p-5 sm:p-6 space-y-4">
                @csrf

                <div>
                    <h3 class="text-base font-bold text-rakit-navy">Input Absensi Manual</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Gunakan jika karyawan terkendala perangkat/sinyal saat absen
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Karyawan <span
                                class="text-red-500">*</span></label>
                        <select name="user_id" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                            <option value="">-- Pilih Karyawan --</option>
                            @foreach ($employeeList as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->nip ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal <span
                                class="text-red-500">*</span></label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mode Kehadiran</label>
                        <select name="attendance_type" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                            <option value="wfo">WFO (Kantor)</option>
                            <option value="dinas_luar">Dinas Luar</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="cuti">Cuti</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status Kehadiran</label>
                        <select name="status" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                            <option value="tepat_waktu">Tepat Waktu</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="cuti">Cuti</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk (Opsional)</label>
                        <input type="time" name="clock_in_time" value="08:00"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang (Opsional)</label>
                        <input type="time" name="clock_out_time"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Alasan Input Manual</label>
                    <input type="text" name="notes" placeholder="Contoh: HP karyawan mati saat tiba di kantor"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" onclick="closeAttendanceModals()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rakit-green hover:bg-rakit-green-dark text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
                        Simpan Absensi
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Koreksi Absensi --}}
    <div id="edit-attendance-modal" onclick="if(event.target === this) closeAttendanceModals()"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-lg w-full overflow-hidden">
            <div class="h-1.5 bg-rakit-blue"></div>

            <form id="edit-attendance-form" method="POST" action="" class="p-5 sm:p-6 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <h3 class="text-base font-bold text-rakit-navy">Koreksi Data Kehadiran</h3>
                    <p id="edit-attendance-subtitle" class="text-xs text-slate-500 mt-0.5"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mode Kehadiran</label>
                        <select id="edit-type" name="attendance_type" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                            <option value="wfo">WFO (Kantor)</option>
                            <option value="dinas_luar">Dinas Luar</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="cuti">Cuti</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status Kehadiran</label>
                        <select id="edit-status" name="status" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                            <option value="tepat_waktu">Tepat Waktu</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="cuti">Cuti</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk</label>
                        <input type="time" id="edit-in" name="clock_in_time"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang</label>
                        <input type="time" id="edit-out" name="clock_out_time"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Koreksi</label>
                    <input type="text" id="edit-notes" name="notes"
                        placeholder="Contoh: Koreksi jam pulang karena lupa absen"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" onclick="closeAttendanceModals()"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rakit-blue hover:bg-rakit-blue-dark text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openManualModal() {
            const modal = document.getElementById('manual-attendance-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openEditAttendanceModal(btn) {
            const modal = document.getElementById('edit-attendance-modal');
            document.getElementById('edit-attendance-form').action = btn.dataset.url;
            document.getElementById('edit-attendance-subtitle').textContent = `${btn.dataset.name} • Tanggal ${btn.dataset.date}`;
            document.getElementById('edit-type').value = btn.dataset.type;
            document.getElementById('edit-status').value = btn.dataset.status;
            document.getElementById('edit-in').value = btn.dataset.in;
            document.getElementById('edit-out').value = btn.dataset.out;
            document.getElementById('edit-notes').value = btn.dataset.notes;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeAttendanceModals() {
            ['manual-attendance-modal', 'edit-attendance-modal'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.add('hidden');
                    el.classList.remove('flex');
                }
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAttendanceModals();
        });
    </script>
    <x-change-password-modal />
@endsection