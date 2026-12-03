# Penyesuaian API Terapi — Antrean Online

## Perubahan API Terapi yang Disesuaikan
1. **Ringkasan Bulanan (`GET /api/v1/bpjs/antrean/report`)**:
   - Struktur `utilization` digantikan oleh `registration_coverage` (`total_registrations`, `with_queue`, `without_queue`, `with_queue_percent`, `without_queue_percent`) serta menyertakan `data_coverage` dan `processing_time`.
   - `OnlineQueueComplianceRepository::getSummary()` kini membaca `registration_coverage` (dengan fallback `utilization` untuk kompatibilitas mundur) dan menampilkannya pada halaman `/mutu/kepatuhan-antrean`.
2. **Endpoint Baru `GET /api/v1/bpjs/antrean/report/registration-without-queue`**:
   - Ditambahkan pada `TerapiAntreanApiClient::getRegistrationWithoutQueue()` dan `OnlineQueueComplianceRepository::getRegistrationsWithoutQueue()`.
   - Disajikan pada tab baru **Registrasi Tanpa Antrean** (`RegistrationWithoutQueueTab`) lengkap dengan 4 KPI cakupan, filter alasan interaktif, ringkasan per poliklinik, dan tabel berpaginasi.
3. **Pembaruan Breakdown Poliklinik & Dokter (`/poly-doctor`)**:
   - Menampilkan kolom kepesertaan **Peserta JKN** vs **Non JKN**, jumlah antrean **Batal**, fallback kode BPJS bila nama lokal `null`, serta baris **Akumulasi Total**.
   - `getDailyTrend()` kini turut menjumlahkan kanal `other` agar konsisten dengan total API Terapi.
