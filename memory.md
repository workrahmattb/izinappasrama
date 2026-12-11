# AppIzin

## Konteks proyek

AppIzin mengelola izin keluar siswa asrama. Petugas perizinan memindai kartu siswa dan membuat izin. Satpam memindai kartu di gerbang lalu mengambil keputusan untuk mencatat keluar atau kembali. Rilis pertama mengikuti fase 0–3 PRD *Sistem Perizinan Keluar Siswa Berbasis Kartu RFID* v1.1, 23 November 2026. Salinan PRD yang diberikan berada di folder Downloads pengguna. Catatan ini merekam keputusan dan riwayat proyek. Periksa kode dan tes untuk perilaku terkini.

Stack yang diperiksa pada 29 November 2026: Laravel 13.44.1, Livewire 4.4.10, Flux UI 2.22.0, Fortify 1.44.0, Laravel Boost 2.10.4, Blade, Alpine, Tailwind, dan Vite. Database pengembangan menggunakan MySQL lokal. Tes fitur menggunakan SQLite in-memory.

## Cara kerja stasiun

**Stasiun** adalah pos yang dipakai saat memindai kartu. Sistem menyimpan ID stasiun pada log scan dan pada penerbitan, keluar, atau kembali sesuai tahap izin. Pilihan **Meja Perizinan Demo** adalah contoh stasiun untuk membuat izin. Di layar Satpam, contoh stasiunnya **Pos Satpam Demo**. Daftar pilihan hanya menampilkan stasiun aktif yang sesuai dengan layar. Browser mengingat pilihan terakhir untuk masing-masing jenis pos. Pada layar aktif, heartbeat mencoba memperbarui waktu terakhir terlihat setiap 60 detik.

Untuk mengganti nama atau menambah pos, masuk sebagai Super Admin lalu buka **Stasiun**. Gunakan tipe **Perizinan** untuk meja penerbitan atau **Gerbang** untuk pos Satpam.

## Riwayat implementasi

### 28 November 2026

- Menambahkan Laravel Boost sebagai dependensi development. Installer membuat panduan di [AGENTS.md](AGENTS.md), memasang delapan skill, dan menyiapkan MCP Codex melalui [.codex/config.toml](.codex/config.toml). Server diuji lewat handshake dan daftar sembilan tool. Pemuatan MCP di sesi Codex saat pemasangan belum diverifikasi.
- Membangun fondasi perizinan dari starter kit Laravel Livewire. Menambahkan data asrama, siswa, akun berdasarkan peran, kartu, stasiun, jenis izin, izin keluar, log scan dan audit log. Migrasi penambahan tabel dan kolom berhasil dijalankan di MySQL lokal.
- Membuat layar penerbitan izin dan pemindaian gerbang. Satpam mengonfirmasi penerimaan untuk mencatat keluar atau kembali. Alasan wajib saat menolak. Ada pemeriksaan kartu dan stasiun aktif, cooldown scan, serta pemeriksaan izin aktif. Penutupan manual dan pembatalan dicatat dengan alasan.
- Menambahkan daftar izin yang siap keluar dan siswa yang sedang di luar dengan polling tiga detik. Menambahkan penjadwalan status kedaluwarsa dan terlambat setiap menit. Waktu diproses dalam UTC, tanggal operasional memakai Asia/Jakarta, batas penggunaan izin untuk keluar secara default pukul 23.59.59 WIB, dan cooldown default lima detik.
- Menonaktifkan registrasi publik. Akun siswa terhubung ke data siswa, dan portal membatasi riwayat izin ke siswa yang login. Foto siswa dilayani lewat rute dengan pemeriksaan hak akses. Pembuatan, keluar, dan kembali diuji di browser dengan data demo dan UID simulasi.

### 29 November 2026

- Menambahkan peran **Super Admin** dan tautan langsung ke Siswa, Asrama, Kartu RFID, Stasiun, Jenis izin, Pengguna, dan Audit log. Admin biasa tidak dapat membuat atau mengubah akun Super Admin lewat halaman Pengguna. Bootstrap Super Admin melalui `php artisan permissions:admin <email> --super`.
- Mengganti seeder starter kit dengan data demo lokal. Seeder menyiapkan tiga akun petugas, lima siswa beserta akun dan kartu, satu asrama, serta dua stasiun. Menjalankan seeder ulang tidak menggandakan data demo. Password bersama yang diminta pengguna diterapkan ke delapan akun lokal. Nilainya tersedia di [seeder](database/seeders/DatabaseSeeder.php). Seeder dibatasi ke lingkungan `local` dan `testing`.
- Mengubah halaman awal agar tamu masuk ke login dan pengguna yang sudah login diteruskan ke dashboard atau layar kerja sesuai peran. Form login menggunakan email dan password. Bagian passkey dan pemisah email dihapus dari tampilan login. Iterasi desain berdasarkan acuan [Apple Design Skill](https://github.com/dickwu/apple-design-skill) menyederhanakan judul dan menghilangkan gradasi, bayangan, dan bingkai kartu. Bidang utama dan tombol login diukur 48 piksel pada viewport lebar 320 piksel.
- Mengubah Admin Perizinan dan Satpam ke layout mobile di semua ukuran viewport. Admin Perizinan langsung membuka **Buat Izin** dengan tab **Daftar Izin** dan **Akun**. Satpam langsung membuka **Scan** dengan tab **Izin Keluar**, **Di Luar**, dan **Akun**. Form scan memiliki tombol Scan untuk input UID manual dan tetap mendukung Enter. Pengaturan akun menampilkan Profil, Keamanan, Tampilan, dan Keluar dari akun.
- Membuat catatan proyek ini dan menambahkan aturan pemeliharaan di [AGENTS.md](AGENTS.md) agar setiap perubahan AppIzin berikutnya dicatat dengan tanggal, ringkasan, dan hasil verifikasi.

### 29 November 2026 — Pembaruan ruang kerja Super Admin

- Mendesain ulang beranda dan navigasi administrasi memakai acuan Apple HIG untuk tata letak, sidebar, tabel, dan pengisian data. Beranda menampilkan jumlah siswa aktif, izin siap keluar, serta siswa di luar dari database. Menu data master diletakkan sebelum alur perizinan di sidebar.
- Mengubah daftar Siswa, Asrama, Kartu RFID, Stasiun, Jenis izin, Pengguna, dan Audit log menjadi tabel responsif dengan kolom sesuai entitas. Pada layar sempit, detail utama ikut ditampilkan di baris identitas. Pencarian Pengguna mendukung nama atau email. Pencarian dipertahankan saat masuk ke form dan kembali ke daftar.
- Memindahkan tambah dan edit ke tampilan form tersendiri. Data yang telah diisi dan pesan validasi dipulihkan saat pengiriman ditolak. Pemilih siswa muncul untuk akun peran Siswa. Arsip siswa memiliki dialog konfirmasi. Audit log menampilkan detail sebelum/sesudah dalam dialog. Tampilan data master juga dipakai oleh Admin biasa karena jalur administrasinya sama.
- Memeriksa login Super Admin, dashboard, serta seluruh menu data dan audit di browser pada desktop 1280 piksel. Memeriksa daftar siswa, form tambah, dan dialog arsip di viewport 320 piksel. Build dan PHPStan berhasil. Suite mencatat 46 tes lulus dan dua tes registrasi dilewati. Tes mencakup pencarian lewat email, pemulihan form setelah validasi, dan kembali ke hasil pencarian setelah menyimpan.

### 29 November 2026 — Penghapusan akun petugas

- Menyembunyikan bagian Delete account dari profil Satpam dan Admin Perizinan serta memblokir aksi hapus akun sendiri untuk kedua peran melalui Gate. Tombol Keluar dari akun tetap tersedia. Tes memastikan bagian hapus tidak tampil, aksi langsung ditolak, dan akun masih tersimpan. Suite mencatat 47 tes lulus dan dua tes dilewati.

### 29 November 2026 — Navigasi bawah petugas

- Merapikan tab bar Satpam dan Admin Perizinan dengan font sistem perangkat, label 12 piksel, ikon yang konsisten, dan penanda aktif di belakang ikon. Bar menempel di bawah pada HP dan mengambang di tengah pada layar lebar. Safe area, mode gelap, fokus keyboard, dan preferensi transparansi rendah diperhitungkan.
- Build berhasil dan 47 tes lulus. Tampilan fisik di iPhone belum diperiksa.

### 29 November 2026 — Referensi Sistem Asrama dan navigasi SPA

- Menyesuaikan ruang administrasi AppIzin dengan referensi visual pengguna: sidebar terang, aksen hijau, header dengan tanggal WIB, panel izin hari ini, dan tiga kartu status. Angka berasal dari data AppIzin. Hitungan izin yang diterbitkan memakai batas hari Asia/Jakarta.
- Menambahkan `wire:navigate` pada tautan tambah, edit, kembali, batal, dan reset pencarian di data master. Sidebar dan tautan ringkasan juga memakai Livewire Navigate. Form simpan, hapus, login, dan logout menggunakan metode HTTP masing-masing.
- Build berhasil dan 47 tes lulus. Verifikasi ini mencakup render dan alur aplikasi lewat tes HTTP, tanpa uji klik SPA di browser untuk revisi ini.

### 29 November 2026 — Tanggal di header petugas

- Menampilkan nama hari, tanggal, bulan, dan tahun pada header Admin Perizinan dan Satpam, termasuk di layar HP. Header administrasi dan petugas memakai komponen tanggal yang sama, dengan format Indonesia dan zona waktu Asia/Jakarta. Build berhasil dan 47 tes lulus.

### 29 November 2026 — Desain ulang sidebar administrasi

- Mengelompokkan navigasi Admin dan Super Admin menjadi Ruang kerja, Gerbang, Data master, serta Akses & aktivitas. Semua menu punya ikon dan tinggi minimum 44 piksel. Halaman aktif ditandai garis hijau, latar lembut, dan `aria-current`.
- Tautan menu tetap memakai `wire:navigate`. Build berhasil dan 47 tes lulus. Klik navigasi dan tampilan sidebar revisi ini belum diperiksa langsung di browser.

### 1 Desember 2026 — Persiapan GitHub dan pull di hosting

- Mengizinkan `public/build` masuk Git agar hosting dapat memakai aset Vite hasil build lokal. `.env` dan varian `.env.*` diabaikan dengan pengecualian `.env.example`. Dependensi hasil instalasi, autentikasi Composer, hot file Vite, dan data runtime tetap diabaikan.
- Menjalankan build dan memeriksa aturan dengan metadata Git sementara. Dua belas jalur lokal yang diuji diabaikan, enam jalur yang diperlukan dapat dilacak, dan sepuluh aset yang dirujuk manifest tersedia. Folder proyek belum memiliki metadata Git. Push, pull, dan document root hosting belum diverifikasi.

### 1 Desember 2026 — README repositori

- Membuat [README.md](README.md) sebagai panduan GitHub. Isinya mencakup alur RFID, peran, instalasi dan demo lokal, pengujian, deploy awal, update melalui Git, dan struktur proyek.
- Memeriksa tautan lokal, perintah bootstrap Super Admin, dan persyaratan platform terhadap dependensi terpasang. Suite PHPUnit mencatat 47 tes lulus dan dua tes dilewati. Panduan hosting belum dijalankan pada server produksi.

### 1 Desember 2026 — Skill audit UI Unslop

- Memasang Unslop dari `heydamir/unslop` ke `.agents/skills/unslop/` khusus workspace AppIzin. Memverifikasi `SKILL.md` dan file pendukung tersedia. Gunakan `$unslop` untuk audit UI dari Codex.
- Folder `.agents/` diabaikan Git. Pemasangan ini berlaku pada salinan lokal proyek dan belum diuji lewat audit UI.

### 1 Desember 2026 — Penyempurnaan alur kerja setelah audit Unslop

- Meringkas dashboard Super Admin dengan status Siap keluar dan Siswa di luar sebagai informasi utama. Jumlah izin hari ini dan siswa aktif tampil dalam baris yang lebih padat. Pintasan data yang berulang di dashboard dihapus karena sudah tersedia di sidebar.
- Menampilkan identitas siswa dan langkah berikutnya segera setelah scan. Panel stasiun dan UID diganti nama stasiun ringkas saat keputusan masih tertunda. Tombol gerbang mengikuti tahap izin dengan label Catat keluar atau Catat kembali. Tab antrean bernama Siap keluar. Aksen layar petugas memakai hijau AppIzin.
- Build dan PHPUnit berhasil dengan 47 tes lulus. Uji browser pada SQLite demo sementara memverifikasi transaksi keluar dan kembali, kolom scan yang muncul lagi, serta form izin dan tombol keputusan yang terlihat di viewport 390 × 844. Dashboard diperiksa di desktop 1280 piksel. Reader fisik belum diuji pada revisi ini.

### 1 Desember 2026 — Aksi hapus di tabel administrasi

- Menambahkan aksi Arsipkan di tabel Siswa dan Hapus di tabel Asrama, Kartu RFID, Stasiun, Jenis izin, dan Pengguna. Setiap aksi meminta konfirmasi. Arsip siswa memakai alur lama dan mempertahankan riwayat. Penghapusan data master yang masih dirujuk ditolak dengan pesan, dan penghapusan berhasil dicatat ke audit log.
- Rute hapus memeriksa akses administrasi. Akun sendiri, akun Super Admin, dan audit log dilindungi. Build berhasil dan 50 tes lulus, termasuk arsip siswa, data masih terhubung, dan proteksi akun. Dialog belum diuji lewat browser pada revisi ini.

### 3 Desember 2026 — Instalasi Graphify

- Memasang Graphify 0.9.125 dari paket resmi `graphifyy` pada venv Python 3.11 lokal proyek. Installer resmi memasang skill Codex di `.codex/skills/graphify/`. `AGENTS.md` mencatat cara menjalankan CLI lokal dan batas masukan saat membuat graph.
- Memverifikasi versi CLI, skill, dan konfigurasi Laravel Boost yang tetap tersedia. Venv dan hasil graph diabaikan Git. Graph awal belum dibuat.

### 4 Desember 2026 — Peta kode Graphify

- Menyelesaikan graph AST lokal AppIzin dengan 555 simpul, 734 relasi, dan 84 komunitas. Hasilnya tersedia di `graphify-out/graph.html`, `graphify-out/graph.json`, dan `graphify-out/GRAPH_REPORT.md`.
- Verifikasi kueri menemukan `PermitDesk` dan metode scan, penerbitan, serta keputusan izin. Sumber sensitif, dependensi, aset build, dan data runtime dikecualikan. Dokumen belum dipetakan secara semantik.

### 11 Desember 2026 — Konfigurasi Docker dan file lokal

- Memindahkan password Compose ke variabel Docker di `.env`, termasuk kredensial untuk healthcheck MySQL. `.env.example` menyediakan nama variabel tanpa nilai. Pengaturan database Laravel di luar Compose tetap memakai variabel sebelumnya.
- Menambahkan `dump.sql` dan `bootstrap/app.php.bak` ke `.gitignore`. Validasi Compose, pemeriksaan ignore Git, dan `git diff --check` berhasil. Container tidak direstart.

### 11 Desember 2026 — Persiapan commit GitHub

- Memeriksa perubahan UI, aksi arsip dan hapus, Docker, serta aset Vite untuk rilis. PHPUnit mencatat 50 tes lulus dan dua dilewati. Validasi Compose dan pemeriksaan manifest Vite berhasil.
- Perubahan lokal trust proxy di `bootstrap/app.php` dikecualikan dari commit karena topologi hosting belum diverifikasi.

## Peta kode

| Area | Lokasi |
| --- | --- |
| Rute, pengalihan awal, dan izin akses | [routes/web.php](routes/web.php), [AppServiceProvider.php](app/Providers/AppServiceProvider.php) |
| CRUD dan foto siswa | [MasterDataController.php](app/Http/Controllers/MasterDataController.php), [master/index.blade.php](resources/views/master/index.blade.php), [master/form.blade.php](resources/views/master/form.blade.php) |
| Pemindaian, penerbitan, keputusan gerbang dan penutupan | [PermitDesk.php](app/Services/PermitDesk.php), [scan.blade.php](resources/views/pages/permits/scan.blade.php), [app.js](resources/js/app.js) |
| Daftar izin dan portal siswa | [board.blade.php](resources/views/pages/permits/board.blade.php) |
| Audit, konfigurasi dan scheduler | [Audit.php](app/Services/Audit.php), [permissions.php](config/permissions.php), [console.php](routes/console.php) |
| Layout petugas dan login | [operations.blade.php](resources/views/layouts/app/operations.blade.php), [login.blade.php](resources/views/pages/auth/login.blade.php), [app.css](resources/css/app.css) |
| Skema dan akun lokal | [migrasi perizinan](database/migrations/2026_11_28_000000_create_permission_tables.php), [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) |
| Tes fitur utama | [PermitDeskTest.php](tests/Feature/PermitDeskTest.php), [DashboardTest.php](tests/Feature/DashboardTest.php) |

## Pengujian dan status operasional

- Browser lokal pernah dijalankan di `http://127.0.0.1:8078/`. Jika server sudah berhenti, gunakan `php artisan serve --host=127.0.0.1 --port=8078`.
- Akun demo memakai domain `appizin.test` dengan alias `superadmin`, `perizinan`, `satpam`, dan `siswa1` hingga `siswa5`. UID simulasi dari `9000000001` sampai `9000000005`, sesuai nomor siswa. `php artisan db:seed` mengembalikan password akun demo ke nilai di seeder.
- Tes pada 29 November 2026 menghasilkan 45 lulus dan dua tes registrasi dilewati karena registrasi publik dinonaktifkan. Build terakhir berhasil. Navigasi semua tab kedua peran diperiksa di browser pada lebar 320 piksel tanpa gulir horizontal. Tab juga diperiksa pada desktop. Reader RFID fisik dan kondisi perangkat lapangan belum diuji.
- Hosting cPanel, konfigurasi cron produksi, absensi, grafik, ekspor, dan backup/restore masih belum selesai atau belum diverifikasi di produksi. Scheduler sudah terdaftar di aplikasi. Uji pemrosesan status mencakup kedaluwarsa dan terlambat.
- Direktori ini tidak terdeteksi sebagai repositori Git pada pemeriksaan 29 November 2026. Riwayat di atas berasal dari pekerjaan di workspace, bukan riwayat commit.

## Pemeliharaan

Tambahkan entri dengan tanggal setiap kali ada perubahan proyek. Catat perilaku yang berubah, keputusan yang perlu diingat, dan verifikasi yang benar-benar dilakukan. Jika suatu rencana belum dikerjakan, sebutkan statusnya secara jelas. Simpan riwayat lama dan hindari menyalin kredensial atau isi `.env` ke sini.
