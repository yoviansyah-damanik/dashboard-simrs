# Dokumentasi Redesain `/ralan`, Grafik `/pendaftaran/rekap`, & Pengembangan Modul Laboratorium

## 1. Ringkasan Perubahan
1. **Redesain `/ralan`** (`app/Livewire/Outpatient/Index.php`, `resources/views/pages/outpatient/index.blade.php`, `resources/views/components/outpatient-item.blade.php`):
   - Header eksekutif, pintasan tanggal cepat, panel *Filter Lanjutan* lipat, tombol Reset, perbaikan sumber filter `Jenis Pasien`, dan kartu item ber-dark mode penuh.
2. **Redesain Grafik Mode `/pendaftaran/rekap?mode=grafik`** (`app/Livewire/RegisteredPatient/Chart.php`, `resources/views/pages/registered-patient/chart.blade.php`, `resources/views/pages/registered-patient/recap.blade.php`):
   - Pengelompokan 3 seksi grafik modern (Layanan & Demografi, Unit/DPJP/Penjamin, Kedinasan TNI & POLRI), palet warna terkurasi, horizontal bar Top 12 untuk label panjang, dan Chart.js anti-error (`animation: false`, `safeDestroy`).
3. **Modal Detail Lab di `/laboratorium`** (`app/Repository/LaboratoryRepository.php::getExamDetail`, `app/Livewire/Laboratory/Index.php`, `resources/views/pages/laboratory/index.blade.php`):
   - Klik kartu pemeriksaan membuka modal (`!mt-0`) berisi identitas pasien, tim lab, timeline order $\to$ sampel $\to$ hasil beserta TAT (menit), diagnosa klinis, serta tabel parameter hasil & flag abnormal.
4. **Data Sampel & TAT di `/laboratorium/rekap`** (`LaboratoryRepository::getSampleAnalytics`, `resources/views/pages/laboratory/recap.blade.php`):
   - Panel analitik sampel `permintaan_lab`: total permintaan, sampel diambil (%), hasil selesai (%), TAT order $\to$ sampel, TAT sampel $\to$ hasil, dan total TAT rata-rata, ditambah pemisahan Ralan Poli vs IGD.
5. **Halaman Baru Nilai Kritis Laboratorium (`/laboratorium/nilai-kritis`)**:
   - Komponen `app/Livewire/Laboratory/CriticalValues.php`, view `resources/views/pages/laboratory/critical-values.blade.php`, menu sidebar `Nilai Kritis Lab`, modal detail (`!mt-0`), dan Cetak PDF Data Resmi (`resources/views/reports/laboratory-critical-pdf.blade.php`) bertanda tangan **Koordinator Unit SIMRS**.
