# Uji fungsional dan demonstrasi
Status pengujian berikut adalah **rencana**, bukan hasil yang sudah dijalankan. Jalankan pada PHP + MySQL lokal. Koleksi Postman tersedia di folder tests. Uji pada database demo, bukan data pelanggan nyata.

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| U01 | Login petugas benar/salah | 200/401 |
| U02 | GET alat tanpa sesi | 401 |
| U03 | Tambah tenda tanpa kapasitas | 422 |
| U04 | Tambah alat dengan stok 5 | 201 |
| U05 | Pesan 7 unit pada tanggal yang sama | 409 |
| U06 | Pesan 5 unit pada periode yang dipilih | 201; tersedia 0 |
| U07 | Pesan lagi 1 unit pada tanggal bentrok | 409 |
| U08 | Batalkan pesanan | 200; stok kembali 5 dan riwayat tetap ada |
| U09 | Riwayat nomor HP | Pesanan batal terlihat |
| U10 | Pesanan dipesan → diambil → kembali | Status 200; tidak muncul dalam daftar aktif |
| U11 | Tanggal kembali sebelum ambil | 422 |
| U12 | Tulis data tanpa token CSRF | 403 |
| U13 | AI untuk cerita bertiga dua malam | Saran alat tersedia, dapat diubah |
| U14 | AI tanpa key/layanan gagal | Pesan galat; tetap bisa pesan manual |
| U15 | Pesanan terlambat | Tampil di atas yang lain |
| U16 | Riwayat kembali terlambat | Tanggal aktual > tanggal rencana, muncul tanda terlambat |
| U17 | Saran AI berisi ID fiktif/jumlah berlebih | Dibuang server; tidak disimpan otomatis |
| U18 | Rentang tidak tumpang tindih | Alat dapat dipesan ulang |

## Demo 3–5 menit
1. Login petugas. Tampilkan data alat dan jelaskan kategori serta kapasitas.
2. Buat pesanan dengan tanggal hari ini hingga besok; pilih tenda melebihi stok untuk menunjukkan penolakan (uji via Postman jika form membatasi). Buat pesanan valid.
3. Buka pengembalian, ubah status menjadi batal. Cek stok dan riwayat nomor HP; data batal tetap ada. Buat pesanan lain, ubah menjadi diambil lalu kembali.
4. Buka pesanan baru, cek tanggal, isi cerita, jalankan AI, gunakan saran, ubah jumlah, lalu simpan. AI tidak memberi petunjuk keamanan jalur.
5. Tunjukkan file SQL, dokumentasi kebutuhan dan endpoint, serta GitHub tanpa rahasia.
6. Ambil screenshot presentasi di Zoom dan unggah sesuai instruksi.

## Penjelasan perubahan di tempat
- Ubah warna tombol: di assets/style.css, variabel --forest.
- Ubah judul: index.php atau konstanta titles di assets/app.js.
- Jelaskan bahwa back-end mengecek stok lewat rental.php; pada transaksi penyimpanan, SELECT FOR UPDATE mengunci baris mutex untuk mencegah dua petugas memesan stok yang sama sekaligus.
- Alat yang dipinjam terlambat dianggap belum tersedia hingga kembali. Data batal tidak dihapus.
- API AI menggunakan URL resmi yang diberikan soal, mengirim key hanya di server, membatasi 20 detik, memeriksa ID/jumlah, lalu petugas meninjau sebelum simpan.

## Pengujian melalui Newman
Import file koleksi Postman terlebih dahulu atau dari terminal Laragon/PowerShell jalankan:
```
npx.cmd --yes newman run tests/CampRent.postman_collection.json
```
Jalankan dari folder CampRent, Apache + MySQL aktif. Koleksi membuat alat uji unik dan pesanan riwayat uji. AI live diuji melalui website setelah key/model diisi karena tidak boleh bergantung pada kredensial di koleksi. Simpan screenshot hasil aktual. Jangan mengklaim lulus sebelum pengujian sungguhan selesai.
