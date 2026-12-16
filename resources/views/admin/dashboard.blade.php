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
                    <h1 class="text-sm sm:text-base font-bold text-rakit-blue leading-tight">PT Rakit Teknologi Sembada</h1>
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

        {{-- Filter Rentang Tanggal, Mode & Tombol Export --}}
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

            <a href="{{ route('admin.export', ['start_date' => $startDate, 'end_date' => $endDate, 'type' => $type]) }}"
                class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">
                Export Excel (CSV)
            </a>
        </form>

        {{-- Tabel Data Absensi --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/70 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">
                    Log Kehadiran —
                    @if ($startDate === $endDate)
                        {{ \Carbon\Carbon::parse($startDate)->translatedFormat('l, d F Y') }}
                    @else
                        {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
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
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($attendances as $item)
                                <tr class="hover:bg-slate-50/70 align-top">
                                    <td class="py-3.5 px-4">
                                        <p class="text-[11px] font-semibold text-blue-600">{{ $item->date->translatedFormat('d M Y') }}</p>
                                        <p class="font-semibold text-slate-800">{{ $item->user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->user->nip ?? '-' }} • {{ $item->user->position ?? '-' }}</p>
                                        @if ($item->notes)
                                            <p class="mt-1.5 text-xs bg-amber-50 text-amber-800 border border-amber-200/80 rounded-lg px-2.5 py-1">
                                                <span class="font-semibold">Catatan:</span> {{ $item->notes }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 space-y-1">
                                        <span class="inline-block text-xs px-2.5 py-0.5 rounded-full font-medium {{ $item->attendance_type === 'dinas_luar' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                            {{ $item->attendance_type === 'dinas_luar' ? 'Dinas Luar' : 'WFO' }}
                                        </span>
                                        <br>
                                        <span class="inline-block text-xs px-2.5 py-0.5 rounded-full font-medium {{ $item->status === 'terlambat' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">
                                            {{ $item->status === 'terlambat' ? 'Terlambat' : 'Tepat Waktu' }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-4 text-xs space-y-1">
                                        <p><span class="text-slate-400">Masuk:</span> <span class="font-semibold text-slate-800">{{ $item->clock_in_at?->format('H:i:s') ?? '-' }}</span></p>
                                        <p><span class="text-slate-400">Pulang:</span> <span class="font-semibold text-slate-800">{{ $item->clock_out_at?->format('H:i:s') ?? 'Belum pulang' }}</span></p>
                                    </td>

                                    <td class="py-3.5 px-4 text-xs space-y-1">
                                        <p class="text-slate-600">
                                            Jarak: <span class="font-semibold">{{ number_format($item->clock_in_distance ?? 0) }} m</span>
                                        </p>
                                        @if ($item->clock_in_lat && $item->clock_in_lng)
                                            <a href="https://www.google.com/maps?q={{ $item->clock_in_lat }},{{ $item->clock_in_lng }}"
                                                target="_blank"
                                                class="inline-block text-blue-600 hover:underline font-medium">
                                                Lihat Titik Masuk ↗
                                            </a>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2">
                                            @if ($item->clock_in_photo)
                                                <a href="{{ asset('storage/' . $item->clock_in_photo) }}" target="_blank" title="Selfie Masuk">
                                                    <img src="{{ asset('storage/' . $item->clock_in_photo) }}" alt="Masuk"
                                                        class="w-11 h-11 rounded-lg object-cover border border-slate-200 hover:opacity-80">
                                                </a>
                                            @endif
                                            @if ($item->clock_out_photo)
                                                <a href="{{ asset('storage/' . $item->clock_out_photo) }}" target="_blank" title="Selfie Pulang">
                                                    <img src="{{ asset('storage/' . $item->clock_out_photo) }}" alt="Pulang"
                                                        class="w-11 h-11 rounded-lg object-cover border border-slate-200 hover:opacity-80">
                                                </a>
                                            @endif
                                        </div>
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
@endsection