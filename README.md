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

## Setup Laravel di komputer lokal

Siapkan Git, **PHP 8.5**, Composer 2, **Node.js 22.18+ pada seri 22 atau 24.11+ pada seri 24**, npm, dan MySQL. Aktifkan ekstensi PHP `pdo_mysql` untuk koneksi database, `pdo_sqlite` untuk pengujian, dan `zip` untuk ekspor Excel. Di Windows dengan Laragon, jalankan MySQL dan periksa versi PHP dari terminal dengan `php -v`.

1. Klon repositori dan buka folder proyek.

    ```bash
    git clone https://github.com/phytagorez/Hospita.git
    cd Hospita
    ```

2. Jika `.env` belum tersedia, salin `.env.example` sesuai terminal.

    | Terminal | Perintah |
    | --- | --- |
    | PowerShell | `Copy-Item .env.example .env` |
    | CMD | `copy .env.example .env` |
    | Bash | `cp .env.example .env` |

3. Buat database kosong `hospita` di MySQL, lalu sesuaikan `.env` dengan koneksi lokal. Ganti nilai dalam tanda `< >` dengan data instalasimu.

    ```dotenv
    APP_URL=http://127.0.0.1:8000

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=hospita
    DB_USERNAME=<pengguna_mysql>
    DB_PASSWORD='<password_mysql>'

    CLINIC_ADMIN_EMAIL=<email_admin>
    CLINIC_ADMIN_PASSWORD='<password_admin_yang_kuat>'
    ```

4. Pasang dependensi, buat kunci aplikasi, migrasikan tabel, lalu buat akun admin awal.

    ```bash
    composer install
    npm ci
    php artisan key:generate
    php artisan migrate
    php artisan db:seed --class=AdminSeeder
    ```

    Jalankan `key:generate` hanya pada instalasi baru. Simpan `.env` secara privat karena file ini berisi kunci aplikasi dan kredensial.

5. Jalankan server pengembangan.

    ```bash
    composer dev
    ```

    Buka [Hospita di server lokal](http://127.0.0.1:8000). Biarkan terminal berjalan. Perintah ini menjalankan Laravel, Vite, dan queue listener. Jika memakai virtual host Laragon, sesuaikan `APP_URL` dengan alamat yang dipakai untuk membuka aplikasi.

## Akun dan data awal

Masuk dengan akun admin yang dibuat oleh `AdminSeeder`, lalu buat poliklinik, dokter, dan jadwal praktik dari panel admin. Seeder membuat akun awal untuk email yang belum terdaftar. Password akun yang sudah ada perlu diubah melalui alur pengelolaan akun.

Untuk mengirim email pendaftaran dan pemulihan kata sandi, setel SMTP dan alamat pengirim di `.env`. Jika memakai Google, isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET`, lalu daftarkan URI callback dengan path `/auth/google/callback` pada alamat aplikasi yang dipakai.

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
