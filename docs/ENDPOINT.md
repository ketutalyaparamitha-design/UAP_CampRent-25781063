# Dokumentasi Endpoint CampRent
Alamat lokal Laragon: `http://localhost/CampRent/api.php`.
Tambahkan parameter `resource` untuk memilih endpoint. Semua respons JSON. Semua endpoint kecuali login memerlukan cookie sesi; operasi tulis menggunakan header `X-CSRF-Token` yang diperoleh dari login. Contoh respons bersifat ilustrasi, bukan bukti hasil pengujian.

| Metode | Alamat relatif | Fungsi | Sukses |
|---|---|---|---|
| POST | ?resource=login | Login petugas | 200 |
| GET | ?resource=session | Ambil sesi dan CSRF | 200 |
| POST | ?resource=logout | Keluar | 200 |
| GET | ?resource=equipment | Daftar alat | 200 |
| POST | ?resource=equipment | Tambahkan alat | 201 |
| PUT | ?resource=equipment&id=1 | Perbarui alat | 200 |
| GET | ?resource=availability&pickup_date=2026-12-20&return_date=2026-12-22 | Cek ketersediaan periode | 200 |
| GET | ?resource=rentals | Daftar belum kembali, terlambat dahulu | 200 |
| POST | ?resource=rentals | Buat pesanan | 201 |
| PATCH | ?resource=status&id=1 | Ubah status | 200 |
| GET | ?resource=history&phone=081234567890 | Riwayat nomor HP | 200 |
| POST | ?resource=ai | Saran paket dari OmniRoute | 200 |

## Contoh permintaan dan jawaban
Gunakan tanggal hari ini atau tanggal mendatang dalam permintaan ketersediaan/sewa.

### POST login
```json
{"username":"petugas","password":"<kata sandi petugas>"}
```
Jawaban: `{"user":"petugas","csrf":"<token sesi>"}`

### GET session
Tanpa body. Jawaban: `{"user":"petugas","csrf":"<token sesi>"}`

### POST logout
Body: `{}`. Jawaban: `{"message":"Berhasil keluar."}`

### GET equipment
Tanpa body. Jawaban: `{"data":[{"id":1,"name":"Tenda Dome 4 Orang","category":"Tenda","capacity":"4 orang","stock":5}]}`

### POST equipment
```json
{"name":"Tenda Uji","category":"Tenda","capacity":"3 orang","stock":5}
```
Jawaban: `{"id":10,"message":"Alat berhasil ditambahkan."}`

### PUT equipment&id=10
```json
{"name":"Tenda Uji","category":"Tenda","capacity":"3 orang","stock":6}
```
Jawaban: `{"message":"Data alat berhasil diperbarui."}`

### GET availability
Query pickup_date dan return_date. Jawaban contoh: `{"data":[{"id":1,"name":"Tenda Dome 4 Orang","category":"Tenda","capacity":"4 orang","stock":5,"reserved_peak":2,"available":3}]}`

### POST rentals
```json
{"customer":"Penyewa Uji","phone":"081234567890","pickup_date":"2026-12-20","return_date":"2026-12-22","items":[{"equipment_id":1,"qty":2}]}
```
Jawaban: `{"id":1,"status":"dipesan","message":"Pesanan berhasil disimpan."}`

### GET rentals
Tanpa body. Contoh:
```json
{"data":[{"id":1,"customer":"Penyewa Uji","phone":"081234567890","pickup_date":"2026-12-20","return_date":"2026-12-22","status":"dipesan","actual_return":null,"overdue":false,"returned_late":false,"items":[{"equipment_id":1,"name":"Tenda Dome 4 Orang","qty":2}]}]}
```

### PATCH status&id=1
Body: `{"status":"batal"}`. Jawaban: `{"id":1,"status":"batal","message":"Status berhasil diperbarui."}`

### GET history
Query phone. Tanpa body. Jawaban: `{"data":[{"id":1,"status":"batal","customer":"Penyewa Uji","phone":"081234567890","pickup_date":"2026-12-20","return_date":"2026-12-22","actual_return":null,"overdue":false,"returned_late":false,"items":[{"equipment_id":1,"name":"Tenda Dome 4 Orang","qty":2}]}]}`

### POST ai
```json
{"pickup_date":"2026-12-20","return_date":"2026-12-22","story":"Kami bertiga dua malam, sudah punya kompor."}
```
Contoh jawaban: `{"items":[{"equipment_id":1,"qty":1,"name":"Tenda Dome 4 Orang"}],"message":"Saran AI perlu diperiksa dan dapat diubah sebelum disimpan."}`
Saran tidak otomatis membuat pesanan. API hanya mengembalikan alat dan jumlah yang lolos validasi.

## Galat
Bentuk: `{"error":{"message":"Penjelasan penyebab"}}`.
- 400 JSON rusak.
- 401 belum login atau kredensial salah.
- 403 CSRF salah.
- 404 ID tidak ditemukan.
- 405 metode tidak cocok.
- 409 stok kurang, status tidak sah, atau data bertentangan.
- 422 input tidak valid.
- 502/503 AI gagal, format AI salah, konfigurasi kosong atau timeout; pilih manual.
- 500 galat database/server.
