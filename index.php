<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>CampRent — Kelola penyewaan</title>
<link rel="stylesheet" href="assets/style.css?v=2">
</head>
<body>
<main id="loginView" class="login-layout">
  <section class="login-brand"><div class="brand"><span class="mark">△</span><span>CampRent<small>OUTDOOR RENTAL</small></span></div><div class="login-gear" aria-hidden="true"></div><h1>CampRent</h1><p>Penyewaan perlengkapan camping</p></section>
  <section class="login-panel"><form id="loginForm" class="login-form"><span class="eyebrow">AKSES PETUGAS</span><h2>Selamat datang</h2><p>Masuk untuk mengelola penyewaan.</p><label>Nama pengguna<input name="username" autocomplete="username" required></label><label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label><button class="primary" type="submit">Masuk</button><p id="loginError" class="error" role="alert"></p></form></section>
</main>
<div id="app" hidden>
  <aside class="sidebar"><div class="brand"><span class="mark">△</span><span>CampRent<small>OUTDOOR RENTAL</small></span></div><nav>
  <button data-page="dashboard" class="active"><span>▦</span> Pengembalian</button>
  <button data-page="booking"><span>＋</span> Pesanan baru</button>
  <button data-page="equipment"><span>▤</span> Data alat</button>
  <button data-page="history"><span>◷</span> Riwayat penyewa</button>
  </nav><div class="sidebar-bottom"><span id="userLabel"></span><button id="logout" class="logout">Keluar ↗</button></div></aside>
  <main class="content"><header class="top"><div><h1 id="pageTitle">Pengembalian</h1></div><span id="today" class="date"></span></header>
  <div id="notice" role="status" hidden></div>
  <section id="dashboard" class="page">
    <div class="stats"><article><p>Belum kembali</p><strong id="totalActive">0</strong></article><article><p>Terlambat</p><strong id="totalLate" class="danger-text">0</strong></article><article><p>Diambil</p><strong id="totalTaken">0</strong></article></div>
    <div class="panel"><div class="panel-head"><div><h2>Daftar belum kembali</h2><p>Pesanan terlambat tampil paling atas.</p></div><button class="primary" data-go="booking">+ Pesanan baru</button></div><div id="rentalList" class="table-wrap"></div></div>
  </section>
  <section id="booking" class="page" hidden><div class="booking-grid">
    <div class="panel"><h2>Informasi penyewa</h2><form id="bookingForm"><div class="grid-two"><label>Nama penyewa<input name="customer" placeholder="Nama lengkap" required maxlength="100"></label><label>Nomor HP<input name="phone" placeholder="081234567890" required></label><label>Tanggal ambil<input name="pickup_date" type="date" required></label><label>Tanggal kembali<input name="return_date" type="date" required></label></div><button type="button" class="secondary" id="checkAvailability">Cek ketersediaan</button><h2 class="subheading">Pilih alat</h2><p id="availabilityNote">Pilih tanggal untuk melihat stok tersedia.</p><div id="toolChoices"></div><button type="submit" class="primary full">Simpan pesanan</button></form></div>
    <div class="panel ai-panel"><h2>Rekomendasi paket AI</h2><p>Ceritakan jumlah orang, durasi camping, dan alat yang sudah dimiliki. Saran bisa diubah sebelum disimpan.</p><label>Cerita penyewa<textarea id="story" rows="6" placeholder="Kami bertiga, dua malam. Sudah punya kompor..."></textarea></label><button id="askAI" type="button" class="primary full">Minta saran AI</button><p id="aiMessage" role="status"></p><div id="aiSuggestion"></div></div>
  </div></section>
  <section id="equipment" class="page" hidden><div class="panel"><div class="panel-head"><div><h2>Katalog perlengkapan</h2><p>Kelola inventaris dan jumlah stok alat camping.</p></div><button class="primary" id="newTool">+ Tambah alat</button></div><form id="equipmentForm" class="inset" hidden><input name="id" type="hidden"><div class="grid-two"><label>Nama alat<input name="name" required maxlength="100"></label><label>Jenis<select name="category"><option>Tenda</option><option>Tas</option><option>Kompor</option><option>Lainnya</option></select></label><label>Kapasitas<input name="capacity" placeholder="4 orang / 60 liter"></label><label>Jumlah<input name="stock" type="number" min="0" max="10000" required></label></div><button class="primary">Simpan alat</button> <button type="button" class="secondary" id="cancelTool">Batal</button></form><div id="equipmentList" class="equipment-catalog"></div></div></section>
  <section id="history" class="page" hidden><div class="panel"><h2>Cari riwayat penyewa</h2><p>Temukan pesanan, pembatalan, dan keterlambatan berdasarkan nomor HP.</p><form id="historyForm" class="search"><input name="phone" placeholder="081234567890" required aria-label="Nomor HP"><button class="primary">Cari riwayat</button></form><div id="historyList" class="table-wrap"></div></div></section>
  </main>
</div>
<script src="assets/app.js?v=2"></script>
</body>
</html>
