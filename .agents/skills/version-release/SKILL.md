---
name: version-release
description: >-
  Wajib dipakai setiap kali merilis versi baru (patch, minor, major) pada Dashboard SIMRS. Memastikan entri version.json memiliki label versi (badge/type) dan deskripsi (title + changeLog), lalu commit, tag, dan push agar GitHub Release otomatis terbuat.
---

# Version Release Guide

## Aturan
- Entri baru ditaruh **paling atas** `version.json` (versi aktif = indeks 0).
- Setiap entri **wajib** memiliki: `version`, `date`, `title` (deskripsi singkat rilis), `badge` (label), `type`, `changeLog` (daftar deskripsi perubahan).
- Label & tipe:
  | type | badge | Kapan |
  |---|---|---|
  | `patch` | `Patch Release` | Perbaikan bug |
  | `minor` | `Minor Release` | Fitur baru kompatibel |
  | `major` | `Major Release` | Perubahan besar/breaking |
- `title` diawali label, mis. `Minor Release: Ringkasan fitur`.
- `changeLog` berbahasa Indonesia, satu kalimat ringkas per perubahan, berorientasi pada manfaat pengguna akhir.
- **Keamanan & Privasi Changelog**: Karena `version.json` tampil publik di halaman Login & GitHub Release, **dilarang** mencantumkan detail sensitif (nama tabel/kolom DB, endpoint API/webhook internal, nama class/service/file/command, mekanisme keamanan/kriptografi internal, rincian teknis *root-cause* bug, atau angka data riil RS).

## Langkah
1. Naikkan versi semantik & tambah entri di `version.json`.
2. Sesuaikan: badge + tabel riwayat `README.md`, serta tes yang memuat nomor versi (`tests/Feature/ChangeLogTest.php`, `LoginTest.php`).
3. Jalankan `php artisan test tests/Feature/ChangeLogTest.php tests/Feature/LoginTest.php`.
4. `git add -A; git commit -m "feat: release vX.Y.Z - ringkasan"; git tag vX.Y.Z; git push origin main --tags`.
5. GitHub Actions `auto-release.yml` membuat **GitHub Release** (bukan hanya tag) untuk setiap versi di `version.json` yang belum punya Release (dicek via Release, bukan tag), bernama `vX.Y.Z - <title>` dengan isi dari `scripts/generate-release-notes.php <versi>` (label + deskripsi + changelog). Versi lama tanpa Release otomatis di-backfill. Verifikasi di halaman Releases GitHub.
