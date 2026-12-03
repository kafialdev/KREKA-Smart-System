# Arsitektur dan kontrak API (V6)

## Jalur data
Customer web (HTML/CSS/JS) atau Flutter native (Dart) → HTTP JSON → PHP lokal atau router Laravel → Http (session/otorisasi) → Service (aturan bisnis) → Repository (file atau PDO/MySQL).
Admin web memakai API yang sama, `scope=admin`, wajib login. Portal customer tidak menerima HPP, biaya internal, atau pesanan sesi lain. Server menghitung ulang harga katalog; client tidak dipercaya untuk status pembayaran. UI lama masih memakai state adapter dengan revision, bukan REST resource CRUD granular.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | /api/v1/health | Identitas runtime dan storage yang dipilih; bukan tes koneksi DB |
| GET | /api/v1/products | Katalog aktif tanpa biaya internal |
| GET | /api/v1/orders | Pesanan sesi pelanggan |
| GET | /api/v1/state?scope=customer | Snapshot katalog dan pesanan customer |
| POST | /api/v1/state?scope=customer | Kirim perubahan order (server validasi) |
| POST | /api/v1/login | JSON kata sandi pengelola yang ditentukan pada .env, cookie sesi |
| GET | /api/v1/state?scope=admin | Data internal, harus login |
| POST | /api/v1/state?scope=admin | Perubahan Admin dengan revision |
| POST | /api/v1/logout | Hapus hak admin |

HTTP 200 = sukses; 401 = belum login/salah password; 409 = revision conflict; 422 = validasi gagal; 503 = koneksi DB bermasalah. POST wajib application/json. Browser polling 2,5 detik. Semua ini lokal; webhook provider belum tersedia.

## Relasi MySQL
- products 1 — N order_items (produk optional karena custom/manual)
- orders 1 — N order_items
- orders 1 — N payments
- expenses, inventory, inventory_movements untuk operasional
- kreka_meta menyimpan revision dan master biaya/riwayat kalkulasi (JSON)
- payload JSON menyimpan detail UI/brief/log desain; kolom inti dan foreign key tersedia. Data customer diidentifikasi owner_key sesi, belum tabel users permanen.

SQL contoh di phpMyAdmin:
```sql
SELECT id,name,price,stock FROM products;
SELECT id,status,channel,amount FROM orders;
SELECT o.id,o.status,i.name,i.qty,i.price FROM orders o JOIN order_items i ON i.order_id=o.id;
SELECT order_id,SUM(amount) AS dibayar FROM payments GROUP BY order_id;
```

## Roadmap produksi
1. Ganti snapshot dengan endpoint resource (POST /orders, PATCH /orders/{id}/status, POST /payments), Eloquent, FormRequest, policies, Laravel Sanctum, transactions dan unique idempotency keys.
2. Master biaya dan desain/production jobs dalam tabel normal, status machine batch/QC, reservasi stok dan pencatatan pemakaian aktual, audit log immutable.
3. Payment gateway sandbox Midtrans: buat payment intent dari server; verifikasi webhook/signature dan amount; catat DP/pelunasan dengan ID unik; jangan mengandalkan redirect browser.
4. Biteship: validasi alamat, berat dan dimensi, rate API, tracking. Ongkir sekarang manual dan biaya aktual dipisahkan.
5. Gemini API server-side: rekomendasi katalog dan parsing brief. Simpan API key dalam .env backend, jangan di Flutter/web. AI bukan penentu harga atau kelayakan produksi.
6. Upload private object storage, backup, HTTPS, hash password, role-based access, rate limit dan monitoring; integrasi Flutter/Web teruji di device.
