# Inventaris Aset IT

Aplikasi web untuk mencatat perangkat IT kantor: pemakai, kondisi, dan riwayat servisnya. Setiap perangkat punya QR code yang bisa dipindai untuk membuka datanya.

Proyek portofolio oleh **Alim Afandi**.

## Fitur

- Data perangkat dengan kode aset otomatis (contoh: `IT-LTP-2026-0001`)
- Serah terima dan pengembalian perangkat
- Riwayat servis dan jadwal perawatan rutin
- Label QR code (PDF)
- Laporan kerusakan
- Dashboard: status perangkat, perawatan jatuh tempo, garansi hampir habis
- Impor dan ekspor Excel
- Log perubahan dan arsip perangkat (tanpa hapus permanen)

## Teknologi

Laravel 12, PHP 8.3, Filament 4, MySQL, simple-qrcode, laravel-dompdf, Laravel Excel, PHPUnit.

## Screenshot

Simpan gambar di folder `docs/screenshots/` dengan nama berikut.

| Dashboard | Daftar perangkat |
| --- | --- |
| ![Dashboard](docs/screenshots/dashboard.png) | ![Daftar perangkat](docs/screenshots/aset.png) |

| Detail perangkat | Label QR |
| --- | --- |
| ![Detail perangkat](docs/screenshots/detail.png) | ![Label QR](docs/screenshots/label.png) |

## Instalasi

Kebutuhan: PHP 8.3 (ekstensi `intl`, `zip`, `gd`, `pdo_mysql`, `pdo_sqlite`), Composer, MySQL, Git.

1. Clone proyek dan pasang paket:

   ```bash
   git clone https://github.com/USERNAME/inventaris-it.git
   cd inventaris-it
   composer install
   ```

2. Buat file pengaturan. Di Windows Command Prompt, ganti `cp` dengan `copy`.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Buat database `inventaris_it`, lalu sesuaikan `.env`:

   ```ini
   APP_URL=http://localhost:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inventaris_it
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Buat tabel beserta data contoh, lalu jalankan:

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

5. Buka `http://localhost:8000/admin`.

## Akun demo

| Peran | Email | Password | Hak akses |
| --- | --- | --- | --- |
| Admin | `admin@demo.test` | `password` | Semua data, pengguna, arsip perangkat |
| Teknisi IT | `teknisi@demo.test` | `password` | Perangkat, servis, serah terima |
| Karyawan | `karyawan@demo.test` | `password` | Perangkat sendiri, lapor kerusakan |

> Akun ini hanya untuk pengembangan lokal. Jangan jalankan seeder demo di server produksi.

## Mencoba QR dari HP

1. Hubungkan HP dan laptop ke Wi-Fi yang sama.
2. Ubah `APP_URL` menjadi `http://IP-LAPTOP:8000`.
3. Jalankan `php artisan serve --host=0.0.0.0`.
4. Cetak label dari daftar perangkat, lalu pindai.

## Pengujian

```bash
php artisan test
```

Yang diuji: serah terima ganda ditolak, status berubah saat servis, karyawan tidak bisa membuka perangkat orang lain, dan tamu diarahkan ke login.

## Keamanan

- Hak akses diperiksa di server dengan Laravel Policy.
- Login dan form laporan kerusakan dibatasi jumlah percobaannya.
- Di produksi, gunakan `APP_DEBUG=false`, HTTPS, dan backup database harian.
- Jangan menyimpan password perangkat atau Wi-Fi di kolom spesifikasi.

## Rencana berikutnya

- Aplikasi mobile
- Pemindaian jaringan otomatis
- Pengadaan barang
