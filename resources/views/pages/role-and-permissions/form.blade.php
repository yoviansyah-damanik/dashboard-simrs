<div class="p-6 space-y-4 sm:p-7 max-h-[78vh] overflow-y-auto">
    <x-form.input type="text" wire:model.blur="name" :error="$errors->first('name')" block label="Nama Peran (Role)" />

    <div class="space-y-3">
        {{-- Permission Header, Counter, Search, & Master Toggle --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
            <div class="flex items-center gap-2">
                <p class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">Matriks Hak Akses</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 tabular-nums">
                    {{ count($permissions) }} / {{ $totalPermissionsCount }} dipilih
                </span>
            </div>

            <div class="flex items-center gap-1.5">
                <button type="button" wire:click="selectAllPermissions"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-500/10 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-400 hover:text-white transition cursor-pointer">
                    Pilih Semua
                </button>
                <button type="button" wire:click="clearAllPermissions"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-500/10 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white transition cursor-pointer">
                    Kosongkan
                </button>
            </div>
        </div>

        {{-- Search Permission Input --}}
        <div class="relative">
            <input type="text" wire:model.live.debounce.250ms="permissionSearch"
                placeholder="Cari modul atau nama hak akses (mis. laboratory, patient, sirs)..."
                class="w-full pl-9 pr-3 py-2 bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-emerald-500 outline-none">
            <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                <span class="icon-[solar--magnifer-bold-duotone] text-sm"></span>
            </div>
        </div>

        {{-- Grouped Permissions Grid --}}
        <div class="space-y-3">
            @forelse ($filteredGroups as $group => $groupPermissions)
                @php
                    $allChecked = count(array_intersect($groupPermissions, $permissions)) === count($groupPermissions);
                @endphp
                <div class="bg-slate-50 dark:bg-slate-800/50 rounded-2xl p-4 border border-slate-200/70 dark:border-slate-700/70">
                    <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-slate-200/60 dark:border-slate-700/60">
                        <p class="text-[11px] font-black text-slate-700 dark:text-white uppercase tracking-wider">
                            {{ str_replace(['_', '-'], ' ', $group) }}
                        </p>
                        <label class="flex items-center gap-1.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase cursor-pointer select-none">
                            <input type="checkbox"
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                wire:click="togglePermissionGroup('{{ $group }}', {{ $allChecked ? 'false' : 'true' }})"
                                @checked($allChecked)>
                            <span>Pilih Grup</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach ($groupPermissions as $permission)
                            <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer hover:text-emerald-600 dark:hover:text-emerald-400 transition">
                                <input type="checkbox" wire:model.live="permissions" value="{{ $permission }}"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="font-mono text-[11px]">{{ $permission }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 italic text-center py-4">Tidak ada hak akses yang cocok dengan pencarian.</p>
            @endforelse
        </div>

        @error('permissions')
            <div class="mt-1 text-xs text-rose-500">{{ $message }}</div>
        @enderror
    </div>

    <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100 dark:border-slate-800">
        <button type="button" x-on:click="$dispatch('toggle-role-form-modal')"
            class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer">
            Batal
        </button>
        <button type="button" wire:click="save" wire:loading.attr="disabled"
            class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition cursor-pointer disabled:opacity-60">
            <span wire:loading.remove wire:target="save">{{ $roleId ? 'Simpan Perubahan' : 'Tambah Peran' }}</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>
</div>
