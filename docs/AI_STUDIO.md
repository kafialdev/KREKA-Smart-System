# KREKA AI Design Studio

## Aktivasi pada KREKA Smart System
1. Jalankan instalasi Laravel dan MySQL sesuai README.
2. Buka https://aistudio.google.com/api-keys dan buat key pada proyek KREKA Smart System. Periksa kuota, billing, serta model yang tersedia.
3. Isi `GEMINI_API_KEY` dan `GEMINI_MODEL` di `backend-laravel/.env`. Jangan unggah key.
4. Hentikan server dan jalankan kembali `JALANKAN_LARAVEL.cmd`.
5. Uji AI Studio dengan teks dan foto non-rahasia, lalu kirim brief ke Admin.

## Uji langsung
Buka Customer > Custom > Coba AI Studio. Masukkan ide, jumlah, anggaran per pcs, dan opsional foto. Centang persetujuan pemrosesan melalui Gemini. Klik Buat konsep desain. Pilih konsep, isi detail tambahan bila perlu, klik Perbarui konsep. Gunakan konsep untuk custom; lengkapi nama dan tenggat lalu kirim. Di Admin > Custom, buka detail permintaan. Brief pilihan pelanggan akan tampil dalam catatan; Admin tetap menetapkan harga dan desain final.

Jika tidak ada key, aplikasi menunjukkan pesan konfigurasi, bukan hasil AI palsu. Endpoint hanya bekerja dengan runtime Laravel; server PHP native adalah cadangan untuk fitur non-AI. Key berada pada server, bukan Flutter atau browser. Foto opsional hanya dikirim setelah persetujuan. Jangan memasukkan data rahasia. Limit 4 permintaan/menit per sesi; tambahkan autentikasi, pembatasan global/IP dan budget provider sebelum deployment publik.

## Arsitektur
`POST /api/v1/ai-studio` -> `Http.php` -> `GeminiStudio.php` -> Gemini REST `generateContent` -> structured JSON -> validasi output dan cocokkan ID dengan katalog aktif -> konsep di Customer -> pelanggan pilih/edit brief -> API order lama -> penyimpanan server/MySQL -> Admin. Harga katalog diambil dari server. AI tidak membuat HPP, menetapkan harga final atau mengubah pembayaran/stok. Foto produk rekomendasi tetap dari katalog, bukan gambar hasil generasi.

## Pengujian yang dilakukan
- Sintaks PHP dan JavaScript diperiksa.
- `php tests/test_ai_studio.php`: 9 pemeriksaan input, persetujuan foto, validasi output, ID katalog, dan skema.
- `tests/test_http.py`: regresi backend PHP lokal pada penyimpanan file lulus di port terpisah.
- Endpoint AI pada runtime native tanpa key mengembalikan HTTP 503 dan pesan yang jelas.
- Belum diuji: panggilan Gemini sungguhan (tidak ada key), Composer/runtime Laravel, MySQL, browser end-to-end, Flutter. Source Flutter V6.3 belum memuat UI AI Studio ini.

## Batasan dan tahap lanjut
Hasil AI saat ini adalah konsep dan spesifikasi teks; belum menghasilkan gambar desain baru, STL/3MF, simulasi 3D atau data slicing. Fitur visual bisa dibuat dengan API image generation terpisah kemudian validasi manufaktur; model 3D parametrik bisa dibuat untuk template tertentu. Tidak ada jaminan kualitas cetak, harga, atau tenggat. Integrasi belum layak langsung dibuka untuk publik.
