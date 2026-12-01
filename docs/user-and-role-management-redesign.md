# Redesain & Perbaikan Manajemen Pengguna (`/manajemen-pengguna`) & Hak Akses (`/hak-akses`)

## Ringkasan Perbaikan Fungsional

### 1. Manajemen Pengguna (`/manajemen-pengguna`)
- **Fix Fatal Bug Edit Pengguna**: Memperbaiki aturan validasi `password` pada `App\Livewire\Users\Create` dari konkatenasi string `'nullable|' . Password::...` menjadi format array `['nullable', Password::min(8)->mixedCase()->numbers()]`.
- **Fix Validasi Email Internal**: Mengubah validasi `'email:dns'` menjadi `'email'` agar alamat email lokal/intranet RS dapat disimpan tanpa ketergantungan DNS eksternal.
- **Perbaikan Paginasi & Pencarian**: Menambahkan trait `WithPagination` + auto-reset halaman saat filter berubah, menghapus `->limit($limit)` sebelum `->paginate($limit)`, memperluas pencarian ke `username`, `name`, `email`, dan `as`, serta menambahkan filter status (`semua` / `aktif` / `nonaktif`).
- **Default Peran & Status Aktif**: Memastikan pembuatan pengguna otomatis menyetel `is_active = true`, memuat ulang daftar peran terbaru saat modal dibuka, dan memvalidasi `role` dengan `exists:roles,name`.
- **Proteksi Akun Sendiri**: Mencegah pengguna menghapus atau menonaktifkan akun yang sedang dipakai login (baik di sisi UI maupun server).

### 2. Peran & Hak Akses (`/hak-akses`)
- **Sinkronisasi Cache Spatie**: Memanggil `PermissionRegistrar::forgetCachedPermissions()` pada operasi `create`, `update`, dan `delete` di `RoleAndPermissionRepository`, serta menetapkan `'guard_name' => 'web'`.
- **Perbaikan Paginasi**: Menambahkan `WithPagination` + auto-reset halaman dan menghapus `->limit($limit)` sebelum `->paginate($limit)`.
- **Kontrol Hak Akses Interaktif**: Menambahkan pencarian izin secara *live*, tombol cepat **Pilih Semua** / **Kosongkan**, penghitung izin terpilih (`X / Y dipilih`), dan toggle per grup modul.
- **Proteksi Anti-Lockout**: Mencegah penghapusan peran yang sedang digunakan oleh akun yang login.

## Ringkasan Redesain UI
- Header eksekutif modern dengan navigasi silang antara `/manajemen-pengguna` dan `/hak-akses`.
- 4 kartu KPI ringkasan di masing-masing halaman (Total Pengguna/Aktif/Nonaktif/Total Peran; Total Peran/Total Izin/Grup Modul/Pengguna Terkait).
- Bilah pencarian & filter cerdas dengan tombol Reset, tabel modern ber-avatar inisial / progress bar cakupan hak akses, dukungan Dark Mode penuh, dan semua modal menggunakan class `!mt-0`.
