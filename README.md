# Smart Kos — Sistem Informasi Manajemen Kos (Laravel 12)

Aplikasi pengelolaan kos untuk **5 kamar** dengan **listrik & air satu meter untuk seluruh bangunan**.
Pemilik bisa memantau **laba/rugi**, tunggakan, dan okupansi, serta **CCTV** (live view, snapshot, log kejadian, webhook NVR).

## Fitur

| Modul | Isi |
|---|---|
| Dashboard | Laba bulan ini & tahun berjalan, okupansi, tunggakan, grafik 12 bulan, status 5 kamar, kejadian CCTV terbaru, kontrak yang segera berakhir |
| Kamar | Data kamar (harga, fasilitas, status perbaikan), batas jumlah kamar lewat `.env` |
| Penghuni | Data penghuni (KTP, kontak darurat, kendaraan), tombol WhatsApp |
| Sewa / Check-in | Check-in, check-out, deposit, harga sewa per kontrak |
| Tagihan | Tagihan bulanan otomatis (idempoten), denda keterlambatan otomatis, biaya lain & diskon, cetak kwitansi, pengingat WhatsApp |
| Pembayaran | Pembayaran penuh/cicil (tunai, transfer, QRIS), riwayat per rentang tanggal |
| Listrik & Air | Tagihan bangunan per bulan (angka meter, pemakaian, nominal), grafik tren. Bisa **ditanggung pemilik** atau **dibagi rata** ke kamar terisi |
| Pengeluaran | Biaya operasional per kategori (WiFi, kebersihan, perbaikan, pajak, dll.) |
| Laporan Laba | Laporan laba rugi per rentang tanggal, per bulan, komposisi biaya, **export CSV (Excel)**, cetak |
| CCTV | Monitor live (HLS / MJPEG / snapshot / iframe NVR), proxy snapshot, log kejadian, tandai ditinjau, webhook NVR, cek kamera offline, notifikasi Telegram |
| Pengguna | Peran **Pemilik** (akses penuh) dan **Admin** (operasional, tanpa pengaturan/kamera/pengguna) |
| Pengingat Tagihan | Otomatis tiap hari pukul 08.00 (scheduler): email ke penghuni mulai 3 hari sebelum jatuh tempo, diulang tiap 3 hari, maksimal 5 kali per tagihan, plus ringkasan ke Telegram pemilik. Menu **Pengingat Tagihan** menampilkan daftar dan tombol WhatsApp berpesan siap kirim (untuk penghuni tanpa email). Penyewa melihat banner pengingat di portalnya. Jalankan manual: `php artisan kos:send-reminders` |
| Keamanan HTTPS | Cookie sesi otomatis hanya lewat HTTPS bila `APP_URL` berawalan `https://`, header keamanan dasar + HSTS, dan sertifikat HTTPS kamera selalu diverifikasi kecuali pemilik mengizinkan untuk kamera di jaringan lokal |
| Jejak Audit & Backup | Pemilik melihat siapa menambah/mengubah/menghapus data penting (pembayaran, tagihan, sewa, pengguna, dll.). Backup database harian otomatis (`php artisan kos:backup`, pukul 02.00 lewat scheduler) dan manual di menu **Backup Data** |
| Pendaftaran penyewa | Calon penyewa membuat akun di `/daftar` (peran **Penyewa**), otomatis tercatat di menu Penghuni. Portal `/portal` menampilkan kamar tersedia, sewa, dan tagihan miliknya sendiri. Tidak bisa membuka halaman pengelolaan |

## Kebutuhan

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`
- Composer 2
- Tidak perlu Node/NPM: tampilan memakai Tailwind CSS, Chart.js, dan hls.js dari CDN (butuh internet di browser)

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Buka http://localhost:8000 lalu masuk dengan akun dari seeder:

| Peran | Email | Password |
|---|---|---|
| Pemilik | owner@smartkos.test | password |
| Admin | admin@smartkos.test | password |

> Akun bawaan **wajib mengganti password saat login pertama**, dan menjalankan `db:seed` lagi tidak mereset password yang sudah diganti. Semua pengguna bisa mengubah password lewat ikon 🔐 di pojok kanan atas.
> **Lupa password:** tautan `/lupa-password` mengirim email atur ulang. Isi `MAIL_*` di `.env` dengan SMTP sungguhan; dengan `MAIL_MAILER=log` (bawaan) email hanya ditulis ke `storage/logs/laravel.log`.
> Untuk produksi, set `KOS_SEED_DEMO=false` sebelum `migrate --seed` agar hanya akun dan 5 kamar kosong yang dibuat.

### Memakai MySQL (XAMPP)

Default-nya SQLite (`database/database.sqlite`). Untuk MySQL, buat database `smart_kos` di phpMyAdmin lalu ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_kos
DB_USERNAME=root
DB_PASSWORD=
```

Lalu jalankan `php artisan migrate:fresh --seed`.

Sudah diuji di **MariaDB 10.1.37 (XAMPP lama)**, yang secara resmi di bawah versi minimum Laravel 12. Supaya tetap jalan, aplikasi ini:
- memakai `Schema::defaultStringLength(191)` di `AppServiceProvider` (batas index 767 byte),
- menyimpan kolom `security_events.payload` sebagai `longText`, bukan `json`,
- tidak memakai eager load + `limit()` (yang butuh window function `ROW_NUMBER()`, baru ada di MariaDB 10.2+).

Jika menambah fitur dan masih memakai XAMPP lama, hindari kolom `json` dan eager load dengan `limit()`. Disarankan meng-upgrade ke XAMPP dengan MariaDB 10.4+ / MySQL 8.

Untuk menjalankan tes di MySQL (database terpisah agar data tidak terhapus), buat database `smart_kos_test`, lalu:

```bash
DB_CONNECTION=mysql DB_DATABASE=smart_kos_test php artisan test
```

Tanpa variabel tersebut, `php artisan test` memakai SQLite in-memory.

## Konfigurasi untuk Programmer

Semua konfigurasi ada di [`config/kos.php`](config/kos.php) dan bisa diatur lewat `.env`.
Sebagian nilai bisa diubah pemilik di menu **Pengaturan Kos**. Nilai dari menu itu disimpan di tabel `settings` dan **menimpa** nilai `.env`. Tombol "Reset ke nilai .env" mengembalikannya.

| Key `.env` | Default | Keterangan |
|---|---|---|
| `KOS_NAME`, `KOS_ADDRESS`, `KOS_OWNER_NAME`, `KOS_PHONE` | – | Identitas kos (tampil di kwitansi) |
| `KOS_ROOM_COUNT` | 5 | Jumlah kamar yang dibuat seeder |
| `KOS_MAX_ROOMS` | 5 | Batas maksimum kamar di aplikasi |
| `KOS_ROOM_PREFIX` | `K-` | Prefix kode kamar (K-01 … K-05) |
| `KOS_DEFAULT_RENT` / `KOS_DEFAULT_DEPOSIT` | 800000 / 500000 | Harga sewa & deposit default (Rupiah) |
| `KOS_DUE_DAY` | 10 | Tanggal jatuh tempo tiap bulan (1–28) |
| `KOS_GRACE_DAYS` | 3 | Toleransi hari sebelum denda |
| `KOS_LATE_FEE` | 25000 | Denda tetap per tagihan (0 = tanpa denda) |
| `KOS_INVOICE_PREFIX` | `INV` | Prefix nomor tagihan |
| `KOS_GENERATE_DAY` | 1 | Tanggal tagihan dibuat otomatis oleh scheduler |
| `KOS_UTILITY_ALLOCATION` | `included` | `included` = listrik & air ditanggung pemilik; `split_equal` = dibagi rata ke kamar terisi |
| `KOS_UTILITY_LAG` | 1 | Tagihan listrik/air bulan N dibebankan ke tagihan bulan N+lag |
| `KOS_SEED_DEMO` | true | Isi data contoh saat `db:seed` |
| `CCTV_ENABLED` | true | Aktifkan modul CCTV |
| `CCTV_WEBHOOK_TOKEN` | – | Token webhook (`php -r "echo bin2hex(random_bytes(20));"`) |
| `CCTV_SNAPSHOT_REFRESH` | 5 | Interval refresh snapshot (detik) |
| `CCTV_TIMEOUT` | 5 | Timeout koneksi ke kamera (detik) |
| `CCTV_HEALTH_CHECK` | false | Cek kamera online/offline tiap 5 menit |
| `KOS_REMINDERS` | `true` | Pengingat tagihan otomatis (butuh scheduler & SMTP untuk email) |
| `KOS_REMINDER_BEFORE`, `KOS_REMINDER_REPEAT`, `KOS_REMINDER_MAX`, `KOS_REMINDER_TIME` | `3`, `3`, `5`, `08:00` | Mulai H-n, ulang tiap n hari, batas jumlah, jam kirim |
| `SESSION_SECURE_COOKIE` | otomatis | `true` memaksa cookie hanya lewat HTTPS (otomatis bila `APP_URL` https) |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` | – | Notifikasi Telegram (opsional) |
| `TELEGRAM_NOTIFY_EVENTS` | `person,intrusion,tamper,offline` | Jenis kejadian yang dikirim ke Telegram |

Kategori pengeluaran, metode pembayaran, jenis utilitas, dan jenis kejadian CCTV bisa ditambah langsung di `config/kos.php`.

## Cara Menghitung Laba

Perhitungan ada di [`app/Services/ProfitService.php`](app/Services/ProfitService.php) dan memakai **basis kas**:

```
Pemasukan   = pembayaran yang diterima pada rentang tanggal
              (dipecah proporsional: sewa, penggantian listrik/air, denda, lain-lain)
Pengeluaran = tagihan listrik + air bangunan (menurut periode pemakaian)
              + pengeluaran operasional (menurut tanggal)
Laba bersih = Pemasukan − Pengeluaran
```

Laporan juga menampilkan "Tagihan diterbitkan" (dasar akrual) dan biaya bersih listrik/air yang ditanggung pemilik.

### Listrik & air satu bangunan

Tagihan listrik/air dicatat **per bangunan**, bukan per kamar ([`InvoiceService`](app/Services/InvoiceService.php)):

- **`included`**: tagihan PLN/PDAM hanya menjadi pengeluaran pemilik.
- **`split_equal`**: total tagihan periode N dibagi rata ke kamar yang terisi pada tagihan periode N+lag. Sisa pembagian (rupiah) diberikan ke kamar pertama, sehingga jumlahnya selalu sama dengan total. Jika tidak ada kamar terisi, tidak ada yang ditagih.
  Jika tagihan listrik/air dicatat atau diubah setelah tagihan kamar dibuat, pembagiannya dihitung ulang otomatis.
  Untuk menghitung ulang secara manual: `php artisan kos:sync-utilities 2026-12`.

## Perintah Artisan & Scheduler

```bash
php artisan kos:generate-invoices [YYYY-MM]   # buat tagihan bulanan (aman dijalankan berulang)
php artisan kos:apply-late-fees               # kenakan denda tagihan yang terlambat
php artisan kos:sync-utilities YYYY-MM        # hitung ulang pembagian listrik/air
php artisan kos:cctv-check                    # cek kamera online/offline
```

Jadwal (di [`routes/console.php`](routes/console.php)): tagihan dibuat tiap tanggal `KOS_GENERATE_DAY` pukul 06.00, denda dicek setiap hari pukul 07.00, dan kamera dicek tiap 5 menit jika `CCTV_HEALTH_CHECK=true`.

- Development: `php artisan schedule:work`
- Server Linux (cron): `* * * * * cd /path/smart-kos && php artisan schedule:run >> /dev/null 2>&1`
- Windows: buat Task Scheduler yang menjalankan `php artisan schedule:run` setiap menit

## Integrasi CCTV

### 1. Menampilkan video

Browser **tidak bisa memutar RTSP** secara langsung. Pilih tipe tampilan per kamera di menu **Kamera CCTV**:

| Tipe | Kapan dipakai | Contoh URL |
|---|---|---|
| `snapshot` | Kamera IP dengan URL gambar JPEG. Gambar diambil **server** (proxy) dengan Basic/Digest Auth, jadi IP & password kamera tidak pernah sampai ke browser | Hikvision: `http://192.168.1.64/ISAPI/Streaming/channels/101/picture`<br>Dahua: `http://192.168.1.108/cgi-bin/snapshot.cgi` |
| `hls` | Video live lancar lewat go2rtc / MediaMTX / NVR | `http://192.168.1.10:1984/api/stream.m3u8?src=pintu_depan` |
| `mjpeg` | Kamera yang menyediakan stream MJPEG | `http://192.168.1.70/video.mjpg` |
| `iframe` | Menampilkan halaman web NVR / go2rtc | `http://192.168.1.10:1984/stream.html?src=pintu_depan` |

URL, username, dan password kamera disimpan **terenkripsi** (`APP_KEY`) di database. Jika `APP_KEY` diganti, data kamera harus diisi ulang.
Untuk tipe `hls`/`mjpeg`/`iframe`, browser pengguna harus bisa menjangkau alamat stream tersebut (satu jaringan, VPN, atau reverse proxy).
**Peringatan:** untuk ketiga tipe ini, URL stream dikirim ke browser setiap pengguna yang login. Jangan pernah menaruh username/password di URL tersebut; biarkan go2rtc/MediaMTX yang menyimpan login RTSP. Hanya tipe `snapshot` yang sepenuhnya diproxy oleh server.

#### Mengubah RTSP menjadi HLS dengan go2rtc (disarankan)

1. Unduh go2rtc dari https://github.com/AlexxIT/go2rtc/releases
2. Buat `go2rtc.yaml`:
   ```yaml
   streams:
     pintu_depan: rtsp://admin:PASSWORD@192.168.1.64:554/Streaming/Channels/101
     lorong: rtsp://admin:PASSWORD@192.168.1.65:554/cam/realmonitor?channel=1&subtype=0
   ```
3. Jalankan `go2rtc`, lalu isi URL kamera di Smart Kos dengan
   `http://IP-SERVER:1984/api/stream.m3u8?src=pintu_depan` (tipe `hls`)
   dan snapshot `http://IP-SERVER:1984/api/frame.jpeg?src=pintu_depan` (tipe `snapshot`).

Alternatif lain: [MediaMTX](https://github.com/bluenviron/mediamtx), yang menyediakan HLS di `http://IP:8888/<nama>/index.m3u8`.

### 2. Webhook kejadian (deteksi gerak / orang)

NVR, Frigate, Home Assistant, Node-RED, atau skrip bisa mengirim kejadian ke:

```
POST /api/cctv/events
Header: X-Kos-Token: <CCTV_WEBHOOK_TOKEN>    (atau Authorization: Bearer <token>)
Content-Type: application/json
Accept: application/json
```

```json
{
  "camera": "pintu-depan",
  "type": "person",
  "message": "Orang terdeteksi di gerbang",
  "occurred_at": "2026-12-12T22:15:00+07:00",
  "snapshot_base64": "<JPEG base64, opsional>"
}
```

- `camera`: kode kamera (lihat menu Kamera CCTV). Boleh kosong.
- `type`: `motion`, `person`, `intrusion`, `tamper`, `offline`, `online`, atau `manual`.
- Respon `201 {"id": 12, "camera_matched": true}`. Token salah: `401`. Batas: 60 request/menit.

Contoh tes:

```bash
curl -X POST http://localhost:8000/api/cctv/events \
  -H "X-Kos-Token: TOKEN_ANDA" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"camera":"pintu-depan","type":"motion","message":"Tes"}'
```

Contoh Home Assistant (`configuration.yaml`):

```yaml
rest_command:
  smart_kos_event:
    url: "http://IP-SERVER:8000/api/cctv/events"
    method: POST
    headers: { X-Kos-Token: "TOKEN_ANDA", Accept: "application/json" }
    content_type: "application/json"
    payload: '{"camera":"pintu-depan","type":"person","message":"{{ message }}"}'
```

Kejadian tampil di dashboard dan di menu **Log Kejadian**. Jenis yang ada di `TELEGRAM_NOTIFY_EVENTS` juga dikirim ke Telegram.

## Struktur Kode

```
app/
  Http/Controllers/        # Dashboard, Room, Tenant, Lease, Invoice, Payment, UtilityBill,
                           # Expense, Report, Cctv, Camera, Setting, User, Api/CctvWebhook
  Http/Middleware/EnsureOwner.php   # alias 'owner' (lihat bootstrap/app.php)
  Models/                  # Room, Tenant, Lease, Invoice, Payment, UtilityBill, Expense,
                           # Camera, SecurityEvent, Setting, User
  Services/
    InvoiceService.php     # pembuatan tagihan, pembagian listrik/air, denda
    ProfitService.php      # laba rugi, okupansi, tunggakan
    CctvService.php        # proxy snapshot, catat kejadian, health check
    TelegramNotifier.php
  Support/KosSettings.php  # pengaturan: database > config/kos.php
  helpers.php              # rupiah(), kos(), period_label()
config/kos.php             # semua konfigurasi Smart Kos
database/migrations/       # skema tabel (uang disimpan sebagai bilangan bulat Rupiah)
database/seeders/DatabaseSeeder.php
resources/views/           # Blade + Tailwind CDN
routes/web.php, routes/api.php, routes/console.php
tests/Feature/             # tes perhitungan tagihan, laba, webhook, dan semua halaman
```

## Pengujian

```bash
php artisan test
```

Tes memakai SQLite in-memory. Yang diuji: pembagian listrik/air (termasuk saat 0 kamar terisi), tagihan idempoten, denda, laba per bulan, pemecahan pembayaran, webhook CCTV, enkripsi kredensial kamera, hak akses, dan semua halaman menu.

## Catatan Produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`, dan buat `APP_KEY` baru.
- Ganti password akun bawaan dan isi `CCTV_WEBHOOK_TOKEN`.
- Pakai HTTPS jika diakses dari luar jaringan lokal.
- Jalankan `php artisan optimize` setelah deploy (cache config, route, dan view).
- Untuk tampilan tanpa internet, ganti CDN Tailwind/Chart.js/hls.js dengan file lokal atau build Vite.

## Hosting di Vercel

File pendukung: `vercel.json`, `api/index.php`, `.vercelignore` (PHP lewat runtime komunitas `vercel-php`).
Disk Vercel tidak permanen, jadi **SQLite tidak bisa dipakai**: siapkan MySQL online.

1. Buat database MySQL online lalu impor `database/smartkos.sql` (data contoh) atau jalankan `php artisan migrate --seed --force` dengan `DB_*` mengarah ke database itu.
2. Isi Environment Variables di Vercel: `APP_KEY`, `APP_URL` (`https://...`), `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. Bila database mewajibkan SSL, isi juga `MYSQL_ATTR_SSL_CA` (di Vercel: `/etc/pki/tls/certs/ca-bundle.crt`).
3. Jalankan `vercel --prod`.
4. **Segera** login dan ganti password kedua akun bawaan, karena password awalnya tertulis di README ini.

Yang tidak berjalan di Vercel: scheduler (tagihan, denda, dan pengingat otomatis; pakai tombol/perintah manual), menu Backup Data untuk MySQL, dan penyimpanan permanen gambar snapshot kejadian CCTV.
