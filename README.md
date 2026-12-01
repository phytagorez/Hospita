# Hospita

Hospita adalah aplikasi web untuk reservasi dan administrasi klinik. Pasien dapat mencari jadwal dokter, membuat janji, dan menyimpan tiket antrean. Petugas dapat mengelola jadwal praktik, memproses kunjungan, mencatat pembayaran, serta mengunduh laporan.

## Fitur

| Pengguna | Fitur                                                                                                                                                                                                                      |
| -------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pasien   | Login, pengisian profil, pencarian jadwal dokter, reservasi sesuai kuota, tiket QR, riwayat kunjungan, pembatalan sebelum sesi dan sebelum check-in, serta akses nota.                                                     |
| Admin    | Dashboard kunjungan, check-in dengan kode tiket, pendaftaran walk-in, pengelolaan antrean, pengaturan poli dan jadwal dokter, pencarian pasien, pencatatan pembayaran tunai atau QRIS, serta ekspor laporan PDF dan Excel. |

Alur kunjungan dimulai dari pemilihan jadwal dan penerbitan tiket. Saat pasien tiba, petugas melakukan check-in, mengelola antrean hingga pemeriksaan selesai, lalu mencatat pembayaran di kasir.

## Teknologi

| Bagian            | Teknologi                                                           |
| ----------------- | ------------------------------------------------------------------- |
| Backend           | Laravel 13 dan PHP                                                  |
| Frontend          | Inertia.js 3, Vue 3, TypeScript, dan Tailwind CSS 4                 |
| Build dan routing | Vite+ dan Laravel Wayfinder                                         |
| Basis data        | MySQL untuk konfigurasi bawaan dan SQLite in-memory untuk pengujian |
| Kualitas kode     | Pest, Laravel Pint, Larastan/PHPStan, dan pemeriksaan TypeScript    |

## Instalasi lokal

Siapkan Git, **PHP 8.5**, Composer 2, **Node.js 22.18+ pada seri 22 atau 24.11+ pada seri 24**, npm, dan MySQL. Aktifkan ekstensi PHP `pdo_mysql`, `pdo_sqlite`, dan `zip` untuk koneksi database, pengujian, serta ekspor Excel. Di Windows dengan Laragon, jalankan MySQL dan pastikan versi PHP CLI sesuai saat menjalankan `php -v`.

1. Klon repositori dan pasang dependensi dari lockfile.

    ```bash
    git clone https://github.com/phytagorez/Hospita.git
    cd Hospita
    composer install
    npm ci
    ```

2. Salin konfigurasi awal. Gunakan perintah yang sesuai dengan terminal.

    **PowerShell**

    ```powershell
    Copy-Item .env.example .env
    ```

    **Bash**

    ```bash
    cp .env.example .env
    ```

3. Buat database kosong `rumah_sakit` di MySQL, lalu sesuaikan nilai berikut di `.env` dengan koneksi lokalmu.

    ```dotenv
    APP_URL=http://127.0.0.1:8000

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=rumah_sakit
    DB_USERNAME=root
    DB_PASSWORD=
    ```

4. Buat kunci aplikasi dan jalankan migrasi.

    ```bash
    php artisan key:generate
    php artisan migrate
    ```

5. Jalankan server pengembangan.

    ```bash
    composer dev
    ```

    Buka [Hospita di server lokal](http://127.0.0.1:8000). Perintah ini menjalankan Laravel, Vite, dan queue listener. Jika memakai virtual host Laragon, sesuaikan `APP_URL` dengan alamat yang dipakai untuk membuka aplikasi.

## Akun dan data awal

Isi `CLINIC_ADMIN_EMAIL` dengan email petugas yang ditunjuk dan `CLINIC_ADMIN_PASSWORD` dengan kata sandi akun tersebut di `.env`. Jalankan `php artisan db:seed` untuk membuat akun admin awal. Buat poliklinik, data dokter, lalu jadwal praktik dari panel admin. Pasien dapat mendaftar lewat email atau masuk dengan Google. Pendaftaran lewat email dan pemulihan kata sandi memerlukan layanan email yang aktif. Atur APP_URL ke alamat publik aplikasi dan gunakan mailer pengiriman, misalnya SMTP. Mailer log hanya untuk pengujian lokal.

## Pemeriksaan kode dan build

Jalankan pemeriksaan dari root proyek setelah dependensi terpasang.

| Perintah                     | Kegunaan                                                                            |
| ---------------------------- | ----------------------------------------------------------------------------------- |
| `npm run check`              | Memeriksa format dan lint frontend.                                                 |
| `npm run types:check`        | Memeriksa tipe TypeScript dan komponen Vue.                                         |
| `composer test`              | Menjalankan pemeriksaan Pint, analisis PHPStan, dan tes Laravel.                    |
| `php artisan test --compact` | Menjalankan tes Laravel secara langsung.                                            |
| `composer ci:check`          | Menjalankan rangkaian pemeriksaan frontend dan backend.                             |
| `npm run build`              | Mengompilasi aset produksi ke `public/build/` dan menghasilkan tipe rute Wayfinder. |

Jika server menampilkan pesan **Vite manifest not found**, jalankan `composer dev` atau buat build dengan `npm run build`. Jika pemeriksaan TypeScript gagal karena impor rute Wayfinder belum tersedia, jalankan build terlebih dahulu.

## Struktur proyek

| Lokasi                                               | Isi                                                                                                     |
| ---------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| [app/Http/](app/Http/)                               | Controller, middleware, dan validasi permintaan.                                                        |
| [app/Models/](app/Models/)                           | Model Eloquent dan relasi data klinik.                                                                  |
| [app/Services/](app/Services/)                       | Aturan bisnis dan transaksi pembuatan serta pembatalan reservasi.                                       |
| [app/Support/](app/Support/)                         | Pembuatan kode QR dan berkas laporan PDF atau Excel.                                                    |
| [resources/js/pages/](resources/js/pages/)           | Halaman Vue yang dirender Inertia, dikelompokkan ke `Admin`, `Auth`, `Patient`, `Public`, dan `Shared`. |
| [resources/js/layouts/](resources/js/layouts/)       | Kerangka antarmuka Vue, termasuk navigasi.                                                              |
| [resources/js/components/](resources/js/components/) | Komponen Vue yang digunakan oleh halaman dan layout.                                                    |
| [resources/views/](resources/views/)                 | Kerangka HTML Blade tempat Inertia memasang aplikasi Vue.                                               |
| [resources/css/](resources/css/)                     | Gaya global dan komponen visual bersama.                                                                |
| [routes/web.php](routes/web.php)                     | Rute publik, pasien, dan admin.                                                                         |
| [database/](database/)                               | Migrasi, factory, dan seeder.                                                                           |
| [tests/](tests/)                                     | Pengujian unit dan fitur.                                                                               |

Nama halaman pada respons Inertia mengikuti path relatif terhadap `resources/js/pages/`. Contohnya, rute Buat Janji memanggil controller reservasi, lalu `Inertia::render('Patient/Booking')` memuat `resources/js/pages/Patient/Booking.vue`. Folder `Shared` berisi halaman yang dapat digunakan oleh kedua peran sesuai aturan akses Laravel. Wayfinder menghasilkan modul `actions/`, `routes/`, dan `wayfinder/` di bawah `resources/js/` saat build.
