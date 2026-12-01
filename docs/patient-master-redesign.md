# Dokumentasi Redesain Halaman Data Master Pasien (`/pasien`)

## 1. Ringkasan
Redesain menyeluruh halaman direktori **Data Master Pasien** (`/pasien`) untuk meningkatkan keterbacaan, kecepatan pencarian, perlindungan privasi data medis, serta kepatuhan standar antarmuka dan pelaporan PDF resmi SIMRS.

## 2. Perubahan Utama
1. **4 Kartu KPI Eksekutif** (di-cache 5 menit via `PatientRepository::getSummaryStats()`):
   - Total Master Pasien & jumlah hasil terfilter aktif.
   - Pasien Baru Bulan Ini (`tgl_daftar`).
   - Komposisi Gender (Laki-laki vs Perempuan + *split progress bar*).
   - Kedinasan TNI/POLRI & cakupan kepesertaan BPJS.
2. **Smart Search & Collapsible Filter Panel**:
   - Pencarian No. RM, Nama Pasien, NIK, dan No. Peserta BPJS (mendukung pencarian substring untuk $\ge 3$ karakter & tombol clear cepat).
   - Panel filter lanjutan yang dapat dibuka/tutup (menghapus duplikasi dropdown Golongan TNI sebelumnya) disertai **Active Filter Chips** yang dapat dihapus satu per satu serta tombol **Reset**.
   - Auto `resetPage()` saat kriteria filter/pencarian berubah.
3. **Tabel Modern & Mode Sensor Privasi**:
   - Header kolom *sortable* (`No. RM`, `Identitas Pasien`, `Tgl Lahir`, `Tgl Daftar`).
   - Avatar inisial warna gender, badge L/P, badge penjamin, dan badge kedinasan TNI/POLRI.
   - Tombol toggle **Sensor Privasi** untuk menyamarkan No. RM, Nama, dan NIK secara instan di layar, ekspor CSV, maupun cetak PDF.
   - Modal detail klinis pasien menggunakan modifier `!mt-0`.
4. **Cetak PDF Data Resmi (DomPDF)**:
   - Template `patient-pdf.blade.php` landscape A4 formal dengan kop RS, informasi filter & status mode privasi, serta tanda tangan **Koordinator Unit SIMRS**.

## 3. Berkas Terkait
- `app/Repository/PatientRepository.php`
- `app/Livewire/Patient/Index.php`
- `resources/views/pages/patient/index.blade.php`
- `resources/views/reports/patient-pdf.blade.php`
- `tests/Feature/PatientIndexTest.php`
