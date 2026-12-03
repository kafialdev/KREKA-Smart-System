# Status rilis V6

- [x] Source frontend Customer V5 dan Admin V4 terintegrasi dengan HTTP API (bukan transaksi localStorage).
- [x] PHP native server, file repository persistent, login admin sesi, isolasi pesanan pelanggan dan redaksi biaya.
- [x] Uji HTTP dengan tiga sesi: login salah/benar, harga server, custom lifecycle, DP/pelunasan, konflik revision, penyelesaian, stok, logout. Lulus setelah perubahan terakhir.
- [x] Pemeriksaan sintaks PHP dan JavaScript.
- [x] Skema MySQL relasional dan adapter Laravel 12 source disediakan.
- [x] Source Flutter native customer disediakan.
- [ ] Pengujian Chromium end-to-end: loopback diblokir lingkungan; uji laptop.
- [ ] MySQL actual: tidak ada PDO MySQL driver/server di lingkungan ini.
- [ ] Composer/Laravel runtime: Composer dan jaringan registry tidak tersedia.
- [ ] Flutter analyze/build: SDK tidak tersedia.
- [ ] Pengujian invoice PDF/XLSX terbaru (fitur warisan V5, tidak diuji ulang browser).
- [ ] Production auth, granular endpoints, payment gateway, courier API, AI, IoT, stock reservation, private storage.

Demo lokal bukan aplikasi production. Tidak mengklaim 100% selesai. Source lama dipertahankan; front web bukan React, Flutter mobile tahap integrasi, Admin web HTML/JS dari V5. React porting dapat dilakukan setelah deadline.

## V6.1 — Penyempurnaan teks antarmuka
Label demo pada beranda, navigasi, login dan formulir umum dihilangkan. Peringatan pengujian tetap tersedia pada pembayaran, invoice, laporan keuangan dan pengaturan Admin. Tidak ada perubahan backend, autentikasi, database atau integrasi pembayaran.

## V6.2 — Audit ulang
- [x] Hapus data HPP contoh dari JavaScript publik.
- [x] Validasi server untuk urutan status, pembayaran katalog, persetujuan desain, riwayat pembayaran, transaksi final dan delta stok saat selesai.
- [x] Uji ulang HTTP termasuk POS dan percobaan perubahan tidak sah; lint PHP dan JS lulus.
- [ ] Browser loopback tetap diblokir; MySQL, Laravel dan Flutter belum diverifikasi.
- [ ] Reservasi stok, autentikasi produksi, penyimpanan model 3D dan integrasi eksternal belum tersedia.

## V6.3 — PHP 8.2 / Laravel 12
- composer.json valid secara JSON, constraint PHP ^8.2 dan Laravel ^12.0.
- Konfigurasi Laravel menggunakan .env sebagai sumber tunggal; launcher Laravel terpisah.
- Uji HTTP mode file dan lint di PHP 8.4 tersedia; Composer, runtime PHP 8.2/Laravel, MySQL dan Flutter belum diuji di lingkungan ini.
- Preview adalah render offline dari frontend yang sama dengan snapshot contoh, bukan bukti browser terhubung ke Laravel.

- V6.3: 18 tampilan customer + 20 admin (termasuk login) berhasil dirender Chromium secara offline tanpa page error pada skenario render. Ini tidak menggantikan uji browser/API end-to-end.
