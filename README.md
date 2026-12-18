# Web Musyawarah Mahasiswa Teknik 2026
Rujukan alur: https://github.com/RuneSong-ctrl/pemira-teknik-2025

``` bash
# install dependencies
$ composer install

# env
$ cp .env.example .env

# generate key
$ php artisan key:generate

# letakkan data rahasia (tidak ikut git)
#   database/seeders/data/dpt.csv   -> nim,nama
#   database/seeders/data/staf.csv  -> nim,nama,peran,sandi

# run migration + seeder (peran, prodi, DPT, akun staf)
$ php artisan migrate --seed

# link foto calon
$ php artisan storage:link

# run dev server
$ php artisan serve
```

Pemilihan Ketua SMFT & BPMFT Fakultas Teknik Universitas Udayana (Laravel 13, PHP 8.4, MySQL/SQLite).

Aplikasi pemilihan lokal (Laravel 13, PHP 8.4). **Alur backend disamakan dengan repositori rujukan**
(RuneSong-ctrl/Pemira-teknik-2025) dengan tampilan baru. Jangan ubah alurnya.

## Alur
```
DPT (tabel users: nim + nama, password kosong, diisi seeder)
  → mahasiswa daftar di /register (NIM, sandi, foto dokumen) → status "terdaftar"
  → admin/sekre verifikasi → "terverifikasi"
  → login lalu pilih 1 SMFT + 1 BPMFT di beranda → "voted"
```
- Jadwal **diatur sendiri di `.env`** (WITA), tanpa mengubah kode:
  `MUSMA_REGISTRASI_MULAI`, `MUSMA_REGISTRASI_TUTUP`, `MUSMA_VOTING_MULAI`, `MUSMA_VOTING_TUTUP`
  (format `2026-01-07 06:00:00`). Setelah diubah jalankan `php artisan config:clear`. Default: registrasi
  1–6 Januari 2026, voting 7 Januari 2026 06.00–18.00. Voting dipaksa di server; registrasi hanya tampil di popup
  Alur dan hitung mundur (tidak memblokir `/register`, seperti repo).
- Login memakai **NIM**; dibatasi 5 percobaan/menit per kombinasi NIM + IP.
- Peran: `superadmin`, `admin`, `sekre`, `mahasiswa`.
  - `superadmin`: semua kuasa admin, ditambah tambah/ubah/hapus calon, batalkan verifikasi yang keliru,
    dan hapus pendaftar terverifikasi. Hanya dibuat dari server (`php artisan musma:admin <NIM> --role=superadmin`).
  - `admin`: verifikasi/hapus pendaftar baru, reset sandi pemilih menjadi NIM, reset absen, ubah peran.
  - `sekre`: verifikasi/hapus pendaftar baru, lihat calon, absen, dan dashboard.
  Tabel `roles` / `model_has_roles` kompatibel dengan Spatie Permission (di sini memakai implementasi mini;
  boleh diganti `composer require spatie/laravel-permission`).
- Suara disimpan di `suaras (mahasiswa_id, calon_id)` — **terhubung ke pemilih** seperti repositori (tidak rahasia).
- Hapus pendaftar di admin: password dikosongkan dan peran dihapus sehingga NIM bisa mendaftar ulang.
- Lupa password pemilih: halaman `/bantuan` berisi tautan Telegram panitia; admin menekan **Reset sandi** di menu
  Mahasiswa sehingga password menjadi NIM.

## Menjalankan (Laragon, SQLite)
```bash
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```
Seeder membuat peran, prodi, (lokal) akun demo, dan **DPT asli** dari `database/seeders/data/dpt.csv`
(kolom `nim,nama`; 7.550 mahasiswa Sarjana angkatan 2019–2026, semua status). DPT masuk ke `users(nim, name)` tanpa
password, seperti repositori. Seeder DPT aman diulang (`php artisan db:seed --class=DptSeeder`) dan tidak menimpa data.
NIM boleh 10 digit (2019–2025, kode prodi digit 5–7) atau 12 digit (2026, kode prodi 5 digit); keduanya dibaca
dengan rumus repo `substr(nim, 4, -3)`. `dpt.csv` berisi data pribadi: tidak ikut git (`.gitignore`).

## Akun
- `php artisan migrate:fresh --seed` hanya membuat peran, prodi, DPT (`data/dpt.csv`), dan akun staf dari
  `database/seeders/data/staf.csv` (kolom `nim,nama,peran,sandi`; peran `superadmin`, `admin`, atau `sekre`). Kedua CSV tidak ikut git.
- Daftar akun staf dan sandi awalnya ada di `akun-staf-musma.xlsx` (rahasia, tidak ikut git).
- Staf (superadmin/admin/sekre) mengganti sandi sendiri lewat menu **Ganti sandi** (`/admin/sandi`): sandi lama wajib benar, sandi baru
  minimal 8 karakter dan berbeda, 5 percobaan/menit, sesi di perangkat lain dikeluarkan. Mahasiswa tidak punya menu ini.
- Lupa sandi staf / tambah akun: `php artisan musma:admin <NIM> --nama="..." [--role=superadmin|admin|sekre]`.
- Bersihkan pendaftaran demo/uji coba: `php artisan musma:reset-pendaftaran` (ketik `HAPUS` untuk konfirmasi).
  Menghapus semua pendaftaran, suara, KTM, password, dan sesi pemilih; DPT, akun panitia, dan calon tetap.
  Ditolak selama masa voting.
- Data dummy (akun demo, calon contoh) tidak dibuat otomatis, dan seeder demo menolak berjalan di production.
  Untuk latihan/video saja: `php artisan db:seed --class=UserSeeder` lalu `php artisan db:seed --class=DemoSeeder`.

## Deploy ke server
1. `.env` server: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, koneksi MySQL, jadwal `MUSMA_*`.
2. `composer install --no-dev --optimize-autoloader`, `php artisan key:generate`, `php artisan migrate --force`,
   `php artisan db:seed --force`, `php artisan storage:link`, `php artisan optimize`.
3. Unggah `database/seeders/data/dpt.csv` manual (tidak ikut git), lalu `php artisan db:seed --class=DptSeeder --force`.
4. Buat akun staf (akun demo tidak dibuat di production). Sandi diketik tersembunyi, minimal 8 karakter:
   ```bash
   php artisan musma:admin <ID-ADMIN> --nama="Panitia Utama"
   php artisan musma:admin <ID-SEKRE> --nama="Sekretaris" --role=sekre
   ```
   Perintah yang sama dengan NIM yang sudah ada = ganti sandi/peran. Pakai ID yang bukan NIM di DPT.

## Bot Telegram lupa password (opsional)
Mahasiswa mengirim screenshot/file KTM + NIM + nama ke bot; panitia menerima KTM dan data DPT dengan tombol
**Reset ke NIM** / **Tolak**. Satu tekan langsung mereset dan memberi tahu mahasiswa. Akun panitia tidak bisa direset lewat bot.
1. Buat bot di @BotFather (`/newbot`), simpan token (rahasia).
2. `.env` server: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME` (tanpa @), `TELEGRAM_WEBHOOK_SECRET`
   (acak, minimal 16 karakter: `php -r 'echo bin2hex(random_bytes(24));'`), lalu `php artisan config:cache`.
3. `php artisan musma:telegram pasang`, buka bot, kirim `/id`, isi angka itu ke `TELEGRAM_ADMIN_IDS`
   (beberapa admin dipisah koma), lalu `php artisan config:cache`.
4. `php artisan musma:telegram` (cek status), `php artisan musma:telegram hapus` (matikan bot).

## Deploy otomatis (GitHub Actions)
Sama seperti repo rujukan: setiap push ke `main` menjalankan tes (`CI`), lalu `Deploy` lewat SSH (`appleboy/ssh-action`).
Isi di GitHub > Settings > Secrets and variables > Actions:
- **Secrets:** `HOST`, `USERNAME`, `PRIVATE_KEY`, `PORT` (mis. 22 atau 1945), `APP_PATH` (folder web di server).
- **Variables:** `DEPLOY_ENABLED` = `true` (selama belum diisi, deploy tidak berjalan).

## Keamanan
- Pilihan vote divalidasi server: harus tepat 1 calon SMFT dan 1 calon BPMFT yang ada (form yang diubah lewat Inspect ditolak).
- Jumlah suara (`/chart`, dashboard) dan pencarian DPT (`/calon/fetch`, hanya NIM persis) khusus panitia.
- Ubah peran khusus admin/superadmin; tidak bisa mengubah peran sendiri, dan peran superadmin tidak bisa diberikan lewat web.
- Batas laju: login 5 gagal/menit per NIM+IP dan 30 gagal/menit per IP; cek nama NIM 60/menit dan 1000/hari per IP;
  daftar 40/menit per IP; vote 10/menit per akun.
- Header keamanan (X-Frame-Options, nosniff, Referrer-Policy, HSTS di HTTPS).
- Production: `APP_DEBUG=false`, HTTPS, dan `SESSION_SECURE_COOKIE=true` di `.env`. Bila di belakang proxy/Cloudflare,
  isi `TRUSTED_PROXIES` agar batas per IP memakai IP asli.

## Tes
`php artisan test` (119 tes: login/throttle, registrasi, vote, admin, calon, peran, countdown, bot Telegram).
