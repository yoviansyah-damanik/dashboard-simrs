# Laporan Penggunaan Kamar (Counter) Rawat Inap

Modul monitoring dan rekapitulasi penggunaan kamar / tempat tidur (*bed*) pada instalasi rawat inap berbasis frekuensi pemakaian (*counter*), durasi rawatan (*LOS/Bed-Days*), dan tingkat okupansi tempat tidur.

## Fitur Utama
1. **Navigasi & Penamaan**:
   - Menu Sidebar: `Rawat Inap -> Laporan Rawat Inap` (sebelumnya *Laporan Pasien*).
   - Breadcrumb: `Rawat Inap / Laporan Rawat Inap`.
   - Tab khusus: `Penggunaan Kamar (Counter)`.
2. **Kartu Metrik KPI Eksekutif**:
   - Total Kapasitas Kamar / Tempat Tidur (TT) aktif.
   - Total Frekuensi Pemakaian Kamar (*Counter*).
   - Total Hari Perawatan Pasien (*Bed-Days*).
   - Rata-rata ALOS Kamar (*Average Length of Stay* per pemakaian).
   - Status Real-time TT (Jumlah TT `ISI` vs `KOSONG` dan persentase okupansi).
3. **Agregasi Sebaran per Kelas Perawatan**:
   - Pemetaan kapasitas, pemakaian (*counter*), hari rawat, rata-rata lama hari, dan status keterisian untuk setiap kelas (VVIP, VIP, Kelas 1, Kelas 2, Kelas 3, HCU, ICU, Isolasi).
4. **Tabel Rincian Kamar & Sorting Interaktif**:
   - Menampilkan Kode Kamar, Bangsal, Kelas, Tarif per Hari, Status Terkini, Counter Pemakaian, Pasien Unik, Hari Rawat, ALOS, Pasien Masih Dirawat, Pasien Sudah Pulang, Estimasi Biaya Kamar, dan Proporsi Utilisasi (%).
   - Mendukung penyortiran interaktif kolom: Counter, Kode Kamar, Bangsal, Kelas, dan Hari Rawat.
5. **Modal Riwayat Pasien (Drill-Down)**:
   - Menampilkan daftar pasien yang pernah menempati kamar terpilih pada periode yang aktif lengkap dengan No. Rawat, No. RM, Nama Pasien, Jenis Kelamin, Penjamin, Status Kedinasan (TNI/POLRI/Umum), Tanggal Masuk/Keluar, Lama Hari, DPJP Ranap, dan Biaya Kamar.
   - Menggunakan class modifier modal `!mt-0`.
6. **Ekspor Dokumen**:
   - **Cetak PDF Data**: Server-side DomPDF landscape A4 formal dengan kop surat RS resmi (`inpatient-room-counter-pdf.blade.php`).
   - **Ekspor Excel**: Spreadsheet multi-sheet (*Penggunaan Kamar*, *Sebaran Kelas*, *Sebaran Bangsal*).

## File Terkait
- Controller / Livewire: `app/Livewire/Inpatient/Report.php`
- Repository: `app/Repository/InpatientReportRepository.php`
- Blade View: `resources/views/pages/inpatient/report.blade.php`
- Template PDF: `resources/views/reports/inpatient-room-counter-pdf.blade.php`
- Testing: `tests/Feature/InpatientRoomCounterTest.php`
