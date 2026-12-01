# Dokumentasi Visualisasi & Analitik Data Operasi

## 1. Ringkasan
Pengembangan modul **Rekap & Analitik Operasi** pada rute `/jadwal-operasi/rekap` untuk memvisualisasikan kinerja kamar bedah secara menyeluruh dari tabel `booking_operasi`, `operasi`, `laporan_operasi`, dan `ruang_ok`.

## 2. Metrik & Visualisasi Utama
1. **Kartu KPI Eksekutif**:
   - **Realisasi Operasi**: Total tindakan terlaksana dengan pemisahan eksplisit **Ranap**, **Ralan Poliklinik (Poli)**, dan **Ralan IGD** (mengecualikan registrasi `Batal`/`Belum`).
   - **Jadwal Booking OK**: Total jadwal beserta rincian status (`Selesai`, `Proses`, `Menunggu`).
   - **Kelengkapan Laporan & PA**: Persentase kelengkapan `laporan_operasi` terhadap realisasi serta rasio Permintaan Patologi Anatomi (`permintaan_pa = 'Ya'`).
   - **Durasi Aktual & Jam Sibuk**: Rata-rata durasi aktual (`laporan_operasi`) dibanding durasi rencana (`booking_operasi`) serta jam puncak jadwal.
2. **Grafik Interaktif (Tab Analitik & Grafik)**:
   - **Tren Volume Operasi**: Granularitas adaptif (harian jika $\le 45$ hari, bulanan jika $> 45$ hari) membandingkan Realisasi vs Booking.
   - **Funnel Kepatuhan Alur**: Booking $\to$ Realisasi $\to$ Laporan Operasi + rasio Permintaan PA.
   - **Utilisasi Ruang OK**: Horizontal bar chart + tabel total jam pemakaian & share per ruang kamar bedah.
   - **Distribusi Jam Sibuk**: Frekuensi jam mulai operasi (07:00–22:00).
   - **Kinerja Top 10 Dokter Operator**: Stacked horizontal bar chart berdasarkan kategori pembedahan (`Khusus`, `Besar`, `Sedang`, `Kecil`, `Lainnya`).
   - **Jenis & Dokter Anestesi**: Doughnut chart distribusi metode anestesi (dengan normalisasi input teks SIMRS) + peringkat beban kerja DPJP Anestesi.
   - **Top 10 Paket Operasi & Proporsi Kategori**.
3. **Efisiensi Waktu & Analitik Finansial (Tab Efisiensi & Finansial — Tahap 2)**:
   - **Durasi Rencana vs Aktual (*Planned vs Actual*)**: Grouped bar chart & tabel variansi menit, *On-Time Rate*, dan *Overrun Rate* per kategori (memfilter durasi valid 5–720 menit).
   - **Heatmap Kepadatan Jadwal (Hari $\times$ Jam)**: Matriks visual Senin–Minggu pukul 07:00–21:00 beserta slot terpadat dan hari tersibuk.
   - **Analitik Finansial Kamar Bedah**: Total pendapatan & rata-rata billing/operasi, tren pendapatan adaptif (harian/bulanan), komposisi 5 komponen biaya (Jasa Operator, Sewa OK & Alat/Sarpras, Jasa Anestesi, Jasa Asisten & Perawat OK, Bagian RS), serta **Pareto Top 10 Paket Penyumbang Pendapatan Terbesar**.
4. **Cetak PDF Data Resmi (DomPDF)**:
   - Format landscape A4 formal lengkap dengan kop RS (`reports.partials.header`), tabel operasional, efisiensi durasi, komposisi biaya, Top 10 Pareto pendapatan, dan tanda tangan **Koordinator Unit SIMRS** (`reports.partials.signature`).

## 3. Berkas Terkait
- Repositori: `app/Repository/OperationAnalyticsRepository.php`
- Komponen Livewire: `app/Livewire/OperationSchedule/Recap.php`
- Tampilan Blade: `resources/views/pages/operation-schedule/recap.blade.php`
- Template PDF: `resources/views/reports/operation-recap-pdf.blade.php`
- Automated Test: `tests/Feature/OperationAnalyticsTest.php`
