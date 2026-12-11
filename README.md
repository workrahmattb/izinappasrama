# AppIzin

Aplikasi perizinan keluar siswa asrama. Admin Perizinan menerbitkan izin dari kartu RFID siswa, lalu Satpam mengonfirmasi keberangkatan dan kepulangan di gerbang. Setiap scan terkait dengan stasiun yang digunakan.

Dibangun dengan **Laravel 13**, **Livewire 4**, **Flux UI 2**, **Fortify**, dan **Tailwind CSS 4**. Navigasi antarmenu menggunakan Livewire Navigate. Layar petugas dirancang untuk HP dengan navigasi bawah, sedangkan ruang administrasi menyediakan dashboard dan tabel data master.

## Alur penggunaan

1. **Admin Perizinan** memilih stasiun, memindai kartu atau mengetik UID, lalu menentukan jenis izin dan tanggal kembali.
2. **Satpam** memindai kartu di gerbang dan menekan **Catat keluar** saat siswa berangkat. Penolakan memerlukan alasan. Saat siswa kembali, tap kartu langsung mencatat waktu masuk.
3. **Siswa** dapat masuk untuk melihat riwayat izinnya sendiri. Izin yang tidak dipakai dapat kedaluwarsa, dan siswa yang melewati batas kembali ditandai terlambat.

| Peran | Akses utama |
| --- | --- |
| Super Admin / Admin | Ringkasan perizinan, data siswa, asrama, kartu RFID, stasiun, jenis izin, pengguna, dan audit log |
| Admin Perizinan | Buat, tinjau, batalkan, dan tutup izin sesuai statusnya |
| Satpam | Scan gerbang, daftar siap keluar, dan daftar siswa di luar |
| Siswa | Riwayat izin pribadi |

## Menjalankan secara lokal

**Prasyarat:** PHP 8.4 dengan Composer 2, ekstensi PDO SQLite untuk demo dan tes, serta Node.js yang didukung Vite+ seperti Node.js 24.11+ pada seri 24. Untuk database MySQL, gunakan ekstensi PDO MySQL.

Pada salinan proyek yang baru, jalankan dari direktori proyek:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan serve
```

Buka alamat yang ditampilkan oleh Artisan. Konfigurasi contoh menggunakan SQLite. Untuk memakai MySQL, buat database terlebih dahulu, isi pengaturan `DB_*` di `.env`, lalu jalankan migrasi.

### Data demo

Jalankan `php artisan db:seed` pada database pengembangan untuk membuat lima siswa, kartu contoh, satu asrama, dua stasiun, dan akun demo. Terminal menampilkan kata sandi demo. Seeder hanya berjalan pada lingkungan `local` dan `testing`. Menjalankannya kembali mengembalikan kata sandi akun demo ke nilai seeder.

| Peran | Email demo |
| --- | --- |
| Super Admin | `superadmin@appizin.test` |
| Admin Perizinan | `perizinan@appizin.test` |
| Satpam | `satpam@appizin.test` |
| Siswa | `siswa1@appizin.test` sampai `siswa5@appizin.test` |

Untuk mencoba tanpa reader, pilih **Meja Perizinan Demo** atau **Pos Satpam Demo** sesuai peran. Masukkan UID `9000000001` sampai `9000000005` sesuai nomor siswa, lalu tekan **Scan** atau Enter.

### Pengujian

```bash
php artisan test
composer lint:check
composer types:check
```

Tes fitur memakai SQLite in-memory. Cakupan mencakup penerbitan dan keputusan gerbang, pembatalan, kedaluwarsa, keterlambatan, akses antarperan, dan isolasi riwayat siswa.

## Deploy ke hosting

### Deploy pertama

1. Arahkan document root domain ke direktori `public/`. Siapkan database dan `.env` langsung di hosting. Isi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, dan kredensial database. Pastikan `storage/` dan `bootstrap/cache/` bisa ditulis oleh aplikasi.
2. Jalankan `composer install --no-dev --optimize-autoloader`. Buat `APP_KEY` dengan `php artisan key:generate` bila instalasi baru belum memiliki key. Simpan key yang sama pada deploy berikutnya.
3. Jalankan `php artisan migrate --force`, lalu buat akun awal dengan `php artisan permissions:admin admin@sekolah.example --super`. Perintah meminta nama dan kata sandi untuk akun baru. Akun petugas dan data operasional berikutnya dapat dikelola melalui panel administrasi.
4. Jalankan scheduler Laravel setiap menit lewat cron hosting. Ganti path di bawah dengan lokasi PHP CLI dan proyek yang sesungguhnya.

   ```cron
   * * * * * /path/to/php /path/to/appizin/artisan schedule:run
   ```

Scheduler memeriksa izin kedaluwarsa dan keterlambatan setiap menit. Zona operasionalnya **Asia/Jakarta**. Pengaturan opsional `PERMIT_CUTOFF` mengubah batas harian penggunaan izin untuk keluar (default `23:59:59`) dan `RFID_COOLDOWN` mengubah jeda scan dalam detik (default `5`).

### Update dari GitHub

1. Jalankan `npm ci` dan `npm run build` di lokal saat aset berubah. Sertakan `public/build/` dan manifest-nya dalam commit.
2. Cadangkan database dan file unggahan sebelum deploy, lalu jalankan `git pull --ff-only` di direktori proyek hosting. Pertahankan `.env`, `APP_KEY`, dan data di `storage/`.
3. Jalankan `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, dan `php artisan optimize`. Verifikasi halaman login, aset, dan jadwal tugas setelah update.

Jika document root terpisah, pastikan isi `public/build/` juga tersedia di folder `build/` pada document root yang aktif.

## Struktur proyek

| Lokasi | Isi |
| --- | --- |
| [app/Services](app/Services) | Alur pemindaian, keputusan izin, dan pencatatan audit |
| [resources/views/pages/permits](resources/views/pages/permits) | Layar scan dan daftar izin |
| [resources/views/master](resources/views/master) | Dashboard dan form administrasi |
| [database/migrations](database/migrations) | Skema data dan perubahan database |
| [tests/Feature](tests/Feature) | Tes perilaku aplikasi dan akses pengguna |
| [memory.md](memory.md) | Riwayat keputusan, perubahan, dan hasil verifikasi |

Alur RFID sudah diuji dengan UID simulasi. Pengujian reader fisik dan verifikasi deployment hosting masih tertunda.
