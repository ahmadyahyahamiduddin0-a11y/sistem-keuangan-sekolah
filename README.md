# Sistem Keuangan Sekolah

Aplikasi manajemen keuangan sekolah berbasis **Laravel 13**, **Tailwind CSS**, **Alpine.js**, **Chart.js**, **DomPDF**, **Spatie Permission**, dan **Spatie Activitylog**.

## Fitur Utama

- **Master Data**: Tahun Ajaran, Kelas & Jurusan, Data Siswa (termasuk impor CSV/XLSX), dan Pos Pembayaran (Bulanan / Bebas).
- **Tagihan Massal & Kasir**: Generate tagihan otomatis, transaksi multi-item, nomor kuitansi otomatis (`KWT/YYYY/MM/XXXX`), cetak PDF ukuran A5 landscape, dan alur pengajuan pembatalan (disetujui/ditolak khusus **Bendahara**).
- **Notifikasi WhatsApp Gateway (Queue Database)**: Service HTTP REST API fleksibel (Fonnte / Generic), pengaturan token & template pesan dinamis, log pengiriman + tombol **Kirim Ulang**, pengiriman otomatis saat transaksi kasir, tombol manual di riwayat transaksi, dan pengingat tunggakan SPP terjadwal (`wa:pengingat-tunggakan`) dengan jeda 10 detik per pesan.
- **Kas Umum, Laporan & Dasbor Analitik**: Pencatatan kas masuk non-siswa (mis. Dana BOS) dan kas keluar beserta upload bukti nota/transfer (gambar/PDF), Laporan Arus Kas Harian/Bulanan, Rekap Pembayaran & Tunggakan per Kelas, ekspor **PDF siap cetak** (kop & tanda tangan pimpinan) & **Excel/CSV**, serta grafik **Chart.js** 6 bulan terakhir.
- **RBAC & Audit Log**: 4 role (`super_admin`, `tata_usaha`, `bendahara`, `kepala_sekolah`) dan halaman **Audit Log** khusus `super_admin` & `kepala_sekolah` yang mencatat login, pembayaran, pembatalan, kas umum, dan perubahan pengaturan WA.

---

## Prasyarat

- **PHP** `>= 8.3` (beserta ekstensi `mbstring`, `openssl`, `pdo`, `pdo_mysql`/`pdo_sqlite`, `curl`, `zip`, `gd`, `fileinfo`)
- **Composer** `>= 2.x`
- **Node.js** `>= 18` & **NPM**
- **MySQL / MariaDB** (atau SQLite)

---

## Panduan Instalasi

1. **Clone repository & masuk ke direktori proyek**
   ```bash
   git clone https://github.com/ahmadyahyahamiduddin0-a11y/sistem-keuangan-sekolah.git
   cd sistem-keuangan-sekolah
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Salin file environment & generate application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Atur koneksi database & queue di `.env`**
   ```env
   APP_ENV=local
   APP_DEBUG=true
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistem_keuangan_sekolah
   DB_USERNAME=root
   DB_PASSWORD=

   QUEUE_CONNECTION=database
   ```

5. **Jalankan migrasi & seeder**
   ```bash
   php artisan migrate --seed
   ```
   > **Catatan:** Pada Windows dengan XAMPP multipel, pastikan memakai binary PHP `>= 8.3` (misalnya `C:\xampp2\php\php.exe artisan migrate --seed`).

6. **Build asset frontend (Tailwind, Alpine.js, Chart.js)**
   ```bash
   npm run build
   ```

7. **Jalankan aplikasi secara lokal**
   ```bash
   php artisan serve
   ```
   Buka `http://localhost:8000` di browser.

### Akun Default Seeder

Segera ubah password setelah deployment pertama:

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | `admin@sekolah.test` | `password` |
| Tata Usaha | `tu@sekolah.test` | `password` |
| Bendahara | `bendahara@sekolah.test` | `password` |
| Kepala Sekolah | `kepsek@sekolah.test` | `password` |

---

## Menjalankan Queue Worker (WhatsApp Gateway)

Aplikasi memakai **Laravel Queue driver `database`** agar proses kirim pesan WhatsApp tidak memperlambat halaman kasir.

### Mode Pengembangan / Lokal
```bash
php artisan queue:work --tries=2
```

### Mode Produksi (Contoh Supervisor — Linux)
Buat file `/etc/supervisor/conf.d/keuangan-queue.conf`:
```ini
[program:keuangan-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/sistem-keuangan-sekolah/artisan queue:work database --sleep=3 --tries=2 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/sistem-keuangan-sekolah/storage/logs/queue-worker.log
```
Aktifkan worker:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start keuangan-queue:*
```

---

## Konfigurasi Cron Job (Pengingat WhatsApp Otomatis)

Command `wa:pengingat-tunggakan` sudah dijadwalkan di `routes/console.php` untuk berjalan otomatis **setiap tanggal 10 pukul 08:00** dengan jeda **10 detik** antar pesan agar aman dari pemblokiran.

### Linux Crontab
Tambahkan baris berikut lewat `crontab -e`:
```cron
* * * * * cd /var/www/sistem-keuangan-sekolah && php artisan schedule:run >> /dev/null 2>&1
```

### Uji Manual Command Pengingat
```bash
# Simulasi tanpa mengirim ke queue
php artisan wa:pengingat-tunggakan --dry-run

# Kirim nyata ke queue (jeda 10 detik per pesan)
php artisan wa:pengingat-tunggakan

# Filter bulan & tahun tertentu
php artisan wa:pengingat-tunggakan --bulan=7 --tahun=2026 --delay=10
```

---

## Pengujian Otomatis

```bash
php artisan test
```

## Catatan Keamanan Produksi

- Set `APP_ENV=production` dan `APP_DEBUG=false` di file `.env`.
- Segera ganti seluruh password akun default seeder.
- File bukti Kas Umum disimpan di disk privat `local` dan disajikan melalui route terautentikasi dengan header `X-Content-Type-Options: nosniff`.
- API Token WhatsApp Gateway tidak dicatat ke dalam tabel `activity_log`.
- Jangan commit file `.env` atau kredensial ke repository Git.

## Lisensi

Proyek ini dirilis di bawah lisensi MIT.
