# KREKA Smart System

Sistem pemesanan produk custom 3D printing dan manajemen usaha KREKA CUSTOM. Portal pelanggan (KREKA CUSTOM) dan pemilik usaha (KREKA Office) memakai backend Laravel dan database relasional yang sama. AI Design Studio menggunakan Gemini untuk analisis ide dan rekomendasi, bukan generator STL siap cetak.

## Instalasi Windows (PHP 8.2, Laravel 12, MySQL/MariaDB XAMPP)

1. Ekstrak ZIP sehingga folder utama berada di `C:\Project\KREKA-Smart-System`. Jangan menimpa atau menghapus proyek lama. Untuk database berisi data penting, ekspor backup terlebih dahulu.
2. Aktifkan MySQL di XAMPP. Apache diperlukan hanya untuk phpMyAdmin.
3. Buka folder utama melalui VS Code. Di PowerShell:
   ```powershell
   cd C:\Project\KREKA-Smart-System\backend-laravel
   if (!(Test-Path .env)) { Copy-Item .env.example .env }
   code .env
   ```
4. Di `.env`, atur `DB_DATABASE=kreka_smart_system` untuk instalasi baru, `DB_USERNAME` dan `DB_PASSWORD` sesuai XAMPP. Isi `KREKA_ADMIN_PASSWORD` dengan kata sandi pribadi minimal 12 karakter. Jangan gunakan password dari proyek lama yang sudah dibagikan. Jangan ubah APP_KEY lama apabila menggunakan konfigurasi lama. Isi Gemini key hanya jika sudah tersedia. Nama database lama boleh dipertahankan bila ingin menggunakan data lama setelah backup; pemindahan folder tidak otomatis memindahkan sesi pelanggan.
5. Kembali ke root (`cd ..`) dan jalankan `.\SETUP_KREKA.cmd`. Script memeriksa PHP dan Composer, menginstal dependency, membuat APP_KEY bila kosong, memeriksa koneksi, menyiapkan database jika akun punya izin, membuat tabel via migration, serta memeriksa direktori session. Tidak menggunakan migrate:fresh.
6. Hentikan server versi sebelumnya (`Ctrl+C`). Jalankan `.\JALANKAN_LARAVEL.cmd`. Biarkan terminal berjalan.
7. Buka Customer http://127.0.0.1:5180/ , Admin http://127.0.0.1:5180/admin , dan API http://127.0.0.1:5180/api/v1/health. Target health: `ok: true`, `storage: mysql`, `runtime: Laravel`. Login dengan sandi yang Anda tentukan sendiri. Jika data baru, enam produk awal merupakan data contoh katalog yang harus diperiksa dan disesuaikan sebelum berjualan.
8. Uji checkout, custom, kasir, HPP, stok, invoice dan laporan. Cocokkan data dengan phpMyAdmin. Tidak perlu `db:show` yang dapat gagal pada MariaDB. Jika HTTP 500, baca `backend-laravel/storage/logs/laravel.log`; debug hanya untuk localhost, jangan bagikan kredensial.

## Struktur

- `frontend/`: Customer web dan Admin Office, HTML/CSS/JS responsif.
- `backend-laravel/`: Laravel 12, routes API, service, repository PDO, migration dan schema SQL.
- `apps/customer_flutter/`: source mobile Dart; memerlukan Flutter SDK dan platform native. AI Studio belum tersedia pada mobile.
- `docs/`: panduan AI, API, pengujian, dan materi presentasi.
- `tests/`: pengujian lokal terpisah dari database bisnis; jangan menjalankan tes yang menulis transaksi ke database asli.

## GitHub

Gunakan repo `KREKA-Smart-System` atau ganti nama repo yang sudah ada melalui Settings. Pertahankan riwayat commit asli. Dari root, untuk repo baru: `git init -b main`, atur nama/email Git, `git add .`, `git status`, `git commit -m "chore: import KREKA Smart System baseline"`, tambahkan URL remote, lalu `git push -u origin main`. Periksa bahwa `.env`, vendor, session, log, backup database dan key tidak ikut commit. Simpan composer.lock setelah instalasi. Jangan memalsukan tanggal atau riwayat.

## Batasan sebelum penggunaan bisnis publik

Ini adalah source pengembangan lokal, bukan sistem produksi yang telah disertifikasi. Penamaan dan tampilan publik tidak memakai label versi/prototype. Pembayaran dan ongkir adalah pencatatan manual, bukan transfer atau konfirmasi gateway; invoice tidak membuktikan perpindahan dana. Autentikasi pelanggan berbasis session, bukan akun permanen; repository menggunakan penyimpanan snapshot dengan transaksi SQL, bukan CRUD Eloquent penuh. Reservasi stok, autentikasi per akun, audit, backup dan pemulihan, HTTPS, pembatasan API, privasi, uji konkurensi, integrasi provider dan pengujian keamanan perlu diselesaikan sebelum menerima transaksi publik. Flutter, Laravel/MySQL Windows dan Gemini live harus diverifikasi pada perangkat pengembang. Lihat docs/STATUS.md untuk catatan pengujian historis.

Nama migration lama, nama cookie session dan beberapa nama file internal pengujian dipertahankan untuk kompatibilitas. Tidak muncul sebagai branding aplikasi. Tidak menggunakan Supabase/Firebase.
