# Wedora — Autentikasi & Panel Vendor

Repositori ini memuat pembaruan antarmuka dan navigasi untuk aplikasi **Wedora** (platform pencarian & pemesanan layanan pernikahan), khususnya pada halaman autentikasi (Login & Registrasi), perpindahan mode antara Panel Vendor dan halaman pelanggan, serta penyelarasan gaya CSS panel vendor.

## Ringkasan Perubahan

* **Form Login & Registrasi (`index.php?page=login`, `index.php?page=register`)**
  * Menambahkan fitur *show/hide password* dengan ikon mata SVG (tanpa dependensi ikon eksternal) menggunakan `.password-wrapper` dan `.toggle-password`.
  * Menggunakan `data-target` pada halaman registrasi agar kolom **Password** dan **Konfirmasi Password** dapat diatur secara independen.
* **Perpindahan Mode Vendor ↔ Pelanggan (`vendor/index.php`)**
  * Menambahkan tautan panah kembali (`←`) ke halaman pelanggan (`../index.php`) tanpa perlu logout/menghapus sesi aktif.
  * Menghapus tautan *Pesanan Saya* dari navigasi perpindahan peran di panel vendor.
  * Merapikan `<header class="vendor-top">` agar judul halaman, nama vendor, dan avatar inisial sejajar.
* **Kelola Layanan (`vendor/halaman/layanan.php`)**
  * Mengatur `.v-card-head` agar tombol **+ Tambah Layanan** rata kanan di atas tabel layanan.
* **Gaya Visual & CSS (`assets/css/style.css` / stylesheet vendor)**
  * Menyatukan definisi `.vendor-shell` dan `.vendor-content` agar konten tidak mengecil/mengumpul.
  * Menerapkan tema warna panel vendor (sidebar marun/plum `#432534`, aksen rose `#b84a62`, latar peach lembut `#f7ede8`, kartu putih dengan garis batas `#ead9dd`, serta badge dan tombol aksi)[cite: 1, 2].
  * Memperbesar ukuran teks judul panel, nama vendor di topbar, dan nama akun pengguna di navbar.

## Struktur File Terkait

```text
├── assets/
│   └── css/
│       └── style.css              # Gaya utama pelanggan, auth, dan panel vendor
├── includes/
│   ├── header.php
│   └── footer.php
├── vendor/
│   ├── index.php                  # Router, cek akses vendor, dan kerangka layout
│   ├── aksi.php                   # Handler POST + CSRF + redirect
│   └── halaman/
│       ├── dashboard.php
│       ├── layanan.php            # Tabel & form kelola layanan
│       ├── paket.php
│       ├── jadwal.php
│       ├── profil.php
│       └── notifikasi.php
└── index.php                      # Entry point & halaman pelanggan/auth
```

## Catatan Implementasi

* Pastikan stylesheet panel vendor dimuat setelah aturan global yang berpotensi menimpa layout, lalu lakukan *hard refresh* (`Ctrl + F5`) setelah mengubah CSS.
* Saat satu akun mengakses halaman pelanggan maupun Panel Vendor, pastikan pengecekan data pesanan/riwayat pelanggan tetap memfilter berdasarkan `id_pengguna` agar tidak tercampur dengan `id_vendor`.
* Jika menggunakan beberapa file CSS terpisah, hindari menduplikasi deklarasi `.vendor-shell` atau `.vendor-content` dengan nilai `max-width` / `display` yang saling bertabrakan.
