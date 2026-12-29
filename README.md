# I Wash - Aplikasi Manajemen Laundry

Aplikasi web untuk mengelola pelanggan, layanan, transaksi, status cucian, pembayaran, dan laporan laundry.

## Fitur
- Login dengan peran Admin/Kasir dan Owner
- Kelola pelanggan dan layanan
- Transaksi dengan pembayaran tunai, transfer, atau QRIS
- Pelacakan status cucian dan cetak nota
- Laporan pendapatan (Owner)

## Teknologi
HTML, JavaScript, PHP (PDO), MariaDB.

## Cara Menjalankan (XAMPP)
1. Salin folder proyek ke `htdocs/londry`.
2. Jalankan Apache dan MySQL di XAMPP Control Panel.
3. Buka `http://localhost/londry/setup.php`, lalu buat akun Admin/Kasir.
4. Login di `http://localhost/londry/login.html`.

Konfigurasi database bisa diubah lewat environment variable `IWASH_DB_HOST`, `IWASH_DB_NAME`, `IWASH_DB_USER`, dan `IWASH_DB_PASS`.

### Membuat akun Owner
1. Buat hash kata sandi di terminal (XAMPP Shell):
   `php -r "echo password_hash('GANTI_KATA_SANDI', PASSWORD_DEFAULT);"`
2. Jalankan di phpMyAdmin, database `iwash`:
```sql
INSERT INTO users (nama, email, password, role, aktif)
VALUES ('Owner', 'owner@example.com', 'TEMPEL_HASH_DI_SINI', 'owner', 1);
```

## Dokumentasi
- SRS: [docs/SRS_AplikasiManajemenLaundry_Kel2](docs/SRS_AplikasiManajemenLaundry_Kel2.pdf)
- Diagram sistem: [docs/DIAGRAM.md](docs/DIAGRAM.md)
## Pengujian
- [docs/Pengujian Black Box Aplikasi I Wash](docs/Pengujian_Black_Box_Aplikasi_I_Wash.pdf)
