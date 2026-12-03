# Skenario presentasi aplikasi 10–12 menit

Sebelum mulai: siapkan dua tab, Customer dan Admin. Pastikan health dan API products bisa dibuka. Buat database demo kosong jika menggunakan MySQL; jangan pakai data pelanggan asli. Simpan screenshot/rekaman lokal setelah pengujian. Jangan mengklaim Flutter/Laravel/MySQL jika belum berjalan pada laptop.

| Waktu | Tindakan | Poin penjelasan |
|---|---|---|
| 0–1 | Beranda dan masalah bisnis KREKA | Penjualan multi-kanal, custom, biaya print dan rekapan terpisah |
| 1–2 | Katalog → Clicker → pilih warna/nama atau desain tersedia | Personalization vs custom dari nol |
| 2–3 | Checkout, nama dan kontak pengujian, pilih kurir | Server hitung harga; ongkir dikonfirmasi admin |
| 3–4 | Admin → Pesanan → konfirmasi ongkir | Data masuk server yang sama; tampilkan API/order di phpMyAdmin jika MySQL aktif |
| 4–5 | Customer → ajukan bayar demo; Admin → verifikasi | Pending tidak sama dengan paid; belum payment gateway |
| 5–7 | Custom Studio → 25 keychain logo; Admin buat penawaran Rp15.000/pcs, HPP contoh Rp8.000, DP 50%; Customer ACC harga dan desain | Versi desain, DP dan approval berbeda |
| 7–8 | Verifikasi DP Rp187.500; lanjut Printing → Finishing → QC; lunasi sebelum pengiriman/selesai | Aturan bisnis dan guard |
| 8–9 | Kasir manual → produk + ongkir + pembayaran → invoice | POS menangani WhatsApp/marketplace; HPP tidak tampil ke customer |
| 9–10 | Kalkulator HPP → simpan → gunakan pada harga produk | Biaya filament per gram, purge, waktu mesin, listrik, komponen, packaging, margin |
| 10–11 | Dashboard + Laporan → filter periode → Excel/Cetak PDF | Kas diterima ≠ omzet pesanan selesai; laporan berdasarkan transaksi |
| 11–12 | Arsitektur dan batasan | Tunjukkan source, API health, MySQL jika aktif, roadmap Flutter/AI |

## Pertanyaan yang mungkin diajukan dosen

**Apa tujuan aplikasi?** Menyatukan penjualan standar dan custom, kasir manual, produksi serta keuangan dalam satu workflow agar pembeli mudah memesan dan pemilik usaha tidak input berulang.

**Apa peran frontend?** Menampilkan UI, mengambil JSON dari API, menerima input pelanggan, mengirim tindakan; tidak menentukan validitas pembayaran.

**Apa peran backend?** PHP/Laravel memvalidasi input, harga katalog, akses sesi dan status order; menyimpan ke repository server. Pada runtime Laravel, request masuk lewat route Laravel, tetapi logika memakai service PDO bersama. Mode native PHP adalah fallback, bukan Laravel.

**Apa itu API?** Antarmuka agar dua aplikasi berkomunikasi melalui HTTP dan JSON. Contohnya GET /api/v1/products mengambil katalog, POST state mengirim tindakan. Versi ini masih snapshot adapter; target CRUD REST granular.

**Kenapa database relasional?** Satu pesanan dapat memiliki banyak item dan pembayaran; foreign key menghubungkan tabel. Mode file cadangan bukan database relasional; MySQL harus diaktifkan untuk demonstrasi persyaratan database.

**Apa hubungan primary key dan foreign key?** orders.id adalah PK, order_items.order_id adalah FK menuju orders.id. Ini membuat item terhubung ke order yang valid.

**Bagaimana mencegah customer melihat admin?** Portal admin terpisah, cookie sesi dan pengecekan akses pada server; harga modal dan data pelanggan lain disaring. Login pengelola lokal belum setara autentikasi sistem produksi.

**Bagaimana Flutter terhubung?** Dart HTTP client mengirim GET/POST JSON ke backend yang sama. Jika Flutter belum build, jelaskan bahwa source sudah disediakan namun belum lulus pengujian native; demo berjalan lewat web.

**Apa inovasinya?** Kalkulator harga berdasarkan karakteristik 3D printing (filament, purge, waktu mesin, komponen), custom brief dan approval versi, produksi bertahap, serta laporan yang membedakan omzet dan kas. AI, preview model 3D dan monitoring IoT adalah roadmap, bukan fitur aktif.

**Bagaimana menghitung HPP?** Biaya filament = (gram model + gram purge/support) × harga per gram. Listrik = jam × watt/1000 × tarif per kWh. Jumlahkan biaya mesin, komponen, kemasan, desain, tenaga kerja, overhead dan cadangan risiko. HPP per unit = total biaya batch / produk yang diharapkan berhasil.

**Harga jual dengan margin?** Harga jual = HPP / (1 − margin − fee), jika persentase margin/fee berdasarkan harga jual; fee tetap harus ditambahkan terpisah jika ada. Harga final dibulatkan sesuai kebijakan.

**Kenapa DP bukan omzet?** DP merupakan kas diterima atas pesanan belum selesai; sistem demo mengakui omzet pada pesanan selesai sebagai kebijakan contoh, bukan pengganti standar akuntansi formal.

**Bagaimana transaksi manual terhubung?** Kasir memasukkan item, ongkir dan metode pembayaran lalu backend menyimpan orders. Order selesai masuk rekap, sementara pembayaran masuk arus kas.

**Apa yang terjadi jika dua admin mengubah data?** Revision harus cocok; server menolak perubahan stale dengan HTTP 409. MySQL memakai transaction + row lock. Mode file memakai file lock.

**Apa yang belum dilakukan?** Integrasi pembayaran asli, kurir otomatis, akun customer lintas perangkat, role banyak pengguna, upload STL/3MF asli, Laravel/MySQL dan Flutter perlu diverifikasi pada perangkat. Tidak aman untuk produksi publik sebelum hardening.

## Checklist sebelum demo
- [ ] Jalankan health dan GET products tanpa error
- [ ] Customer melihat katalog, tidak ada menu admin
- [ ] Login admin benar, salah password ditolak
- [ ] Checkout dan custom masuk ke admin dari sesi berbeda
- [ ] Ongkir, DP, approval desain, pelunasan, produksi, invoice
- [ ] Uji kalkulator HPP + simpan
- [ ] Laporan berubah setelah order selesai; ekspor Excel dapat dibuka
- [ ] Jika MySQL aktif, buka tabel orders/order_items/payments di phpMyAdmin
- [ ] Jika Laravel aktif, health menunjukkan Laravel, route:list tersedia
- [ ] Jika Flutter aktif, `flutter analyze` dan uji order nyata melalui emulator
- [ ] Siapkan jalur fallback PHP file; jangan ganti port di menit terakhir
