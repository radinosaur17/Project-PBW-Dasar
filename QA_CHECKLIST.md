# QA Checklist Dino'sJEPRET

- **Tanggal uji lokal:** 2 Januari 2027
- **Lingkungan lokal:** macOS, PHP 8.5, MySQL 8.4, model `gemini-3.5-flash-lite`
- **Lingkungan hosting:** belum diuji

Arti status:

| Status | Arti |
| --- | --- |
| Pass | Sudah dijalankan dan hasilnya sesuai |
| Fail | Sudah dijalankan dan hasilnya tidak sesuai |
| Belum diuji | Belum dijalankan |

## Ringkasan

| Kategori | Pass | Fail | Belum diuji |
| --- | --- | --- | --- |
| A. Prasyarat dasar (tanpa AI) | 12 | 0 | 0 |
| B. Integrasi AI | 8 | 0 | 0 |
| C. Ketahanan dan jalur manual | 8 | 1 | 1 |
| D. Keamanan dasar | 9 | 0 | 0 |
| E. Hosting publik | 0 | 0 | 7 |

## A. Prasyarat dasar (tanpa AI)

Diuji tanpa API key, sehingga tidak ada data yang berasal dari AI.

| ID | Kategori | Skenario Uji | Langkah Uji | Hasil Diharapkan | Status | Catatan |
| --- | --- | --- | --- | --- | --- | --- |
| A1 | Login | Login benar | Masuk dengan akun bawaan lokal | Diarahkan ke `admin.php` | Pass | Akun `admin` dan `dosen` |
| A2 | Login | Login salah | Masuk dengan password salah | Pesan "Username atau password salah" | Pass | |
| A3 | Login | Logout | Klik Logout, lalu buka `admin.php` | Kembali ke halaman login | Pass | |
| A4 | Artikel | Tambah dengan foto | Isi form Tambah Article, pilih foto, simpan | Artikel tersimpan, status `belum` | Pass | |
| A5 | Artikel | Edit | Ubah judul, simpan | Judul berubah, tanggal tetap | Pass | |
| A6 | Artikel | Hapus | Hapus artikel uji | Artikel dan fotonya hilang | Pass | |
| A7 | Artikel | Pencarian AJAX | Cari "kucing" | Hanya artikel yang cocok tampil | Pass | 1 hasil |
| A8 | Galeri | Tambah dan edit | Tambah foto, lalu ubah kategori dan alt text | Data tersimpan, status `manual` | Pass | Kategori di luar daftar menjadi "Umum" |
| A9 | Galeri | Hapus | Hapus foto uji | Data hilang | Pass | |
| A10 | Galeri | Foto dipakai bersama | Hapus artikel yang fotonya juga dipakai galeri | Foto di galeri tetap ada | Pass | |
| A11 | Publik | Halaman utama | Buka `index.php` | Artikel, kalender, dan galeri tampil | Pass | Mode gelap dan lebar 375 px juga diperiksa |
| A12 | Publik | Data kosong | Kosongkan tabel artikel dan galeri | Muncul pesan kosong, tanpa error | Pass | Database uji terpisah |

## B. Integrasi AI

| ID | Kategori | Skenario Uji | Langkah Uji | Hasil Diharapkan | Status | Catatan |
| --- | --- | --- | --- | --- | --- | --- |
| B1 | Smart Journal | Analisis artikel | Klik **Analisis AI** | Tag, mood, suasana, dan ringkasan tersimpan | Pass | 5 dari 5 artikel berhasil |
| B2 | Smart Journal | Hasil di admin | Lihat tabel artikel | Badge `AI: sukses`, mood, dan tag tampil | Pass | |
| B3 | Smart Journal | Hasil di halaman publik | Buka `index.php` | Mood, tag, dan TL;DR tampil di kartu | Pass | |
| B4 | Smart Journal | Filter tag | Klik tag "kota lama" | Artikel tersaring tanpa memuat ulang | Pass | 1 artikel |
| B5 | Smart Journal | Kalender mood | Pilih September 2023, klik tanggal 24 | Dua artikel tampil dengan mood masing-masing | Pass | Mood berbeda di satu tanggal diuji dengan data manual |
| B6 | Bonus | Refleksi bulanan | Pilih bulan, klik **Generate Refleksi AI** | Paragraf tersimpan dan tampil di halaman publik | Pass | September 2023 dan Januari 2025 |
| B7 | Bonus | Analisis foto | Klik **Analisis AI** di galeri | Kategori dan alt text sesuai isi foto | Pass | 2 foto, dicocokkan dengan gambarnya |
| B8 | Bonus | Foto besar | Analisis foto asli berukuran lebih dari 2 MB | Foto diperkecil lalu berhasil dianalisis | Pass | Sekitar 5 detik |

## C. Ketahanan dan jalur manual

| ID | Kategori | Skenario Uji | Langkah Uji | Hasil Diharapkan | Status | Catatan |
| --- | --- | --- | --- | --- | --- | --- |
| C1 | Kegagalan | API key kosong | Kosongkan `GEMINI_API_KEY`, klik **Analisis AI** | Pesan ramah, status `gagal` | Pass | |
| C2 | Kegagalan | API key salah | Isi key palsu, klik **Analisis AI** | Error Gemini ditampilkan dan dicatat | Pass | HTTP 400 |
| C3 | Kegagalan | `AI_ENABLED` bernilai `false` | Ubah nilainya, klik **Analisis AI** | Gemini tidak dihubungi | **Fail** | Nilai `false` diabaikan `ai_helper.php`. Perbaikan sudah diuji di salinan dan menunggu perubahan di backend |
| C4 | Kegagalan | Gemini sedang sibuk | Terjadi sendiri saat pengujian | Pesan ramah, bisa dicoba lagi | Pass | HTTP 503, percobaan berikutnya berhasil |
| C5 | Kegagalan | Kuota habis (429) | Habiskan kuota gratis | Pesan ramah dan dicatat | Belum diuji | Jalur kodenya sama dengan C2 dan C4 |
| C6 | Kegagalan | Tanpa internet | Putuskan internet, klik **Analisis AI** | Pesan ramah dan dicatat | Pass | Disimulasikan dengan proxy yang mati (cURL error 7) |
| C7 | Log | Pencatatan | Periksa `ai_logs` setelah C1, C2, dan C4 | Ada baris `gagal` beserta alasannya | Pass | |
| C8 | Manual | Isi tag dan mood | Setelah gagal, isi lewat form Edit | Tersimpan, status `manual`, tampil di filter publik | Pass | |
| C9 | Manual | Hasil AI lama | Analisis ulang saat AI gagal | Mood dan tag lama tidak hilang | Pass | |
| C10 | Manual | Status tetap | Ubah judul artikel berstatus `sukses` | Status tetap `sukses` | Pass | |

## D. Keamanan dasar

| ID | Kategori | Skenario Uji | Langkah Uji | Hasil Diharapkan | Status | Catatan |
| --- | --- | --- | --- | --- | --- | --- |
| D1 | SQL injection | Login | Isi username `admin' OR '1'='1` | Login ditolak | Pass | |
| D2 | SQL injection | Pencarian dan filter | Isi `' OR 1=1 -- ` | Tidak ada data tambahan yang muncul | Pass | |
| D3 | XSS | Judul, isi, tag, suasana | Simpan `<script>alert(1)</script>` | Tampil sebagai teks, tidak dijalankan | Pass | Admin dan publik |
| D4 | File inclusion | Parameter `page` | Buka `admin.php?page=../../connection` | Ditolak dengan pesan | Pass | |
| D5 | Upload | File bukan gambar | Upload skrip PHP bernama `.jpg` | Ditolak | Pass | |
| D6 | Upload | File terlalu besar | Upload file lebih dari 2 MB | Ditolak | Pass | Diuji dengan foto 6 MB |
| D7 | Akses | Endpoint tanpa login | Kirim POST ke tiga endpoint AI dan dua pencarian | HTTP 401 | Pass | |
| D8 | API key | Respons server | Cari key di halaman, endpoint, dan `ai_logs` | Tidak ditemukan | Pass | |
| D9 | API key | Riwayat git | Cari key di seluruh riwayat commit | Tidak ditemukan | Pass | `config.local.php` tidak pernah di-commit |

## E. Hosting publik

Diisi setelah deploy ke InfinityFree.

| ID | Kategori | Skenario Uji | Langkah Uji | Hasil Diharapkan | Status | Catatan |
| --- | --- | --- | --- | --- | --- | --- |
| E1 | Server | Versi PHP | Periksa di control panel | PHP 8.x | Belum diuji | |
| E2 | Server | HTTPS | Buka situs lewat `https://` | Sertifikat valid | Belum diuji | |
| E3 | Server | Halaman publik | Buka URL dari HP dan laptop | Semua foto dan gaya tampil | Belum diuji | |
| E4 | AI | cURL ke Gemini | Klik **Analisis AI** dari URL publik | Analisis berhasil | Belum diuji | |
| E5 | Upload | Upload foto | Tambah artikel dengan foto | Foto tersimpan dan tampil | Belum diuji | |
| E6 | Keamanan | Password akun | Coba login dengan password bawaan | Login ditolak | Belum diuji | |
| E7 | Keamanan | File konfigurasi | Buka `/config.local.php` di browser | Halaman kosong, tanpa isi konfigurasi | Belum diuji | |
