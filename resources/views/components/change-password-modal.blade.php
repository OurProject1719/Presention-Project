@php
    $hasPasswordErrors = $errors->updatePassword->any();
@endphp

<div id="change-password-modal" onclick="if(event.target === this) closePasswordModal()"
    class="fixed inset-0 z-50 {{ $hasPasswordErrors ? 'flex' : 'hidden' }} items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="h-1.5 bg-gradient-to-r from-rakit-blue to-rakit-green"></div>

        <form method="POST" action="{{ route('password.update') }}" class="p-5 sm:p-6 space-y-4">
            @csrf

            <div>
                <h3 class="text-base font-bold text-rakit-navy">Ubah Kata Sandi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Gunakan minimal 6 karakter untuk keamanan akun Anda</p>
            </div>

            {{-- Kotak Peringatan Error di Dalam Modal --}}
            @if ($hasPasswordErrors)
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-600 font-medium space-y-1">
                    @foreach ($errors->updatePassword->all() as $err)
                        <p>• {{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Lama <span class="text-red-500">*</span></label>
                <input type="password" name="current_password" required
                    placeholder="Masukkan kata sandi saat ini"
                    class="w-full rounded-xl border {{ $errors->updatePassword->has('current_password') ? 'border-red-400 bg-red-50/30' : 'border-slate-300' }} px-3.5 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru <span class="text-red-500">*</span></label>
                <input type="password" name="password" required minlength="6"
                    placeholder="Minimal 6 karakter"
                    class="w-full rounded-xl border {{ $errors->updatePassword->has('password') ? 'border-red-400 bg-red-50/30' : 'border-slate-300' }} px-3.5 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ulangi Kata Sandi Baru <span class="text-red-500">*</span></label>
                <input type="password" name="password_confirmation" required minlength="6"
                    placeholder="Ketik ulang kata sandi baru"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs sm:text-sm focus:border-rakit-blue focus:outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closePasswordModal()"
                    class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-rakit-blue hover:bg-rakit-blue-dark text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
                    Simpan Kata Sandi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openPasswordModal() {
        const modal = document.getElementById('change-password-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closePasswordModal() {
        const modal = document.getElementById('change-password-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }
</script>