@extends('layouts.app')

@section('title', 'Pengajuan Izin & Cuti - PT Rakit Teknologi Sembada')

@section('content')
<div class="min-h-screen bg-slate-50 pb-12">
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
                    class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-rakit-blue font-medium transition">
                    Rekap Absensi
                </a>
                <a href="{{ route('admin.leaves') }}"
                    class="px-3 py-1.5 rounded-lg bg-rakit-green-soft text-rakit-green font-semibold border-b-2 border-rakit-green inline-flex items-center gap-1.5">
                    <span>Izin &amp; Cuti</span>
                    @if ($pendingCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full bg-amber-500 text-white text-[10px] font-bold">
                            {{ $pendingCount }}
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

    <div class="max-w-6xl mx-auto px-4 pt-6 space-y-5">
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

        {{-- Kartu Statistik Ringkas --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <p class="text-xs text-slate-500">Menunggu Persetujuan</p>
                <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $pendingCount }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <p class="text-xs text-slate-500">Pengajuan Disetujui</p>
                <p class="text-2xl font-extrabold text-rakit-green-dark mt-1">{{ $approvedCount }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <p class="text-xs text-slate-500">Pengajuan Ditolak</p>
                <p class="text-2xl font-extrabold text-red-600 mt-1">{{ $rejectedCount }}</p>
            </div>
        </div>

        {{-- Filter Status & Tabel Pengajuan --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-rakit-navy">Daftar Pengajuan Izin, Sakit &amp; Cuti</h2>
                    <p class="text-xs text-slate-500">Pengajuan yang disetujui otomatis masuk ke rekap absensi harian</p>
                </div>

                <div class="flex flex-wrap gap-1.5 text-xs">
                    <a href="{{ route('admin.leaves', ['status' => 'all']) }}"
                        class="px-3 py-1.5 rounded-lg font-semibold transition {{ $status === 'all' ? 'bg-rakit-blue text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua
                    </a>
                    <a href="{{ route('admin.leaves', ['status' => 'pending']) }}"
                        class="px-3 py-1.5 rounded-lg font-semibold transition {{ $status === 'pending' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Menunggu ({{ $pendingCount }})
                    </a>
                    <a href="{{ route('admin.leaves', ['status' => 'approved']) }}"
                        class="px-3 py-1.5 rounded-lg font-semibold transition {{ $status === 'approved' ? 'bg-rakit-green text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Disetujui
                    </a>
                    <a href="{{ route('admin.leaves', ['status' => 'rejected']) }}"
                        class="px-3 py-1.5 rounded-lg font-semibold transition {{ $status === 'rejected' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Ditolak
                    </a>
                </div>
            </div>

            @if ($leaveRequests->isEmpty())
                <div class="p-8 text-center text-xs sm:text-sm text-slate-400">
                    Belum ada data pengajuan izin, sakit, atau cuti pada filter ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs uppercase">
                                <th class="py-3 px-4">Karyawan</th>
                                <th class="py-3 px-4">Jenis</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Alasan &amp; Bukti</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi Admin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($leaveRequests as $item)
                                @php
                                    $dateRangeText = $item->start_date->translatedFormat('d M Y')
                                        . (!$item->start_date->equalTo($item->end_date) ? ' – ' . $item->end_date->translatedFormat('d M Y') : '')
                                        . " ({$item->total_days} hari)";
                                @endphp
                                <tr class="hover:bg-slate-50/70 align-top">
                                    <td class="py-3.5 px-4">
                                        <p class="font-bold text-rakit-navy">{{ $item->user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->user->nip ?? '-' }} • {{ $item->user->position ?? 'Karyawan' }}</p>
                                    </td>

                                    <td class="py-3.5 px-4">
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $item->type === 'sakit' ? 'bg-amber-100 text-amber-700' : ($item->type === 'cuti' ? 'bg-rakit-blue-soft text-rakit-blue' : 'bg-slate-100 text-slate-700') }}">
                                            {{ $item->type_label }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap text-xs">
                                        <p class="font-semibold text-slate-700">
                                            {{ $item->start_date->translatedFormat('d M Y') }}
                                            @if (!$item->start_date->equalTo($item->end_date))
                                                – {{ $item->end_date->translatedFormat('d M Y') }}
                                            @endif
                                        </p>
                                        <p class="text-slate-400 mt-0.5">Durasi: {{ $item->total_days }} hari</p>
                                    </td>

                                    <td class="py-3.5 px-4 max-w-xs">
                                        <p class="text-xs text-slate-700">{{ $item->reason }}</p>
                                        @if ($item->attachment)
                                            <a href="{{ asset('storage/' . $item->attachment) }}" target="_blank"
                                                class="inline-block mt-1.5 text-xs font-semibold text-rakit-blue hover:underline">
                                                📎 Lihat Lampiran Bukti
                                            </a>
                                        @endif
                                        @if ($item->admin_note)
                                            <p class="text-[11px] text-slate-500 italic mt-1">Catatan: {{ $item->admin_note }}</p>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($item->status === 'pending')
                                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">
                                                Menunggu
                                            </span>
                                        @elseif ($item->status === 'approved')
                                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rakit-green-soft text-rakit-green-dark">
                                                Disetujui
                                            </span>
                                        @else
                                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-red-100 text-red-700">
                                                Ditolak
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        @if ($item->status === 'pending')
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                    data-url="{{ route('admin.leaves.approve', $item) }}"
                                                    data-name="{{ $item->user->name }}"
                                                    data-type="{{ $item->type_label }}"
                                                    data-date="{{ $dateRangeText }}"
                                                    onclick="openApproveModal(this)"
                                                    class="px-3 py-1.5 rounded-lg bg-rakit-green hover:bg-rakit-green-dark text-white text-xs font-semibold transition cursor-pointer">
                                                    Setujui
                                                </button>

                                                <button type="button"
                                                    data-url="{{ route('admin.leaves.reject', $item) }}"
                                                    data-name="{{ $item->user->name }}"
                                                    data-type="{{ $item->type_label }}"
                                                    data-date="{{ $dateRangeText }}"
                                                    onclick="openRejectModal(this)"
                                                    class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold transition cursor-pointer">
                                                    Tolak
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-[11px] text-slate-400">
                                                Diproses {{ $item->reviewed_at?->format('d/m H:i') }}
                                            </span>
                                        @endif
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

{{-- Modal Konfirmasi Setujui Pengajuan --}}
<div id="approve-modal" onclick="if(event.target === this) closeModals()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="h-1.5 bg-gradient-to-r from-rakit-blue to-rakit-green"></div>

        <form id="approve-form" method="POST" action="" class="p-5 sm:p-6 space-y-4">
            @csrf
            @method('PATCH')

            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-rakit-green-soft text-rakit-green-dark flex items-center justify-center font-bold text-base shrink-0">
                    ✓
                </div>
                <div>
                    <h3 class="text-base font-bold text-rakit-navy">Setujui Pengajuan?</h3>
                    <p id="approve-summary" class="text-xs text-slate-500 mt-0.5 leading-relaxed"></p>
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 text-xs text-slate-600">
                Status kehadiran karyawan pada tanggal tersebut akan otomatis tercatat di rekap absensi dan laporan Excel.
            </div>

            <div>
                <label for="approve-note" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Catatan Admin (Opsional)
                </label>
                <input type="text" id="approve-note" name="admin_note"
                    placeholder="Contoh: Disetujui, silakan koordinasi serah terima tugas"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:border-rakit-blue focus:ring-2 focus:ring-rakit-blue/15 focus:outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeModals()"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-rakit-green hover:bg-rakit-green-dark text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
                    Ya, Setujui Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Tolak Pengajuan --}}
<div id="reject-modal" onclick="if(event.target === this) closeModals()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="h-1.5 bg-red-500"></div>

        <form id="reject-form" method="POST" action="" class="p-5 sm:p-6 space-y-4">
            @csrf
            @method('PATCH')

            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center font-bold text-base shrink-0">
                    ✕
                </div>
                <div>
                    <h3 class="text-base font-bold text-rakit-navy">Tolak Pengajuan</h3>
                    <p id="reject-summary" class="text-xs text-slate-500 mt-0.5 leading-relaxed"></p>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="reject-note" class="block text-xs font-semibold text-slate-700">
                        Alasan Penolakan (Opsional)
                    </label>
                    <span class="text-[11px] text-slate-400">Tampil ke karyawan</span>
                </div>

                {{-- Pilihan Cepat Alasan Penolakan --}}
                <div class="flex flex-wrap gap-1.5 mb-2">
                    <button type="button" onclick="setRejectReason('Jadwal operasional tim sedang padat')"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-600 font-medium transition cursor-pointer">
                        Jadwal padat
                    </button>
                    <button type="button" onclick="setRejectReason('Dokumen bukti pendukung belum dilampirkan')"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-600 font-medium transition cursor-pointer">
                        Bukti belum lengkap
                    </button>
                    <button type="button" onclick="setRejectReason('Kuota cuti tidak mencukupi')"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-600 font-medium transition cursor-pointer">
                        Kuota cuti habis
                    </button>
                </div>

                <textarea id="reject-note" name="admin_note" rows="3"
                    placeholder="Tuliskan alasan penolakan atau klik pilihan cepat di atas..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:border-red-500 focus:ring-2 focus:ring-red-500/15 focus:outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeModals()"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
                    Tolak Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openApproveModal(btn) {
    const modal = document.getElementById('approve-modal');
    const form = document.getElementById('approve-form');
    const summary = document.getElementById('approve-summary');
    const noteInput = document.getElementById('approve-note');

    form.action = btn.dataset.url;
    summary.textContent = `Pengajuan ${btn.dataset.type} oleh ${btn.dataset.name} pada tanggal ${btn.dataset.date}.`;
    noteInput.value = '';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function openRejectModal(btn) {
    const modal = document.getElementById('reject-modal');
    const form = document.getElementById('reject-form');
    const summary = document.getElementById('reject-summary');
    const noteInput = document.getElementById('reject-note');

    form.action = btn.dataset.url;
    summary.textContent = `Pengajuan ${btn.dataset.type} oleh ${btn.dataset.name} pada tanggal ${btn.dataset.date}.`;
    noteInput.value = '';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    setTimeout(() => noteInput.focus(), 50);
}

function setRejectReason(text) {
    const noteInput = document.getElementById('reject-note');
    noteInput.value = text;
    noteInput.focus();
}

function closeModals() {
    ['approve-modal', 'reject-modal'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('hidden');
            el.classList.remove('flex');
        }
    });
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeModals();
});
</script>
@endsection