# Daftar Kebutuhan Aplikasi CampRent
**Ketut Alya Paramitha — NPM 25781063**  
Ujian Akhir Praktikum Pemrograman API (PMI 1326), Studi Kasus 4: Sewa Alat Camping.

## Aktor dan tujuan
Petugas penyewaan merupakan satu-satunya pengguna website. Tujuannya menghindari pesanan bentrok, mencatat alat yang dipinjam, mengawasi pengembalian, dan membantu memilih alat. Penyewa tidak diberi akun.

## Kebutuhan fungsional
| ID | Kebutuhan akhir | Bukti rekaman |
|---|---|---|
| F01 | Petugas masuk dengan nama pengguna dan kata sandi; penyewa tidak mengakses aplikasi. | 03:19–03:26 |
| F02 | Petugas melihat, menambah dan memperbarui data alat: nama, jenis, jumlah stok; kapasitas wajib pada tenda dan tas. | 00:33–00:51 |
| F03 | Petugas mencatat nama penyewa, nomor HP, tanggal ambil, tanggal kembali serta detail alat dan jumlahnya. | 00:53–01:04 |
| F04 | Sistem menghitung alat yang tersedia dalam rentang tanggal dan menolak pesanan yang melebihi ketersediaan. | 00:08–00:19; 01:04–01:08 |
| F05 | Pesanan memiliki status dipesan, diambil, kembali, atau batal. Transisi normal: dipesan → diambil → kembali; dipesan → batal. | 01:10–01:32 |
| F06 | Pembatalan tidak menghapus data. Alat pada pesanan batal menjadi tersedia lagi dan riwayat tetap tercatat. | 01:21–01:32 |
| F07 | Daftar belum kembali tidak memuat status kembali/batal. Pesanan terlambat ditampilkan dahulu, lalu urut tanggal kembali terdekat. | 01:34–01:55 |
| F08 | AI OmniRoute menerima cerita penyewa dan memberi saran paket berdasarkan inventaris dan jumlah yang tersedia pada tanggal sewa. | 01:57–02:16 |
| F09 | Saran AI dapat diperiksa, diubah, atau diabaikan sebelum petugas menyimpan pesanan. | 02:19–02:26 |
| F10 | AI tidak memberikan penilaian aman/tidak aman mengenai jalur. | 02:32–02:38 |
| F11 | Jika AI gagal atau lambat, aplikasi menampilkan pesan dan petugas tetap bisa memilih alat manual. | 02:40–02:44 |
| F12 | Petugas mencari riwayat berdasarkan nomor HP, termasuk alat yang pernah disewa, status batal, dan riwayat terlambat. | 02:47–02:54 |

## Keputusan yang ditolak
| Usulan awal | Keputusan akhir |
|---|---|
| Menghapus pesanan batal (01:16–01:19) | Ditolak; gunakan status batal. |
| Daftar pengembalian urut nama (01:39) | Diganti prioritas terlambat lalu tanggal kembali. |
| Pembayaran DP online (02:56–03:02) | Ditolak; DP tetap tunai di toko, di luar aplikasi. |
| Peta jalur pendakian (03:04–03:17) | Ditolak. |
| Penilaian keamanan jalur oleh AI | Dilarang; merupakan tanggung jawab pemandu. |

## Aturan implementasi (asumsi teknis)
- Tanggal awal dan akhir bersifat inklusif. Pemesanan baru dimulai hari ini atau sesudahnya dan maksimal 365 hari.
- Persediaan dihitung dengan puncak pemakaian harian sepanjang rentang sewa, bukan sekadar stok total. Alat yang telah diambil tetapi lewat tanggal kembali tetap dianggap dipinjam sampai dikembalikan.
- Pengambilan dilakukan pada periode pesanan; bila terlewat, petugas membatalkan pesanan lama lalu membuat pesanan baru. Status kembali menyimpan tanggal pengembalian aktual untuk riwayat terlambat.
- Nomor HP Indonesia dinormalisasi ke format 08...; kata sandi disimpan dalam bentuk hash.
- Setiap penulisan data membutuhkan sesi petugas dan token CSRF. Ketersediaan diperiksa ulang di transaksi database ketika pesanan disimpan; API key disimpan di server, tidak di Git.
- Pengelolaan alat tidak menghapus alat yang pernah dipakai supaya catatan riwayat tetap dapat dibaca.
