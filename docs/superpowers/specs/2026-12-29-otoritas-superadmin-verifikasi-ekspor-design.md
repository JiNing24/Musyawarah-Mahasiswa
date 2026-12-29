# Otoritas superadmin: impor NIM, verifikasi massal, ekspor pemilih

Disetujui pemilik proyek, 29 Desember 2026.

## Tujuan
Superadmin bisa memverifikasi pemilih tanpa bergantung pada admin, sebagai
antisipasi admin yang curang atau lalai mengecek. Superadmin juga bisa
mengunduh daftar pemilih.

## Yang dibangun (semua di menu Mahasiswa, khusus superadmin)
1. **Impor daftar NIM** (file .xlsx atau .csv). Sebelum dijalankan, web
   menampilkan ringkasan:
   - cocok: pendaftar berstatus terdaftar, belum ditolak → akan diverifikasi
   - belum mendaftar: NIM ada di DPT tetapi belum mendaftar → tidak diubah
   - tidak dikenal: NIM tidak ada di DPT → tidak diubah
   - dilewati: sudah terverifikasi, sudah memilih, atau sedang ditolak
   Verifikasi baru berjalan setelah superadmin menekan konfirmasi.
2. **Verifikasi massal**: kotak centang di baris yang belum diverifikasi,
   "Pilih semua yang belum dicek", tombol "Verifikasi yang dipilih".
3. **Ekspor pemilih** ke Excel (.xlsx): No, NIM, Nama, Prodi, Status,
   Tanggal daftar, Tanggal verifikasi. Tanpa pilihan calon.

## Batasan
- Admin dan sekre tetap Verif/Tolak satu per satu; rute baru 403 untuk mereka.
- Tidak ada pustaka baru (server tidak perlu `composer install` paket baru).
  .xlsx dibaca/ditulis dengan ZipArchive; bila ekstensi zip tidak ada,
  impor menerima .csv saja dan ekspor berupa .csv (pemisah titik koma).
- Ekspor tidak boleh memuat pilihan suara (rahasia pemilih).
- Status "voted" tidak pernah diubah oleh fitur ini.

## Pendekatan
- Dipilih: tiga aksi di halaman Mahasiswa yang sudah ada (pemilik setuju).
- Ditolak: ekspor ala repo lama (tombol DataTables di Absen), karena memuat
  pilihan calon dan tidak memverifikasi apa pun.

## Keputusan pembangun (bisa dikoreksi)
- NIM dibaca dari sel mana pun yang berisi tepat 10 digit, jadi susunan kolom
  file bebas. Angka berformat ilmiah dari Excel (2.505551057E+9) dipulihkan.
- Pendaftar yang sedang ditolak dilewati saat impor (dokumennya bermasalah);
  superadmin tetap bisa memverifikasinya lewat centang bila yakin.
- Ukuran file impor maksimal 2 MB.
