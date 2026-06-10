# 📦 Inventory GST52

> Sistem Informasi Inventory Barang Berbasis Website untuk CV. Global Star Teknindo Bogor.
> Dibangun dengan PHP Native + MySQL — tanpa framework, tanpa ribet.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![XAMPP](https://img.shields.io/badge/XAMPP-Apache-FB7A24?style=flat-square&logo=xampp&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-10b981?style=flat-square)
![Status](https://img.shields.io/badge/Status-Stable-6366f1?style=flat-square)

---

## 💡 Tentang

**Inventory GST52** adalah aplikasi manajemen inventori gudang berbasis web yang dirancang
khusus untuk kebutuhan operasional CV. Global Star Teknindo Bogor — perusahaan distribusi
produk kimia dan perawatan industri bermerek GST52.

Sebelumnya, seluruh proses pencatatan barang masuk dan keluar dilakukan secara manual
menggunakan lembar penerimaan, buku harian, dan rekap Microsoft Excel yang tidak
terstruktur — sehingga rawan selisih data, tidak ada rekam jejak persetujuan, dan laporan
tidak tersedia secara tepat waktu.

Inventory GST52 hadir untuk menggantikan semua itu — dengan sistem digital yang
**terstruktur, akurat, dan dapat dipertanggungjawabkan**, dilengkapi alur pengajuan
barang yang melibatkan tiga peran pengguna sesuai hierarki organisasi gudang.

---

## ✨ Fitur

### Pengelolaan Inventori
- 📥 **Barang Masuk** — Staf Gudang mencatat penerimaan barang dari supplier, lengkap dengan upload dokumen surat jalan (PDF/JPG/PNG), konfirmasi tabel langsung setelah simpan.
- 📤 **Barang Keluar** — Pencatatan pengeluaran barang dengan konfirmasi tabel dan fitur cetak **Tanda Terima** yang memuat kolom tanda tangan penerima.
- 📦 **Data Barang** — CRUD master barang dengan pagination 10/halaman, kode barang manual berformat konsisten, filter kategori, dan indikator stok real-time.
- 🏷️ **Kategori Barang** — Kelola kategori secara mandiri langsung dari antarmuka, tanpa perlu menyentuh kode program.
- 🏭 **Supplier** — Kode supplier otomatis berbasis inisial nama (contoh: PT Aerosol Prima → `SUP-AP1`).

### Alur Pengajuan Barang
- 📋 **Pengajuan** — Staf Gudang mengajukan kebutuhan barang dengan alasan, memantau status, dan mencetak surat pengajuan yang telah disetujui.
- ✅ **Approval** — Kepala Gudang menyetujui atau menolak pengajuan disertai catatan keputusan. Setelah disetujui, Staf langsung mengeksekusi penerimaan dengan fitur **Isi dari Pengajuan** yang mengisi form secara otomatis.
- 🔁 **Alur Lengkap** — Staf ajukan → Kepala acc/tolak → Staf cetak surat → Staf input barang masuk → Status otomatis jadi Selesai.

### Pemantauan & Laporan
- 📊 **Pantau Stok** — Status stok real-time dengan indikator **Aman / Menipis / Kritis / Habis**, Kepala Gudang dapat mengatur batas stok minimum, dilengkapi fitur cetak.
- 📋 **Laporan** — Laporan transaksi dan rekap stok berdasarkan periode, dapat dicetak dan diekspor ke **PDF**.
- 🔄 **Riwayat Transaksi** — Semua transaksi barang masuk dan keluar dengan pagination dan filter lengkap.

### Manajemen Sistem
- 👥 **Manajemen Pengguna** — Admin mengelola seluruh akun, mengatur hak akses, dan mereset password. Staf Gudang tidak dapat mengubah password sendiri.
- 🌙☀️ **Dark / Light Mode** — Toggle tema tersimpan per sesi login.

---

## 🖼️ Preview

> Tambahkan screenshot di folder `/screenshots` lalu sesuaikan tabel di bawah ini.

| Login | Dashboard |
|-------|-----------|
| ![login](screenshots/login.png) | ![dashboard](screenshots/dashboard.png) |

| Pengajuan Barang | Approval Pengajuan |
|------------------|--------------------|
| ![pengajuan](screenshots/pengajuan.png) | ![approval](screenshots/approval.png) |

| Barang Masuk | Pantau Stok |
|--------------|-------------|
| ![masuk](screenshots/barang_masuk.png) | ![stok](screenshots/stok.png) |

---

## 👥 Hak Akses Pengguna

| Fitur | Admin Gudang | Kepala Gudang | Staf Gudang |
|-------|:---:|:---:|:---:|
| Input Barang Masuk | ❌ | ❌ | ✅ |
| Input Barang Keluar | ❌ | ❌ | ✅ |
| Buat Pengajuan Barang | ❌ | ❌ | ✅ |
| Approval Pengajuan | ✅ | ✅ | ❌ |
| Edit Stok Minimum | ✅ | ✅ | ❌ |
| Tambah & Edit Barang | ❌ | ❌ | ✅ |
| Lihat Laporan & Transaksi | ✅ | ✅ | ❌ |
| Kelola Kategori & Supplier | ✅ | ❌ | ❌ |
| Manajemen Pengguna | ✅ | ❌ | ❌ |
| Reset Password User | ✅ | ❌ | ❌ |

---

## 🛠️ Tech Stack

```
PHP 8.x        – Backend, logika bisnis, autentikasi, routing
MySQL 8.0      – Database relasional (InnoDB, foreign key constraints)
HTML5 + CSS3   – Antarmuka, CSS variables untuk Dark/Light theming
JavaScript     – Vanilla JS, prefill form, modal, pagination
jsPDF          – Export laporan ke PDF langsung dari browser
Apache/XAMPP   – Web server lokal
```

Tidak ada framework, tidak ada Composer, tidak ada npm.
Clone → import SQL → buka di browser. Selesai.

---

## 🚀 Instalasi

### Dengan XAMPP (Lokal)

```bash
# Clone repository
git clone https://github.com/username/inventory-gst52.git

# Pindah ke folder htdocs
cp -r inventory-gst52 C:/xampp/htdocs/inventory-gst52
```

Import database:
1. Buka `http://localhost/phpmyadmin`
2. Buat database baru: `inventory_gst52`
3. Import file `database/inventory_gst52.sql`
4. Buat folder `uploads/dokumen/` di dalam folder project (jika belum ada)

Buka di browser:
```
http://localhost/inventory-gst52/login.php
```

### Dengan Hosting (Online)

1. Upload seluruh file ke folder `public_html/inventory-gst52/` via FileManager atau FTP
2. Buat database baru di cPanel → import `database/inventory_gst52.sql`
3. Edit `includes/koneksi.php` — sesuaikan `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
4. Pastikan folder `uploads/dokumen/` memiliki permission `755`
5. Akses via domain

---

## 🔑 Akun Default

| Role | Username | Password |
|------|----------|----------|
| Admin Gudang | `admin` | `password123` |
| Kepala Gudang | `kaGudang` | `password123` |
| Staf Gudang | `staf1` | `password123` |
| Staf Gudang | `staf2` | `password123` |

> ⚠️ Ganti password seluruh akun setelah pertama login melalui menu **Manajemen Pengguna** (Admin).

---

## ⚙️ Konfigurasi

Edit `includes/koneksi.php`:

```php
define('DB_HOST', 'localhost');        // Host database
define('DB_NAME', 'inventory_gst52'); // Nama database
define('DB_USER', 'root');            // Username MySQL
define('DB_PASS', '');                // Password MySQL
```

---

## 📁 Struktur Folder

```
inventory-gst52/
│
├── includes/
│   ├── koneksi.php        ← Koneksi DB + helper functions
│   ├── header.php         ← Sidebar, topbar, CSS global, Dark/Light Mode
│   └── footer.php         ← Closing tag + JS global
│
├── database/
│   └── inventory_gst52.sql ← Import ini ke phpMyAdmin
│
├── uploads/
│   └── dokumen/           ← Dokumen surat jalan dari supplier (auto-generated)
│
├── assets/
│   └── img/               ← Logo dan aset gambar
│
├── login.php              ← Halaman login
├── logout.php             ← Proses logout
├── index.php              ← Dashboard
├── data_barang.php        ← Master barang + pagination
├── barang_masuk.php       ← Input penerimaan barang (Staf)
├── barang_keluar.php      ← Input pengeluaran barang (Staf)
├── pengajuan.php          ← Buat & pantau pengajuan (Staf)
├── approval.php           ← Approval pengajuan (Kepala / Admin)
├── stok.php               ← Pantau stok real-time
├── laporan.php            ← Laporan & export PDF
├── transaksi.php          ← Riwayat semua transaksi
├── kategori.php           ← Kelola kategori barang
├── supplier.php           ← Kelola data supplier
├── users.php              ← Manajemen pengguna
└── profil.php             ← (Dinonaktifkan — password dikelola Admin)
```

---

## 🔒 Keamanan

- Password di-hash dengan **bcrypt** (`password_hash` / `password_verify`)
- Seluruh query menggunakan **MySQLi prepared statements** — aman dari SQL Injection
- Role-based access control (RBAC) di setiap halaman
- Upload file dibatasi hanya PDF/JPG/PNG maksimal 5MB
- Folder `uploads/` dilindungi `.htaccess` — file PHP tidak bisa dieksekusi

---

## 🗺️ Roadmap

- [ ] Notifikasi email otomatis saat pengajuan disetujui/ditolak
- [ ] Export laporan ke Excel (.xlsx)
- [ ] Grafik tren stok dan transaksi di dashboard
- [ ] Fitur pencarian global lintas halaman
- [ ] Multi-gudang / multi-cabang
- [ ] Log aktivitas pengguna (audit trail lengkap)
- [ ] API endpoint untuk integrasi sistem lain

---

## 🤝 Kontribusi

Pull request, issue, dan saran sangat disambut.

```bash
# Fork → clone → buat branch baru
git checkout -b feature/nama-fitur

# Commit
git commit -m "feat: tambah fitur X"

# Push & buat Pull Request
git push origin feature/nama-fitur
```

---

## 📄 Lisensi

[MIT License](LICENSE) — bebas digunakan dan dimodifikasi
dengan menyertakan atribusi.

---

<div align="center">
  <b>Inventory GST52</b> — Pengelolaan inventori gudang yang terstruktur, akurat, dan dapat dipertanggungjawabkan.
  <br><br>
  Dikembangkan sebagai Tugas Akhir Program Studi Sistem Informasi (D3)<br>
  Universitas Bina Sarana Informatika — 2026
</div>
