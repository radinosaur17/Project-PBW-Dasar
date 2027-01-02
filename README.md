# Dino'sJEPRET: Web Daily Journal dengan Integrasi Gemini AI

Dino'sJEPRET adalah jurnal harian sekaligus portofolio fotografi. Setiap catatan dapat dianalisis Google Gemini untuk menghasilkan tag, mood, dan ringkasan. Jika AI mati atau gagal, semua fungsi utama tetap berjalan dan datanya bisa diisi manual.

## Identitas proyek

| | |
| --- | --- |
| Mata kuliah | Pemrograman Berbasis Web 2026 |
| Dosen pengampu | Danny Oka Ratmana, M.Kom |
| Keperluan | Proyek Akhir (UAS) |

| Anggota | Peran |
| --- | --- |
| Yasin | Backend aplikasi, database, keamanan, dan backend AI Gemini |
| Muhammad Zamil | Frontend, interaksi AJAX, pengujian, dokumentasi, dan rilis |

## Demo online

- **URL:** _belum tersedia, diisi setelah deploy_
- **Akun uji online:** diberikan lewat pengumpulan KULINO, tidak ditulis di repo publik ini.

## Fitur utama (tanpa AI)

- Halaman publik: artikel, galeri foto, jadwal, profil, serta mode gelap dan terang.
- Login dengan `password_hash()` dan `password_verify()`.
- Dashboard dengan jumlah artikel, jumlah foto, dan status analisis AI.
- CRUD artikel dan galeri, lengkap dengan upload foto dan pencarian AJAX.

## Fitur AI (Google Gemini API)

**Smart Journal**

- Membuat 3–5 tag, menilai mood (`positif`, `netral`, `negatif`), dan memberi satu kata suasana.
- Filter artikel berdasarkan tag di halaman publik, tanpa memuat ulang halaman.
- Kalender mood bulanan.

**Fitur tambahan**

- Ringkasan otomatis (TL;DR) untuk setiap artikel.
- Refleksi bulanan: satu paragraf yang merangkum semua jurnal dalam satu bulan.
- Analisis foto galeri: alt text untuk aksesibilitas dan kategori foto.

**Saat AI gagal atau dimatikan**

- CRUD artikel dan galeri tidak terpengaruh.
- Tag, mood, suasana, ringkasan, alt text, dan kategori bisa diisi lewat form Edit.
- Setiap kegagalan dicatat di tabel `ai_logs`.

## Teknologi

HTML5, CSS3, Bootstrap 5.3.8, JavaScript, jQuery AJAX, PHP 8.x native, MySQL/MariaDB, dan Google Gemini API.

## Struktur file

```text
├── index.php               Halaman publik
├── article_filter.php      Endpoint filter artikel berdasarkan tag
├── public_helper.php       Fungsi tampilan publik (kartu artikel, kalender mood)
├── login.php, logout.php   Autentikasi
├── admin.php               Kerangka halaman admin
├── dashboard.php           Statistik dan refleksi bulanan
├── article.php             CRUD artikel dan isian manual
├── article_search.php      Pencarian artikel (AJAX)
├── gallery.php             CRUD galeri
├── gallery_search.php      Pencarian galeri (AJAX)
├── upload_foto.php         Validasi upload dan penghapusan foto
├── ai_helper.php           Komunikasi cURL ke Gemini
├── ai_repository.php       Validasi dan penyimpanan hasil AI
├── ai_analyze.php          Endpoint analisis artikel
├── ai_gallery_analyze.php  Endpoint analisis foto
├── ai_reflection.php       Endpoint refleksi bulanan
├── assets/css/ai-ui.css    Gaya komponen AI
├── connection.php          Koneksi database
├── config.example.php      Contoh konfigurasi
├── database.sql            Skema dan data awal
└── img/                    Foto
```

## Menjalankan di komputer lokal

1. Clone repo ini ke `C:\laragon\www\Project-PBW-UAS`.
2. Import `database.sql` lewat phpMyAdmin.
3. Salin `config.example.php` menjadi `config.local.php`, lalu isi kredensial database dan API key Gemini.
4. Buka `http://localhost/Project-PBW-UAS/`.
5. Login di `login.php` dengan akun bawaan lokal: `admin` / `123456`.

API key boleh dikosongkan. Aplikasi tetap berjalan, hanya analisis AI yang tidak tersedia.

## Dokumentasi

- [INSTALL.md](INSTALL.md): instalasi lokal, hosting, dan API key
- [DOCS.md](DOCS.md): arsitektur, database, alur AI, dan keamanan
- [USER_GUIDE.md](USER_GUIDE.md): panduan pengguna bergambar
- [QA_CHECKLIST.md](QA_CHECKLIST.md): skenario dan hasil pengujian
- [PRESENTASI.md](PRESENTASI.md): checklist deploy dan alur demo
