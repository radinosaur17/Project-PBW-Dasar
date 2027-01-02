# Panduan Instalasi Dino'sJEPRET

Panduan ini mencakup instalasi lokal dengan Laragon, pengaturan API key Gemini, dan deploy ke InfinityFree.

## 1. Prasyarat

- PHP 8.x dengan ekstensi `mysqli`, `curl`, `mbstring`, dan `gd`
- MySQL 8 atau MariaDB
- Web server, misalnya Apache dari Laragon
- Git

Periksa ekstensi PHP lewat terminal:

```bash
php -m
```

Di Laragon, ekstensi yang belum aktif bisa dinyalakan dari **Menu > PHP > Extensions**.

## 2. Ambil kode

```bash
cd C:\laragon\www
git clone https://github.com/Mr-Javkuds/Project-PBW-UAS.git
```

Jalankan Laragon, lalu klik **Start All**.

## 3. Import database

**Lewat phpMyAdmin**

1. Buka `http://localhost/phpmyadmin` dan login (bawaan Laragon: user `root`, password kosong).
2. Pilih tab **Import**, pilih file `database.sql`, lalu jalankan.

**Lewat terminal**

```bash
mysql --default-character-set=utf8mb4 -u root < database.sql
```

File ini membuat database `webDinosJEPRET`, tujuh tabel, dua akun, lima artikel, dan delapan foto galeri.

> Import cukup sekali. Jika diulang, artikel dan foto awal akan tercatat dua kali. Untuk memulai dari awal, hapus database `webDinosJEPRET` dulu.

## 4. Buat konfigurasi lokal

Salin `config.example.php` menjadi `config.local.php`:

```bash
copy config.example.php config.local.php
```

Di macOS atau Linux, gunakan `cp` sebagai pengganti `copy`. Lalu sesuaikan isinya:

| Konstanta | Isi |
| --- | --- |
| `DB_HOST` | `localhost` untuk Laragon |
| `DB_USER` | `root` untuk Laragon |
| `DB_PASS` | kosong untuk Laragon |
| `DB_NAME` | `webDinosJEPRET` |
| `GEMINI_API_KEY` | API key dari langkah 5 |
| `GEMINI_MODEL` | `gemini-3.5-flash-lite` |
| `AI_ENABLED` | `true` agar fitur AI aktif |

> **Jangan pernah commit `config.local.php`.** File ini berisi password database dan API key, dan sudah terdaftar di `.gitignore`. Pastikan dengan `git status`: nama filenya tidak boleh muncul.

Menurut dokumentasi Google, `gemini-2.5-flash` dihentikan pada 1 Desember 2026 dan request-nya dialihkan ke `gemini-3.5-flash-lite`. Karena itu, tulis langsung model penggantinya.

## 5. Dapatkan API key Gemini

1. Buka [Google AI Studio](https://aistudio.google.com/) dan login dengan akun Google.
2. Pilih **Get API key**, lalu buat key baru.
3. Tempel key tersebut ke `GEMINI_API_KEY` di `config.local.php`.

Tanpa API key, aplikasi tetap berjalan. Tombol analisis akan menampilkan pesan gagal dan data bisa diisi manual.

## 6. Jalankan dan login

- Halaman publik: `http://localhost/Project-PBW-UAS/`
- Halaman login: `http://localhost/Project-PBW-UAS/login.php`

Akun bawaan `database.sql`, hanya untuk instalasi lokal:

| Username | Password |
| --- | --- |
| `admin` | `123456` |
| `dosen` | `demo1234` |

### Mengganti password

Buat hash baru di terminal. Ganti `PASSWORD_BARU` dengan password pilihanmu:

```bash
php -r "echo password_hash('PASSWORD_BARU', PASSWORD_DEFAULT);"
```

Lalu buka tabel `user` di phpMyAdmin dan tempel hasilnya ke kolom `password`. Jangan menulis password asli di kolom itu.

## 7. Deploy ke InfinityFree

1. Buat akun dan situs baru di InfinityFree.
2. Di control panel, pastikan versi PHP adalah 8.x.
3. Buka **MySQL Databases** dan buat database. Catat host, nama database, username, dan password dari panel.
4. Buka phpMyAdmin dari panel, lalu pilih database tadi.
5. Siapkan salinan `database.sql` tanpa perintah `CREATE DATABASE` dan `USE` di bagian atas, karena nama database ditentukan oleh hosting. Import salinan itu.
6. Upload file proyek ke folder `htdocs` lewat File Manager atau FTP, termasuk folder `img/` dan `assets/`. Jangan upload `.git/`, `doc/`, `database.sql`, dan file `.md`, karena tidak dibutuhkan di server.
7. Buat `config.local.php` langsung di server. Isi dengan data dari langkah 3 dan API key Gemini.
8. Aktifkan sertifikat SSL gratis, lalu buka situs lewat `https://`.
9. **Ganti password semua akun** dengan cara di langkah 6. Password bawaan tertulis di repo publik sehingga tidak aman untuk situs online.
10. Uji login, upload foto, dan **Analisis AI** dari URL publik.

## 8. Uji saat AI dimatikan

1. Simpan dulu API key di tempat aman, lalu kosongkan `GEMINI_API_KEY` di `config.local.php`.
2. Klik **Analisis AI** pada sebuah artikel. Pesan gagal akan muncul dan halaman tetap bisa dipakai.
3. Klik ikon pensil, isi tag dan mood, lalu simpan.
4. Periksa tabel `ai_logs`: ada baris baru dengan status `gagal`.
5. Isi kembali `GEMINI_API_KEY`.

> `AI_ENABLED = false` seharusnya memberi hasil yang sama, tetapi saat ini belum berfungsi (skenario C3 di [QA_CHECKLIST.md](QA_CHECKLIST.md)).

## 9. Masalah umum

| Gejala | Penyebab dan solusi |
| --- | --- |
| "Konfigurasi database tidak ditemukan" | `config.local.php` belum dibuat. Ulangi langkah 4. |
| "Connection failed" | MySQL belum berjalan, atau kredensial di `config.local.php` salah. |
| "API key Gemini belum dikonfigurasi" | `GEMINI_API_KEY` kosong atau masih berisi teks contoh. |
| cURL error 60 (sertifikat SSL) | Unduh `cacert.pem` dari [curl.se](https://curl.se/docs/caextract.html), lalu isi lokasinya di `curl.cainfo` pada `php.ini`. Jangan mematikan verifikasi SSL. |
| HTTP 400 atau 403 dari Gemini | API key salah atau tidak punya izin. Buat key baru di AI Studio. |
| HTTP 429 dari Gemini | Kuota gratis habis. Tunggu beberapa saat, atau isi data secara manual. |
| Upload foto ditolak | Batas aplikasi 2 MB dengan format JPG, PNG, atau GIF. Periksa juga `upload_max_filesize` dan `post_max_size` di `php.ini`. |
| "server tidak memberi jawaban yang benar" | Pesan peringatan PHP tercampur ke respons JSON. Atur `display_errors = Off` di `php.ini`, lalu baca log error PHP. |
