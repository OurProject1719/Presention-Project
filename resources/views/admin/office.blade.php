@extends('layouts.app')

@section('title', 'Pengaturan Lokasi Kantor - Admin')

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
                        class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-rakit-blue font-medium transition">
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
                        class="px-3 py-1.5 rounded-lg bg-rakit-green-soft text-rakit-green font-semibold border-b-2 border-rakit-green">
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

        <div class="max-w-xl mx-auto px-4 mt-6">
            @if (session('success'))
                <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-700 font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm text-red-600">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.office.update') }}"
                class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/70 space-y-4">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Pengaturan Titik Kantor & Jam Kerja</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Digunakan sebagai acuan validasi radius mode WFO.</p>
                    </div>
                    <button type="button" id="use-my-location"
                        class="text-xs bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1.5 rounded-lg font-semibold transition cursor-pointer">
                        Ambil GPS Saya
                    </button>
                </div>

                <div>
                    <label for="office_name" class="block text-xs font-medium text-slate-700 mb-1">Nama Kantor</label>
                    <input type="text" id="office_name" name="office_name"
                        value="{{ old('office_name', $office->office_name) }}" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="latitude" class="block text-xs font-medium text-slate-700 mb-1">Latitude</label>
                        <input type="text" id="latitude" name="latitude" value="{{ old('latitude', $office->latitude) }}"
                            required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="longitude" class="block text-xs font-medium text-slate-700 mb-1">Longitude</label>
                        <input type="text" id="longitude" name="longitude"
                            value="{{ old('longitude', $office->longitude) }}" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="radius_meters" class="block text-xs font-medium text-slate-700 mb-1">Batas Radius WFO
                        (Meter)</label>
                    <input type="number" id="radius_meters" name="radius_meters"
                        value="{{ old('radius_meters', $office->radius_meters) }}" min="10" max="10000" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="clock_in_time" class="block text-xs font-medium text-slate-700 mb-1">Batas Jam
                            Masuk</label>
                        <input type="time" id="clock_in_time" name="clock_in_time"
                            value="{{ old('clock_in_time', substr($office->clock_in_time, 0, 5)) }}" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="clock_out_time" class="block text-xs font-medium text-slate-700 mb-1">Jam Pulang</label>
                        <input type="time" id="clock_out_time" name="clock_out_time"
                            value="{{ old('clock_out_time', substr($office->clock_out_time, 0, 5)) }}" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl text-sm transition cursor-pointer">
                        Simpan Pengaturan Kantor
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('use-my-location').addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung GPS.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    document.getElementById('latitude').value = pos.coords.latitude.toFixed(8);
                    document.getElementById('longitude').value = pos.coords.longitude.toFixed(8);
                },
                () => {
                    alert('Gagal mengambil lokasi. Pastikan izin GPS browser aktif.');
                },
                { enableHighAccuracy: true }
            );
        });
    </script>
    <x-change-password-modal />
@endpush