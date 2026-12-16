@extends('layouts.app')

@section('title', 'Login - PT Rakit Teknologi Sembada')

@section('content')
<div class="min-h-screen bg-slate-50 flex flex-col justify-center px-4 py-10">
    <div class="max-w-md w-full mx-auto bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        {{-- Garis Aksen Atas Korporat --}}
        <div class="h-1.5 bg-gradient-to-r from-rakit-blue via-rakit-blue-bright to-rakit-green"></div>

        {{-- Header Logo & Nama Perusahaan (Sesuai Navbar rakitsembada.com) --}}
        <div class="px-6 pt-7 pb-5 border-b border-slate-100">
            <div class="flex items-center gap-3.5">
                <x-company-logo class="w-10 h-11" />
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-rakit-blue tracking-tight leading-snug">
                        PT Rakit Teknologi Sembada
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Sistem Absensi &amp; Kehadiran Karyawan
                    </p>
                </div>
            </div>
        </div>

        {{-- Form Login --}}
        <form method="POST" action="{{ route('login') }}" class="p-6 space-y-4">
            @csrf

            @if ($errors->any())
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-600">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Email Perusahaan
                </label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                    placeholder="nama@rakitsembada.com" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-rakit-blue focus:ring-2 focus:ring-rakit-blue/15 focus:outline-none transition">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Kata Sandi
                </label>
                <input type="password" id="password" name="password"
                    placeholder="Masukkan kata sandi" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-rakit-blue focus:ring-2 focus:ring-rakit-blue/15 focus:outline-none transition">
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-rakit-blue focus:ring-rakit-blue">
                    <span>Ingat sesi login</span>
                </label>
            </div>

            <button type="submit"
                class="w-full bg-rakit-blue hover:bg-rakit-blue-dark text-white font-semibold py-2.5 rounded-xl text-sm shadow-xs transition cursor-pointer">
                Masuk ke Sistem
            </button>
        </form>
    </div>
</div>
@endsection