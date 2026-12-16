---
title: TIKETIN
emoji: 🎟️
colorFrom: blue
colorTo: indigo
sdk: docker
app_port: 7860
---

# TIKETIN

| Nama | NRP |
| --- | --- |
| Cornelius Andika | 5025241123 |
| Rendy Tanuwijaya | 5025241099 |

Aplikasi pemesanan dan pengelolaan tiket acara berbasis **CodeIgniter 4**, PHP 8.2+, dan MySQL/MariaDB.

![Beranda TIKETIN](docs/screenshots/beranda.png)

## Tampilan

### Customer

| Daftar acara | Detail acara dan pilih tiket |
| --- | --- |
| ![Daftar acara](docs/screenshots/daftar-acara.png) | ![Detail acara](docs/screenshots/detail-acara.png) |
| **E-ticket dengan QR Code** | **Halaman masuk** |
| ![E-ticket](docs/screenshots/e-ticket.png) | ![Login](docs/screenshots/login.png) |

### Admin dan Event Organizer

| Dashboard | Kelola acara |
| --- | --- |
| ![Dashboard admin](docs/screenshots/dashboard-admin.png) | ![Kelola acara](docs/screenshots/kelola-acara.png) |
| **Laporan (ekspor PDF dan Excel)** | |
| ![Laporan](docs/screenshots/laporan.png) | |

### Ticket Officer

| Hasil validasi QR | Tanda layar penuh saat scan berhasil |
| --- | --- |
| ![Hasil scan](docs/screenshots/scan-berhasil.png) | ![Kilatan hasil scan](docs/screenshots/scan-flash.png) |

### Tampilan ponsel

<img src="docs/screenshots/beranda-mobile.png" alt="Beranda di ponsel" width="300">

### Video Demp

[LINK](https://drive.google.com/file/d/1lm69tPWU0ExAMtho7BAUzvTm5aJXCjvf/view?usp=sharing)

## Fitur

- **Autentikasi & RBAC**: registrasi, login (dibatasi 5 percobaan/menit per IP), logout, lupa/reset password lewat email, 4 role (Super Admin, Event Organizer, Ticket Officer, Customer), status aktif/nonaktif akun, halaman profil dan riwayat aktivitas untuk semua role.
- **Manajemen acara**: CRUD acara, kategori acara, jadwal, lokasi, poster, status publikasi (draf/terbit/arsip), penugasan petugas. Acara baru selalu disimpan sebagai draf dan baru bisa terbit setelah punya kategori tiket.
- **Manajemen tiket**: beberapa kategori per acara, harga, kuota, reservasi, maksimal pembelian per transaksi, periode penjualan, status aktif.
- **Booking**: checkout dengan data peserta per tiket, reservasi stok atomik dengan row lock, kode booking unik, batas waktu pembayaran (default 15 menit, bisa diubah), pembatalan otomatis saat kedaluwarsa, riwayat booking.
- **Pembayaran**: tagihan per metode, webhook bertanda tangan HMAC-SHA256, idempotent, penolakan pembayaran terlambat, verifikasi manual, refund, histori, bukti transaksi PDF.
- **E-ticket**: terbit otomatis setelah lunas (satu tiket per peserta), kode tiket unik, token QR acak, unduh PDF, kirim ke email.
- **Validasi QR**: pemindai kamera + input manual, check-in atomik, penolakan tiket terpakai/belum lunas/dibatalkan/acara lain, semua percobaan (berhasil dan ditolak) tercatat dengan waktu dan petugas.
- **Laporan**: 7 jenis laporan (acara, penjualan, pembayaran, pendapatan per acara, per kategori tiket, peserta, kehadiran) dengan filter periode/acara, ekspor PDF dan Excel.
- **Dashboard**: statistik per role, grafik penjualan 14 hari, acara populer, rekap check-in, transaksi terbaru.
- **Pengaturan**: Super Admin mengatur biaya admin, batas waktu pembayaran, email kontak, dan metode pembayaran aktif.

## Kebutuhan

- PHP 8.2+ dengan ekstensi `mysqli`, `intl`, `gd`, `zip`, `mbstring`
- Composer 2
- MySQL 8 / MariaDB 10.4+

## Instalasi

```bat
composer install
copy env .env
php spark key:generate
```

Sunting `.env`:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'
database.default.hostname = localhost
database.default.database = tiketin
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
```

Buat database lalu jalankan migrasi dan seeder:

```bat
mysql -u root -e "CREATE DATABASE tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
php spark migrate
php spark db:seed RoleSeeder
php spark db:seed EventCategorySeeder
php spark db:seed UserSeeder
php spark db:seed DemoSeeder
```

Jalankan aplikasi:

```bat
php spark serve --port 8080
```

Buka `http://localhost:8080`.

Debug Toolbar CodeIgniter dimatikan secara default supaya halaman tetap ringan. Untuk menyalakannya saat debugging, tambahkan `debugToolbar = true` di `.env`.

## Akun demo

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | admin@tiketin.id | Password123! |
| Event Organizer | organizer@tiketin.id | Password123! |
| Ticket Officer | officer@tiketin.id | Password123! |
| Customer | customer@tiketin.id | Password123! |

Seeder demo hanya untuk pengembangan. Untuk produksi, cukup jalankan `RoleSeeder` lalu daftarkan akun admin sendiri.

## Alur kerja

1. Organizer membuat acara, menambah kategori tiket, menugaskan petugas, lalu menerbitkan acara.
2. Customer memilih tiket, mengisi data peserta di halaman checkout, lalu membuat booking. Stok langsung direservasi selama batas waktu pembayaran.
3. Customer memilih metode dan membayar. Webhook gateway memverifikasi signature dan nominal, mengubah booking menjadi `paid`, memindahkan stok dari `reserved` ke `sold`, dan menerbitkan e-ticket dalam satu transaksi. E-ticket dikirim ke email jika SMTP sudah diatur.
4. Petugas memindai QR di pintu masuk. Sistem memeriksa penugasan petugas, acara, status pembayaran, dan status tiket, lalu mencatat check-in secara atomik.
5. Admin dan Organizer memantau dashboard, mengunduh laporan, dan memproses refund jika diperlukan.

## Endpoint utama

| Method | URL | Akses | Keterangan |
| --- | --- | --- | --- |
| GET | `/events`, `/events/{slug}` | publik | daftar dan detail acara |
| POST | `/auth/login`, `/auth/register` | tamu | login dan registrasi |
| POST | `/customer/checkout` | customer | halaman data peserta |
| POST | `/customer/bookings` | customer | membuat booking |
| GET | `/customer/bookings/{kode}/receipt` | customer | bukti transaksi PDF |
| POST | `/customer/payments` | customer | membuat tagihan |
| GET | `/customer/tickets/{kode}/pdf` | customer | e-ticket PDF |
| POST | `/customer/tickets/{kode}/email` | customer | kirim ulang e-ticket ke email |
| GET/POST/PUT/DELETE | `/admin/events[/{id}]` | admin, organizer | kelola acara |
| POST/PUT/DELETE | `/admin/events/{id}/tickets`, `/admin/tickets/{id}` | admin, organizer | kelola kategori tiket |
| POST/DELETE | `/admin/events/{id}/officers[/{officerId}]` | admin, organizer | penugasan petugas |
| GET | `/admin/bookings`, `/admin/payments`, `/admin/e-tickets` | admin, organizer | data transaksi |
| POST | `/admin/bookings/{kode}/refund` | admin, organizer | refund booking lunas |
| GET | `/admin/reports/{jenis}/{pdf\|excel}` | admin, organizer | ekspor laporan |
| GET/POST | `/admin/users`, `/admin/categories`, `/admin/settings` | admin | master data dan pengaturan |
| POST | `/officer/validate` | officer, admin, organizer | validasi QR (JSON) |
| POST | `/webhooks/payment` | gateway | callback pembayaran |

Form HTML memakai field tersembunyi `_method` untuk request `PUT` dan `DELETE`.

## Alur pembayaran (webhook)

```
POST /webhooks/payment
X-Payment-Signature: <hmac>
Content-Type: application/json

{"reference":"PAY-...","status":"paid","amount":"155000.00","event_id":"EVT-1"}
```

Signature = `HMAC-SHA256("reference|status|amount", webhookSecret)`. Nilai `amount` harus sama dengan nominal tagihan. Callback yang sama boleh dikirim berulang kali (idempotent). Jika pembayaran masuk setelah booking kedaluwarsa, stok tidak diambil lagi dan pembayaran dicatat untuk refund manual.

Di lingkungan `development` tersedia tombol **Simulasikan pembayaran lunas** dan endpoint `GET /dev/expire-bookings`. Keduanya tidak aktif di `production`.

## Konfigurasi produksi

Tambahkan ke `.env`:

```ini
CI_ENVIRONMENT = production
app.baseURL = 'https://tiketin.example.com/'
app.forceGlobalSecureRequests = true

tiketin.webhookSecret = isi-dengan-string-acak-panjang

email.protocol = smtp
email.SMTPHost = smtp.example.com
email.SMTPUser = no-reply@example.com
email.SMTPPass = password-smtp
email.SMTPPort = 587
email.SMTPCrypto = tls
email.fromEmail = no-reply@example.com
email.fromName = TIKETIN
```

Status HTTPS, email, dan secret webhook bisa dicek di halaman **Pengaturan** (Super Admin).

## Deploy dengan Docker

`docker-compose.yml` menjalankan empat container:

| Container | Isi |
| --- | --- |
| `app` | PHP 8.3 + Apache. Saat menyala otomatis menjalankan migrasi dan mengisi role serta kategori acara (tanpa akun demo) |
| `db` | MariaDB 11.4, data disimpan di volume `db-data` |
| `scheduler` | Menjalankan `bookings:expire` tiap menit dan `db:backup --keep 14` tiap jam 02.00 |
| `caddy` | Web server depan, memasang dan memperpanjang sertifikat HTTPS otomatis |

Di server (port 80 dan 443 terbuka, domain sudah mengarah ke server), buat file `.env` berisi:

```ini
DOMAIN=tiketin.example.com
DB_PASSWORD=password-acak
DB_ROOT_PASSWORD=password-acak-lain
ENCRYPTION_KEY=64-karakter-hex
WEBHOOK_SECRET=string-acak-panjang
```

Lalu:

```bash
docker compose up -d --build
docker compose exec -u www-data app php spark tiketin:admin
```

Perintah kedua membuat akun Super Admin pertama. Perintah yang sama dipakai untuk mengganti password admin yang lupa.

SMTP (opsional) diisi di file `email.env` dengan nama variabel bergaya `email_SMTPHost=smtp.example.com`, lalu `docker compose up -d`.

Untuk update: `git pull` lalu `docker compose up -d --build`. Data database, poster, log, dan backup tersimpan di volume, jadi tidak hilang.

## Tugas terjadwal

Booking kedaluwarsa juga diproses otomatis saat aplikasi diakses (paling sering sekali per menit). Untuk produksi, jalankan perintah berikut tiap menit lewat cron atau Windows Task Scheduler:

```bat
php spark bookings:expire
```

Backup database (disimpan di `writable/backups`, 14 file terbaru dipertahankan):

```bat
php spark db:backup --keep 14
```

Lokasi `mysqldump` bisa diatur lewat `tiketin.mysqldumpPath` di `.env`.

## Testing

Test memakai database MySQL terpisah `tiketin_test` (diatur di `phpunit.dist.xml`):

```bat
mysql -u root -e "CREATE DATABASE tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
vendor\bin\phpunit --no-coverage
```

Cakupan: perhitungan total harga, reservasi stok dan pencegahan overselling, batas pembelian dan periode penjualan, pembatalan dan booking kedaluwarsa, signature/nominal/idempotency webhook, pembayaran terlambat, refund, check-in sukses dan penolakan (tiket terpakai, acara lain, belum lunas, di luar penugasan), login valid/invalid, registrasi, lupa/reset password (token sekali pakai dan kedaluwarsa), CSRF, RBAC tiap role, tambah/edit/terbit/arsip/hapus acara, escape XSS, validasi upload poster, alur pembelian lengkap lewat HTTP, angka rekap laporan (penjualan, pendapatan, kategori tiket, peserta, kehadiran) beserta filter dan batasan organizer, serta ekspor PDF/Excel, dan perintah pemasangan server (isi data awal, buat admin).

## Struktur

```
app/
├── Commands/               # bookings:expire, db:backup, tiketin:admin, tiketin:seed-awal
├── Config/
│   ├── Routes.php          # routing + filter role
│   ├── Filters.php         # csrf global, alias auth/guest/role/throttle
│   └── Tiketin.php         # nilai default biaya admin, batas waktu, metode bayar
├── Controllers/
│   ├── AuthController.php / ProfileController.php
│   ├── HomeController.php / EventController.php
│   ├── CustomerController.php / BookingController.php
│   ├── PaymentController.php / ETicketController.php
│   ├── ValidationController.php / DashboardController.php
│   ├── Admin/              # pengguna, kategori, log aktivitas, pengaturan
│   └── Manage/             # acara, tiket, booking, pembayaran, e-ticket, laporan
├── Filters/                # AuthFilter, GuestFilter, RoleFilter, ThrottleFilter
├── Models/
├── Services/
│   ├── BookingService.php       # reservasi stok, pembatalan, refund, expiry
│   ├── PaymentService.php       # tagihan, callback, idempotency
│   ├── TicketService.php        # penerbitan e-ticket
│   ├── CheckInService.php       # validasi & check-in atomik
│   ├── NotificationService.php  # email e-ticket dan reset password
│   ├── QRCodeService.php
│   ├── ReportService.php
│   └── ExportService.php        # PDF (Dompdf) & Excel (PhpSpreadsheet)
├── Database/Migrations/
├── Database/Seeds/
├── Helpers/tiketin_helper.php
└── Views/
tests/
├── unit/                   # aturan bisnis dan upload poster tanpa database
├── database/               # service booking, pembayaran, check-in, laporan
└── feature/                # HTTP: login, registrasi, reset password, RBAC, kelola acara, alur pembelian
```

## Skema database

14 tabel: `roles`, `users`, `event_categories`, `events`, `ticket_categories`, `bookings`, `booking_items`, `payments`, `e_tickets`, `check_ins`, `payment_logs`, `activity_logs`, `event_officers`, `settings`.

Stok dihitung `available = quota - reserved_qty - sold_qty`. Semua perubahan stok memakai transaksi database dan `SELECT ... FOR UPDATE` dengan urutan kunci yang konsisten sehingga tidak terjadi overselling. Harga disimpan sebagai snapshot di `booking_items`, jadi perubahan harga tidak memengaruhi transaksi lama.

## Catatan keamanan

- Password di-hash dengan `PASSWORD_DEFAULT` (bcrypt), kebijakan minimal 8 karakter dengan huruf besar, kecil, angka, dan simbol.
- Login, registrasi, dan lupa password dibatasi per IP. Lupa password tidak membocorkan apakah email terdaftar.
- CSRF aktif global, dikecualikan hanya untuk `webhooks/*` yang diverifikasi lewat signature.
- Redirect setelah login hanya menerima path lokal (mencegah open redirect).
- Akses data difilter berdasarkan kepemilikan: organizer hanya acara miliknya, petugas hanya acara yang ditugaskan, customer hanya transaksi sendiri.
- Token QR acak 48 karakter heksadesimal, bukan nomor urut.
- Dompdf berjalan tanpa akses remote, gambar QR disisipkan sebagai data URI.
- Upload poster dibatasi tipe MIME dan ukuran, disimpan dengan nama acak di `public/uploads/posters`.
