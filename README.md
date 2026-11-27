# SerbaBed - Toko Perlengkapan Tidur Nyaman & Elegan

Aplikasi web toko online e-commerce modern bertema perlengkapan tidur (sprei katun jepang, tencel organik 60S, sprei waterproof breathable, bed cover empuk, sarung bantal & guling) yang dibangun dengan standar arsitektur profesional menggunakan **PHP 8**, **MySQL (PDO)**, dan **Bootstrap 5**.

---

## 1. Teknologi yang Digunakan

* **Frontend**: HTML5, Vanilla CSS3 (Custom Luxury Theme Palet Putih, Beige, Cokelat Muda, dan Sage Green), JavaScript ES6, Bootstrap 5.3, Bootstrap Icons.
* **Backend**: PHP 8.2 (Modular Procedural-Clean MVC Style).
* **Database**: MySQL / MariaDB (Database: `serbabed`) dengan koneksi **PDO Prepared Statements**.
* **Chart Library**: Chart.js untuk analitik tren penjualan di Dashboard Admin.
* **Keamanan**:
  * PDO Prepared Statements (Bebas SQL Injection).
  * CSRF Token Protection pada seluruh formulir mutasi data.
  * Hashing Password dengan `password_hash()` dan verifikasi `password_verify()`.
  * Sanitasi input dan proteksi XSS (`htmlspecialchars`).
  * Validasi tipe MIME dan ekstensi upload file gambar.
  * Database Transactions (`beginTransaction`, `commit`, `rollBack`) untuk proses checkout bebas inkonsistensi stok.

---

## 2. Kredensial Akun Default

### A. Akun Administrator (Dashboard Admin)
* **URL Login**: `http://localhost/serbabed/admin/login.php`
* **Username**: `admin`
* **Password**: `admin123`
* **Role**: `superadmin`

### B. Akun Pelanggan (Customer Demo)
* **URL Login**: `http://localhost/serbabed/auth/login.php`
* **Email**: `clarissa@example.com`
* **Password**: `user123`

---

## 3. Panduan Instalasi Menggunakan XAMPP

Ikuti langkah-langkah mudah berikut untuk menjalankan project di komputer lokal Anda:

### Langkah 1: Siapkan Folder Project
Pastikan folder project berada di direktori `htdocs` XAMPP Anda:
```
C:\xampp\htdocs\serbabed\
```

### Langkah 2: Nyalakan Layanan di XAMPP Control Panel
1. Buka aplikasi **XAMPP Control Panel**.
2. Klik tombol **Start** pada modul **Apache**.
3. Klik tombol **Start** pada modul **MySQL**.
4. Pastikan kedua modul berwarna hijau dengan status *Running*.

### Langkah 3: Impor Database `serbabed` Menggunakan phpMyAdmin
1. Buka browser Anda dan akses: `http://localhost/phpmyadmin/`
2. Klik tab **Databases** (atau **Basis Data**), masukkan nama database: `serbabed` lalu klik **Create**.
3. Klik database `serbabed` di panel sebelah kiri.
4. Klik tab **Import** (atau **Impor**) di menu atas.
5. Klik tombol **Choose File** (Pilih File) dan arahkan ke file:
   ```
   C:\xampp\htdocs\serbabed\database.sql
   ```
6. Gulir ke bawah dan klik tombol **Import** (atau **Kirim**).
7. Tunggu beberapa saat hingga muncul notifikasi hijau bahwa seluruh 14 tabel dan data awal (kategori, produk, ulasan, kupon, akun) berhasil diimpor.

> **Catatan Alternatif**: File `database.sql` sudah dilengkapi instruksi `CREATE DATABASE IF NOT EXISTS serbabed; USE serbabed;`, sehingga Anda juga dapat langsung mengimpornya pada halaman utama phpMyAdmin tanpa membuat database manual terlebih dahulu.

### Langkah 4: Akses Website Melalui Browser
* **Halaman Toko Publik (Customer)**:
  ```
  http://localhost/serbabed/
  ```
* **Dashboard Admin**:
  ```
  http://localhost/serbabed/admin/
  ```

---

## 4. Struktur Folder Project

```
serbabed/
│
├── config/
│   ├── database.php        # Koneksi database aman dengan PDO & penanganan error
│   └── app.php             # Variabel global, BASE_URL, rekening bank, & kurir
│
├── includes/
│   ├── header.php          # Header HTML, meta tags, Google Fonts, & CDN
│   ├── navbar.php          # Navbar responsif, logo SerbaBed, pencarian & badge keranjang
│   ├── footer.php          # Footer elegan: info toko, kontak, medsos, & pembayaran
│   └── functions.php       # Fungsi CSRF, auth, upload file, rupiah, & keranjang
│
├── auth/
│   ├── login.php           # Autentikasi pelanggan masuk
│   ├── register.php        # Pendaftaran pelanggan baru
│   └── logout.php          # Logout pelanggan aman
│
├── pages/
│   ├── products.php        # Katalog lengkap dengan filter kategori, harga, ukuran, & urutan
│   ├── product-detail.php  # Detail produk, foto galeri, varian ukuran/warna, ulasan & rating
│   ├── cart.php            # Keranjang belanja, update jumlah, & klaim kupon promo
│   ├── checkout.php        # Formulir alamat pengiriman, kurir, & transaksi database
│   ├── order-success.php   # Halaman konfirmasi sukses dengan nomor rekening bank
│   ├── orders.php          # Riwayat pesanan & pelacak pesanan
│   ├── order-detail.php    # Detail pesanan pelanggan & form upload bukti transfer
│   ├── print-invoice.php   # Layout cetak faktur / invoice resmi siap cetak & unduh PDF
│   ├── profile.php         # Profil pelanggan, ubah kata sandi, & buku alamat
│   ├── about.php           # Cerita filosofi & profil toko SerbaBed
│   └── contact.php         # Kontak WhatsApp, formulir pertanyaan, & FAQ accordion
│
├── admin/
│   ├── includes/
│   │   ├── header.php      # Sidebar navigasi & topbar admin
│   │   └── footer.php      # Footer admin & Chart.js
│   ├── login.php           # Portal login khusus administrator
│   ├── logout.php          # Logout admin aman
│   ├── dashboard.php       # Ringkasan KPI, grafik tren penjualan, & notifikasi stok menipis
│   ├── products.php        # Tabel CRUD produk & status stok
│   ├── product-form.php    # Formulir tambah & edit produk dengan varian ukuran/warna
│   ├── categories.php      # CRUD kategori produk & urutan
│   ├── orders.php          # Manajemen pesanan masuk & filter status transaksi
│   ├── order-detail.php    # Detail pesanan, cek bukti transfer, & input resi pengiriman
│   ├── customers.php       # Manajemen data pelanggan & status aktif
│   ├── coupons.php         # Manajemen kode promo / kupon diskon
│   ├── reports.php         # Laporan penjualan berbasis rentang tanggal & ekspor CSV
│   └── print-report.php    # Layout cetak laporan penjualan siap cetak / PDF
│
├── assets/
│   ├── css/
│   │   ├── style.css       # Desain elegan toko bernuansa sage green, beige, & cokelat
│   │   └── admin.css       # Desain dashboard kontrol admin
│   ├── js/
│   │   ├── main.js         # Interaksi keranjang, pemilih varian, & notifikasi toast
│   │   └── admin.js        # Konfirmasi hapus data & preview upload gambar
│   └── images/
│       ├── logo.svg        # Brand logo SerbaBed
│       ├── products/       # Foto produk sprei beresolusi tinggi
│       ├── categories/     # Foto thumbnail kategori
│       ├── banners/        # Foto banner promosi & hero
│       └── uploads/        # Direktori bukti transfer & gambar baru
│
├── database.sql            # Skema lengkap MySQL & data awal (seed data)
├── .env.example            # Contoh konfigurasi environment
└── README.md               # Dokumentasi lengkap project
```

---

## 5. Fitur-Fitur Utama

### A. Fitur Pelanggan (Customer)
1. **Halaman Beranda Mewah**:
   - Promo hero banner *"Tidur Nyaman, Rumah Lebih Indah"*.
   - Grid 8 kategori produk utama.
   - Pilihan Produk Terlaris (*Bestseller*) dan Koleksi Terbaru (*New Arrivals*).
   - Banner diskon kupon promo.
   - Ulasan & testimoni nyata pelanggan.
2. **Katalog Produk & Filter Pintar**:
   - Filter berdasarkan kategori sprei, ukuran (Single, Queen, King, Super King), rentang harga (Min-Max), dan pengurutan (Terbaru, Termurah, Termahal, Terpopuler).
   - Pencarian instan kata kunci produk.
3. **Detail Produk & Varian Interaktif**:
   - Pilihan varian ukuran & motif dengan penyesuaian harga dan stok otomatis secara *real-time*.
   - Galeri thumbnail gambar.
   - Rating bintang dan formulir ulasan untuk pelanggan.
4. **Keranjang Belanja (*Shopping Cart*)**:
   - Tambah barang, ubah kuantitas, hapus item, dan klaim kupon promo (*contoh voucher: `SERBACANTIK` atau `TIDURNYAMAN`*).
5. **Checkout & Pembayaran Aman**:
   - Perhitungan subtotal, estimasi ongkos kirim kurir (JNE, J&T, SiCepat), diskon kupon, dan total tagihan.
   - Pilihan metode pembayaran:
     - **Transfer Bank BCA, Mandiri, BRI** dengan rekening resmi dan fitur unggah foto struk bukti bayar.
     - **COD (Cash on Delivery)** bagi yang ingin membayar di tempat.
     - **Payment Gateway (Midtrans Snap)** terintegrasi dengan opsi konfigurasi API resmi.
6. **Lacak Pesanan & Profil**:
   - Timeline progres pesanan (Menunggu Pembayaran -> Diproses -> Dikirim -> Selesai).
   - Menampilkan nomor resi pengiriman kurir.
7. **Cetak Faktur / Invoice Resmi (Print & PDF Ready)**:
   - Layout faktur penjualan elegan berstandar profesional untuk pelanggan & admin.
   - Dilengkapi stempel status (*Lunas / Menunggu Pembayaran / COD*), QR Code verifikasi dokumen elektronik, rincian varian produk kasur, dan perhitungan otomatis **Nominal Terbilang Rupiah**.

### B. Fitur Dashboard Administrator
1. **Ringkasan KPI Real-Time**: Total penjualan akumulatif, total transaksi, total produk, dan jumlah pelanggan.
2. **Grafik Analitik Penjualan**: Grafik garis interaktif (Chart.js) menampilkan tren pendapatan bulanan.
3. **Peringatan Stok Menipis (*Low Stock Alert*)**: Notifikasi langsung jika produk memiliki stok &le; 5 unit.
4. **Manajemen Produk & Varian (CRUD)**:
   - Tambah & edit produk lengkap dengan spesifikasi material dan foto.
   - Pengaturan varian ukuran kasur (King, Queen, Single), warna, dan selisih harga.
5. **Manajemen Kategori (CRUD)**: Tambah, edit, dan atur susunan kategori.
6. **Manajemen Pesanan**:
   - Filter pesanan berdasarkan status: *Menunggu Pembayaran, Diproses, Dikirim, Selesai, Dibatalkan*.
   - Cek dan verifikasi foto bukti transfer pelanggan.
   - Input nomor resi pengiriman kurir.
   - Otomatis mengembalikan stok jika pesanan dibatalkan.
7. **Manajemen Kupon & Promo**: Buat voucher diskon persentase (%) atau nominal tetap (Rp) dengan batas tanggal kedaluwarsa.
8. **Laporan Penjualan**:
   - Filter transaksi berdasarkan rentang tanggal (*Date Picker*).
   - Ekspor data laporan ke file **CSV / Excel**.
   - Cetak laporan penjualan format cetak profesional / PDF.

---

## 6. Opsi Konfigurasi Payment Gateway (Midtrans)

Untuk mengaktifkan integrasi Payment Gateway resmi:
1. Salin file `.env.example` menjadi `.env`.
2. Buka file `.env` dan atur:
   ```env
   MIDTRANS_IS_ACTIVE=true
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_SERVER_KEY="SB-Mid-server-your-key-here"
   MIDTRANS_CLIENT_KEY="SB-Mid-client-your-key-here"
   ```
3. Metode pembayaran akan langsung tersedia di halaman checkout.

---

Selamat berbelanja dan mengelola toko perlengkapan tidur **SerbaBed**!
