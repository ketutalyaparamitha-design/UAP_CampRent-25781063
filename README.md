# CampRent — Sewa Alat Camping
Ketut Alya Paramitha (25781063) — Studi Kasus 4, UAS PMI 1326.

Website PHP native + MySQL untuk petugas persewaan. Memiliki 12 operasi API, pencatatan inventaris, penjadwalan sewa tanpa overbooking, status, riwayat, dan saran paket OmniRoute.

## Instalasi di Windows (Laragon)
1. Ekstrak folder **CampRent** ke `C:\laragon\www\CampRent` (jika Laragon di D:, gunakan folder www Laragon tersebut).
2. Buka Laragon, klik **Start All**. PHP 8.1+ dengan ekstensi PDO MySQL dan cURL diperlukan.
3. Buka HeidiSQL/phpMyAdmin dari Laragon. Jalankan seluruh isi `database.sql` untuk membuat database camprent, tabel, data contoh, serta akun demo. Jangan menghapus database yang sudah berisi data penting.
4. Buka `http://localhost/CampRent/` di browser. Akun lokal demo: **petugas** / **Camping#2026!**. Ganti kata sandi demo sebelum publikasi nyata.
5. Untuk AI: salin `config.example.php` menjadi `config.local.php` dan isi `omni_key` serta `omni_model` sesuai yang diberikan dosen. Isi pengaturan MySQL juga jika berbeda (default root tanpa password pada Laragon). Jangan mengirim atau memasukkan API key ke JavaScript/Git.
6. Login lalu buka menu Pesanan baru; pilih tanggal, cek ketersediaan, isikan cerita, klik Minta saran AI. Klik Gunakan saran dan periksa/ubah jumlah, lalu simpan jika sesuai.

Apabila memakai XAMPP, letakkan folder pada htdocs dan aktifkan Apache serta MySQL. Jika lokasi PHP dev server berbeda, URL juga disesuaikan. PHP built-in server alternatif dari root project: `php -S 127.0.0.1:8080` (MySQL tetap berjalan).

## Berkas
- `index.php`: struktur halaman.
- `assets/style.css`: tampilan; mudah diubah saat demo.
- `assets/app.js`: pemanggilan API dan render halaman.
- `api.php`: pemetaan metode/resource, login dan galat.
- `bootstrap.php`: konfigurasi, PDO, sesi, validasi, transaksi.
- `rental.php`: algoritma stok, pesanan, status.
- `ai.php`: OmniRoute, timeout, pemeriksaan saran.
- `database.sql`: skema dan seed demo.
- `docs/KEBUTUHAN.md`, `docs/ENDPOINT.md`: dokumen tugas.
- `docs/UJI_DAN_DEMO.md`: langkah pengujian dan presentasi.
- `tests/CampRent.postman_collection.json`: koleksi pengujian API (tanpa API key).

## GitHub
Buat repositori baru (bisa private bila dosen diundang). Dari terminal di folder CampRent:
```
git init
git add .
git status
git commit -m "UAS API CampRent"
git branch -M main
git remote add origin https://github.com/USERNAME/NAMA-REPO.git
git push -u origin main
```
Ganti URL dengan repo milikmu. Pastikan config.local.php tidak muncul dalam git status. Jangan commit token, API key, ataupun file lokal yang berisi rahasia. Jangan mengirim password akun Google/GitHub kepada pihak lain.
