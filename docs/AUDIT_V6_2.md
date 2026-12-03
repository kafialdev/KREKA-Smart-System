# Audit KREKA SmartOrder V6.2
Tanggal audit: 30 November 2026. Basis: ZIP V6.1, bukan folder proyek di laptop pengguna.

## Perubahan aktual
- Hapus konstanta SEED berisi HPP dari store.js yang dapat diunduh publik. HPP masih disimpan di server dan tersedia untuk admin terautentikasi.
- Validasi server atas urutan status, pembayaran minimum, persetujuan desain oleh customer, riwayat pembayaran, perubahan pesanan final, dan pengurangan stok saat selesai. POS lunas ambil sendiri tetap dapat selesai langsung bila stok mencukupi. Belum ada reservasi stok ketika order dibuat; dua pesanan aktif dapat bersaing untuk stok yang sama.
- Health check membuka repository, bukan hanya membaca konfigurasi. Error database dikembalikan sebagai respons gagal.
- Customer: guard detail produk tidak tersedia; validasi tipe foto referensi; perubahan harga dalam keranjang memerlukan pemeriksaan ulang; refresh otomatis tidak mengganti formulir pembayaran aktif.
- Label pembayaran pengujian dan invoice tetap dipertahankan; tidak ada pembayaran aktual.

## Pengujian aktual
PHP 8.4 CLI + repository file, server HTTP lokal, tiga sesi terisolasi. Script tests/test_http.py lulus: login salah/benar, akses admin, isolasi order, harga server, pembayaran katalog, custom quote/approval/DP/pelunasan, urutan produksi, stok, transaksi selesai tidak bisa diedit, POS manual, revision conflict, logout. Lint 11 file PHP dan JS store serta script 3 halaman lulus. Chromium menolak akses localhost (ERR_BLOCKED_BY_ADMINISTRATOR). Tidak ada pengujian E2E browser nyata atau iPhone fisik. Tidak tersedia PDO MySQL, Composer atau Flutter SDK; koneksi MySQL, Laravel runtime dan Flutter build belum diverifikasi. Ekspor Excel dan PDF tidak diuji ulang dalam audit ini. Jangan mengklaim aplikasi production-ready.

## Uji penerimaan di laptop (gunakan data fiktif)
1. Ekstrak ZIP baru ke folder terpisah; jalankan JALANKAN_DEMO.cmd; cek /api/v1/health dan dua portal.
2. Customer: filter katalog, detail produk, customizer, cart, checkout pickup dan kurir. Pastikan harga berubah jika produk diperbarui; ongkir harus dikonfirmasi sebelum bayar.
3. Admin: login, review custom, penawaran, upload foto, customer setujui, ajukan DP, admin verifikasi, produksi, pelunasan, pengiriman, selesai. Buka customer lain dalam browser incognito dan cek tidak melihat pesanan pertama.
4. POS: transaksi tunai lunas, cek stok, invoice, nomor order, total, ongkir, DP dan sisa. Coba pembayaran melebihi tagihan atau stok terlalu kecil; harus ditolak.
5. Kalkulator HPP: periksa harga/gram, durasi mesin, purge, komponen, kemasan, tenaga kerja, risiko, fee dan margin. Simpan kalkulasi, gunakan untuk produk/penawaran. Cek perubahan master biaya tidak mengubah riwayat transaksi selesai.
6. Laporan: filter harian/bulanan/tahunan, cek total dan kas, ekspor xlsx (buka Excel), cetak PDF. Pastikan data pengujian diberi penanda.
7. MySQL: ikuti README, health storage mysql, verifikasi row orders/order_items/payments. Laravel: composer install, route:list, serve, health runtime Laravel. Flutter: analyze, build/run native, transaksi masuk Admin. Jangan mengklaim langkah ini selesai sebelum terbukti.
8. GitHub: jangan commit .env, demo-config.php, storage data atau vendor. Jangan deploy server lokal ini ke internet.

## Batasan arsitektur
Backend snapshot state masih mempercayai admin untuk sebagian data operasional. Belum CRUD granular, autentikasi user permanen, role produksi, audit log penuh, pembatalan/refund, reservasi stok, transaksi gateway, API kurir, AI atau kontrol printer. Flutter menggunakan cookie sesi di memori dan belum memiliki paritas fitur web. Foto produk adalah contoh. Frontend web HTML/JS, bukan React. Adapter Laravel/PDO tersedia sebagai source; mode PHP lokal yang benar-benar diuji. Untuk demo akademik, jujur jelaskan perbedaan ini.
