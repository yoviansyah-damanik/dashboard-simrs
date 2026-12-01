<div class="p-6 space-y-4 sm:p-7">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-form.input type="text" wire:model.blur="username" :error="$errors->first('username')" block label="Nama Pengguna (Username)" />
        <x-form.input type="text" wire:model.blur="name" :error="$errors->first('name')" block label="Nama Lengkap" />
        <x-form.input type="email" wire:model.blur="email" :error="$errors->first('email')" block label="Email" />
        <x-form.input type="text" wire:model.blur="as" :error="$errors->first('as')" block label="Jabatan" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-form.select :items="$roles" wire:model.live="role" :error="$errors->first('role')" block label="Peran (Role)" />
        <x-form.input type="password" wire:model.blur="password" :error="$errors->first('password')" block
            :label="$userId ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi'" />
    </div>

    <p class="text-[11px] text-slate-400">
        Kata sandi minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.
    </p>

    <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100 dark:border-slate-800">
        <button type="button" x-on:click="$dispatch('toggle-create-user-modal')"
            class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer">
            Batal
        </button>
        <button type="button" wire:click="save" wire:loading.attr="disabled"
            class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition cursor-pointer disabled:opacity-60">
            <span wire:loading.remove wire:target="save">{{ $userId ? 'Simpan Perubahan' : 'Tambah Pengguna' }}</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>
</div>
