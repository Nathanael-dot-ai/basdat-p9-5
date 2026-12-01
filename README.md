# Sistem Manajemen Sewa Kost Cahaya Putra

Proyek Tugas Fase 4 — Mata Kuliah Basis Data, Kelompok V / Paralel IV, IPB University, 2026.

Aplikasi web PHP + MySQL untuk mengelola proses bisnis utama **pembayaran sewa bulanan**, dengan dukungan CRUD penghuni, kamar, dan fasilitas serta laporan pendapatan dan tunggakan. Skema basis data merupakan hasil rancangan Fase 3 yang dipertahankan (9 tabel), dengan tambahan 2 view read-only untuk keperluan pelaporan.

---

## 1. Isi paket

| Folder / berkas | Keterangan |
| --- | --- |
| `website/` | Kode sumber aplikasi web (PHP native, CSS, JavaScript, font lokal). |
| `database/kost_cahaya_putra.sql` | Skrip SQL lengkap: struktur tabel, constraint, data uji, dan view. |
| `presentasi/` | Slide presentasi 15 halaman (`.pptx` dan `.pdf`). |
| `docs/` | Dokumentasi aplikasi 2 halaman A4 (`.html` dan `.pdf`). |
| `screenshots/` | Tangkapan layar antarmuka (01–13) dan tangkapan tampilan `view/` untuk slide. |
| `README.md` | Petunjuk instalasi dan penggunaan (berkas ini). |

---

## 2. Kebutuhan sistem

- PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql`.
- MySQL 8.0 / MariaDB 10.6 atau lebih baru.
- Apache (XAMPP / Laragon) atau PHP built-in server.
- Browser modern (Chrome, Edge, atau Firefox).

---

## 3. Cara menjalankan aplikasi

### Opsi A — XAMPP / phpMyAdmin

1. Pastikan Apache dan MySQL sudah berjalan.
2. Buka `http://localhost/phpmyadmin`, buat database baru dengan nama `kost_cahaya_putra`.
3. Pilih database tersebut, lalu impor berkas `database/kost_cahaya_putra.sql`.
4. Salin seluruh isi folder `website/` ke `htdocs/` (misalnya `htdocs/kost/`).
5. Buka `config/db.php` dan sesuaikan konstanta:
   - `DB_HOST = '127.0.0.1';`
   - `DB_PORT = 3306;`
   - `DB_NAME = 'kost_cahaya_putra';`
   - `DB_USER = 'root';`
   - `DB_PASS = '';`
6. Buka `http://localhost/kost/login.php`.

### Opsi B — PHP built-in server

```bash
# Dari folder proyek
php -S 127.0.0.1:8000 -t website
```

Lalu buka `http://127.0.0.1:8000/login.php`.

### Akun demo

| Username | Password |
| --- | --- |
| `admin` | `admin123` |

Kredensial disimpan sebagai hash password pada `config/auth.php`. Untuk penggunaan produksi, disarankan memindahkan akun ke tabel pengguna, mengubah kredensial default, dan mengaktifkan HTTPS.

---

## 4. Fitur utama

- **Dashboard**: KPI penghuni, pendapatan periode berjalan, tunggakan, okupansi, tren pendapatan, dan peta kamar.
- **Pembayaran (proses bisnis utama)**: mencatat transaksi, mengubah data, menandai lunas, mencari/filter, dan menghapus dengan konfirmasi modal.
- **Penghuni**: mengelola profil, penempatan kamar, dan riwayat pembayaran.
- **Kamar**: mengelola unit, harga sewa, status, serta fasilitas kamar.
- **Fasilitas**: master data fasilitas beserta jumlah pemakaian.
- **Laporan & Tunggakan**: rekap pendapatan per periode, komposisi metode pembayaran, okupansi, dan daftar tagihan belum lunas; siap dicetak.

---

## 5. Arsitektur dan keamanan

- PHP native 8.3 dengan PDO prepared statements untuk seluruh query berparameter.
- CSRF token pada setiap formulir dan aksi perubahan data.
- Escaping output melalui helper `e()` untuk mencegah XSS.
- Session login dengan regenerasi ID dan `require_login()` pada halaman internal.
- Integritas data dijaga oleh foreign key, constraint `UNIQUE`, dan `CHECK` pada basis data.
- Validasi implementasi: dua penghuni dalam satu kamar ditolak; pembayaran ganda pada periode yang sama ditolak; penghapusan data yang masih memiliki riwayat ditolak.

Struktur folder aplikasi:

```
website/
├── index.php                 dashboard & ringkasan operasional
├── login.php · logout.php    autentikasi pengurus
├── config/                   bootstrap, koneksi PDO, autentikasi
├── includes/                 header, footer, helper, ikon SVG
├── assets/                   CSS, JavaScript, font lokal, favicon
├── pembayaran/               CRUD transaksi + aksi "tandai lunas"
├── penghuni/                 CRUD penghuni & penempatan kamar
├── kamar/                    CRUD kamar & fasilitas kamar
├── fasilitas/                CRUD master fasilitas
└── laporan/                  rekap pendapatan & tunggakan
```

---

## 6. Ringkasan basis data

Sembilan tabel inti: `pemilik`, `pengurus`, `kamar`, `penghuni`, `senior`, `fasilitas`, `detail_fasilitas_kamar`, `penggunaan_fasilitas`, dan `pembayaran`.

Dua view tambahan (read-only):

- `v_pembayaran_detail` — pembayaran yang sudah digabung dengan data penghuni dan kamar.
- `v_tunggakan` — daftar tagihan dengan status belum lunas / menunggak.

Data uji: 8 penghuni aktif, 10 kamar, 8 fasilitas, dan 21 transaksi pembayaran untuk periode September–November 2026.
