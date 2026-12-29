# Otoritas superadmin: impor NIM, verifikasi massal, ekspor — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Superadmin dapat memverifikasi pendaftar lewat impor daftar NIM dan centang massal, serta mengekspor daftar pemilih ke Excel.

**Architecture:** Satu controller baru khusus superadmin dan satu kelas bantu untuk membaca/menulis lembar kerja (.xlsx via ZipArchive, .csv). Logika "jadikan terverifikasi" dipindah ke model `Mahasiswa` agar Verif satuan, massal, dan impor memakai aturan yang sama. UI ditambahkan ke halaman Mahasiswa yang sudah ada, hanya tampil untuk superadmin.

**Tech Stack:** Laravel 13, PHPUnit (SQLite memori), JavaScript biasa (tanpa build).

**Spec:** `docs/superpowers/specs/2026-12-29-otoritas-superadmin-verifikasi-ekspor-design.md`

## Global Constraints
- Rute baru hanya untuk peran `superadmin`; admin dan sekre mendapat 403.
- Tidak menambah paket composer.
- Ekspor tidak memuat pilihan calon / data tabel `suaras`.
- Status `voted` tidak pernah diubah.
- NIM pemilih = tepat 10 digit.
- Teks UI berbahasa Indonesia.

## Review Focus
- File impor tanpa satu pun NIM 10 digit → pesan jelas "Tidak ada NIM 10 digit di file", tidak ada perubahan.
- NIM di Excel tersimpan sebagai angka ilmiah (`2.505551057E+9`) → tetap terbaca sebagai `2505551057`.
- NIM yang sama muncul dua kali di file → dihitung sekali.
- Konfirmasi impor dikirim dengan NIM yang sudah berubah status sejak pratinjau (mis. sudah memilih) → dilewati, tidak diubah.
- File bukan .xlsx/.csv atau > 2 MB → ditolak dengan pesan validasi.

---

### Task 1: Aturan verifikasi di model + verifikasi massal

**Files:**
- Modify: `app/Models/Mahasiswa.php`, `app/Http/Controllers/MahasiswaController.php`, `routes/web.php`
- Create: `app/Http/Controllers/OtoritasSuperadminController.php`
- Test: `tests/Feature/OtoritasSuperadminTest.php`

**Interfaces:**
- Produces: `Mahasiswa::bisaDiverifikasiOtomatis(): bool` (status terdaftar dan tidak ditolak), `Mahasiswa::tandaiTerverifikasi(): void` (status, verified_at, hapus alasan_tolak/ditolak_at, simpan).
- Produces: `PUT admin/mahasiswa/verif-massal` body `ids[]` → teks "N pendaftar diverifikasi."

- [ ] Tes: `test_superadmin_memverifikasi_banyak_sekaligus` (3 terdaftar + 1 voted dikirim → 3 terverifikasi, voted tetap voted, respon memuat "3 pendaftar diverifikasi"); `test_admin_dan_sekre_tidak_bisa_verifikasi_massal` (403, status tetap).
- [ ] Jalankan, pastikan gagal (404 rute).
- [ ] Implementasi; `MahasiswaController::verif` memakai `tandaiTerverifikasi()`. Massal memverifikasi pendaftar berstatus terdaftar (termasuk yang ditolak bila superadmin mencentangnya).
- [ ] Tes lulus + seluruh suite hijau. Commit.

### Task 2: Pembaca daftar NIM + impor dua langkah

**Files:**
- Create: `app/Support/Lembar.php`
- Modify: `OtoritasSuperadminController.php`, `routes/web.php`
- Test: `tests/Feature/OtoritasSuperadminTest.php`, `tests/Unit/LembarTest.php`

**Interfaces:**
- Produces: `Lembar::nimDariFile(UploadedFile $file): array` (daftar NIM 10 digit unik, urut kemunculan); `Lembar::nimDariTeks(string $isi): array`.
- Produces: `POST admin/mahasiswa/impor` (field `berkas`) → JSON `{cocok:[{nim,nama}], belum_daftar:[nim], tidak_dikenal:[nim], dilewati:[{nim,nama,alasan}]}`; `PUT admin/mahasiswa/impor` (field `nim[]`) → teks "N pendaftar diverifikasi lewat impor."

- [ ] Tes unit: CSV dengan kolom bebas, pemisah `,`/`;`, NIM ganda, angka ilmiah, NIM 9 digit diabaikan; .xlsx buatan tes (ZipArchive, sharedStrings + angka) terbaca.
- [ ] Tes fitur: pratinjau mengelompokkan 4 kategori dengan benar dan tidak mengubah status; konfirmasi hanya memverifikasi yang masih `bisaDiverifikasiOtomatis()`; file tanpa NIM → 422 dengan pesan; file .txt / >2 MB → 422; admin 403 di kedua rute.
- [ ] Jalankan, pastikan gagal.
- [ ] Implementasi. Baca .xlsx: buka zip, ambil `xl/sharedStrings.xml` dan semua `xl/worksheets/sheet*.xml`, kumpulkan teks sel. Bila `ZipArchive` tidak ada, .xlsx ditolak dengan pesan "Simpan sebagai CSV".
- [ ] Tes lulus + suite hijau. Commit.

### Task 3: Ekspor pemilih

**Files:**
- Modify: `app/Support/Lembar.php`, `OtoritasSuperadminController.php`, `routes/web.php`
- Test: `tests/Feature/OtoritasSuperadminTest.php`

**Interfaces:**
- Produces: `Lembar::xlsx(array $baris): string` (biner .xlsx; semua sel teks, baris pertama tebal); `GET admin/mahasiswa/ekspor` → unduhan `pemilih-YYYYMMDD-HHmm.xlsx` (atau `.csv` titik koma bila zip tidak ada).
- Kolom: No, NIM, Nama, Prodi, Status (Terdaftar / Ditolak / Terverifikasi / Sudah memilih), Tanggal daftar, Tanggal verifikasi.

- [ ] Tes: unduhan berisi NIM dan status yang benar (dibaca balik dengan `Lembar::nimDariFile`), tidak memuat nama calon; admin 403.
- [ ] Jalankan, pastikan gagal. Implementasi. Lulus + suite hijau. Commit.

### Task 4: Antarmuka di halaman Mahasiswa

**Files:**
- Modify: `resources/views/admin/mahasiswa/index.blade.php`, `MahasiswaController::data`, `public/css/musma.css`
- Test: `tests/Feature/OtoritasSuperadminTest.php`

- [ ] Tes: superadmin melihat "Impor daftar NIM", "Ekspor pemilih", dan kotak centang `name="pilih[]"` pada baris terdaftar; admin tidak melihat ketiganya.
- [ ] Implementasi: bilah alat superadmin (Impor, Ekspor, Pilih semua yang belum dicek, Verifikasi yang dipilih (n)); dialog pratinjau impor dengan 4 kelompok dan tombol "Verifikasi N pendaftar".
- [ ] Suite hijau; cek tampilan di browser (desktop dan lebar 390 px). Commit.
