@extends('layouts.app')

@section('title', 'Manajemen Data Karyawan - Admin')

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
                        class="px-3 py-1.5 rounded-lg bg-rakit-green-soft text-rakit-green font-semibold border-b-2 border-rakit-green">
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
            {{-- Notifikasi --}}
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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Form Tambah Akun Baru --}}
                <form method="POST" action="{{ route('admin.employees.store') }}"
                    class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200/70 space-y-3.5">
                    @csrf
                    <div class="border-b border-slate-100 pb-2.5">
                        <h2 class="text-base font-bold text-slate-800">Tambah Akun Baru</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Buat akun login untuk karyawan atau admin baru.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">NIP / ID Pegawai</label>
                        <input type="text" name="nip" value="{{ old('nip') }}" placeholder="Contoh: KRY002" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Siti Aminah" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email Login</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="siti@kantor.com" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Jabatan / Divisi</label>
                        <input type="text" name="position" value="{{ old('position') }}"
                            placeholder="Contoh: Staff Keuangan" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Hak Akses (Role)</label>
                        <select name="role"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                            <option value="karyawan" {{ old('role') === 'karyawan' ? 'selected' : '' }}>Karyawan</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kata Sandi Awal</label>
                        <input type="password" name="password" placeholder="Minimal 6 karakter" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                    </div>

                    <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl text-sm transition cursor-pointer">
                        Simpan Akun Baru
                    </button>
                </form>

                {{-- Tabel Daftar Pengguna --}}
                <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200/70 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-800">Daftar Pengguna Terdaftar</h2>
                        <span class="text-xs text-slate-500">{{ $users->count() }} akun</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                                    <th class="py-3 px-4">NIP & Nama</th>
                                    <th class="py-3 px-4">Jabatan & Email</th>
                                    <th class="py-3 px-4">Role</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($users as $u)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4">
                                            <p class="font-semibold text-slate-800">{{ $u->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $u->nip ?? '-' }}</p>
                                        </td>
                                        <td class="py-3 px-4 text-xs">
                                            <p class="font-medium text-slate-700">{{ $u->position ?? '-' }}</p>
                                            <p class="text-slate-500">{{ $u->email }}</p>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span
                                                class="inline-block text-xs px-2.5 py-0.5 rounded-full font-medium {{ $u->role === 'admin' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">
                                                {{ ucfirst($u->role) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                            <button type="button" onclick='openEditModal(@json($u))'
                                                class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                                                Edit
                                            </button>

                                            @if ($u->id !== Auth::id())
                                                <form method="POST" action="{{ route('admin.employees.destroy', $u->id) }}"
                                                    class="inline-block"
                                                    onsubmit="return confirm('Yakin ingin menghapus akun {{ $u->name }}? Riwayat absensinya juga akan terhapus.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="text-xs bg-red-50 hover:bg-red-100 text-red-600 font-medium px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Edit Karyawan --}}
    <div id="edit-modal" class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-800">Edit Data Pengguna</h3>
                <button type="button" onclick="closeEditModal()"
                    class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">&times;</button>
            </div>

            <form id="edit-form" method="POST" class="space-y-3">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">NIP / ID Pegawai</label>
                    <input type="text" name="nip" id="edit-nip" required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="edit-name" required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Email Login</label>
                    <input type="email" name="email" id="edit-email" required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Jabatan / Divisi</label>
                    <input type="text" name="position" id="edit-position" required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Hak Akses (Role)</label>
                    <select name="role" id="edit-role"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                        <option value="karyawan">Karyawan</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Reset Kata Sandi (Opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengganti sandi"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeEditModal()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const modal = document.getElementById('edit-modal');
        const editForm = document.getElementById('edit-form');

        function openEditModal(user) {
            editForm.action = `/admin/employees/${user.id}`;
            document.getElementById('edit-nip').value = user.nip || '';
            document.getElementById('edit-name').value = user.name || '';
            document.getElementById('edit-email').value = user.email || '';
            document.getElementById('edit-position').value = user.position || '';
            document.getElementById('edit-role').value = user.role || 'karyawan';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
    <x-change-password-modal />
@endpush