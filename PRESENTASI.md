# Panduan Presentasi dan Demo

Demo maksimal **5 menit** dari URL publik. Kedua anggota harus bisa menjelaskan seluruh alur, bukan hanya bagiannya sendiri.

## 1. Checklist deploy InfinityFree

Langkah lengkap ada di [INSTALL.md](INSTALL.md#7-deploy-ke-infinityfree). Centang setelah benar-benar dilakukan.

**Menyiapkan server**

- [ ] Akun dan situs dibuat
- [ ] PHP 8.x aktif
- [ ] Database dibuat, lalu host, nama, user, dan password-nya dicatat
- [ ] `database.sql` tanpa `CREATE DATABASE` dan `USE` sudah di-import
- [ ] File proyek, termasuk `img/` dan `assets/`, sudah ada di `htdocs`
- [ ] `config.local.php` dibuat langsung di server
- [ ] HTTPS aktif

**Memeriksa**

- [ ] Password kedua akun bawaan sudah diganti
- [ ] `git status` tidak menampilkan `config.local.php`
- [ ] Analisis AI berhasil dari URL publik
- [ ] `AI_ENABLED = false` benar-benar mematikan AI (baris C3 di [QA_CHECKLIST.md](QA_CHECKLIST.md))
- [ ] Bagian E di QA_CHECKLIST.md sudah diisi
- [ ] URL demo sudah ditulis di README.md
- [ ] URL dan akun uji sudah dikumpulkan di KULINO

## 2. Persiapan sebelum tampil

- [ ] Buka situs 10 menit sebelumnya, lalu login
- [ ] Siapkan tiga tab: halaman publik, halaman admin, dan File Manager yang membuka `config.local.php`
- [ ] Atur layar agar File Manager hanya terlihat di laptop (mode Extend), karena `config.local.php` berisi API key
- [ ] Siapkan satu foto di bawah 2 MB dan teks artikel yang tinggal ditempel
- [ ] Pastikan `AI_ENABLED` bernilai `true`
- [ ] Siapkan video rekaman demo sebagai cadangan

Contoh teks artikel:

> **Hujan di Halte**
> Hujan turun tepat saat bus terakhir lewat. Dino menunggu di halte sambil memotret lampu jalan yang memantul di genangan air. Awalnya kesal, tetapi lama-lama suasananya terasa menenangkan.

## 3. Alur demo 5 menit

| Waktu | Pembicara | Yang dilakukan | Yang disampaikan |
| --- | --- | --- | --- |
| 0:00–0:20 | Zamil | Buka halaman utama | Dino'sJEPRET adalah jurnal foto yang dibantu AI, tetapi tetap berfungsi tanpa AI |
| 0:20–1:10 | Zamil | Klik satu tag, buka kalender mood, klik satu tanggal | Filter memakai AJAX. Kalender dan refleksi dibaca dari database, jadi tidak memakai kuota AI |
| 1:10–1:40 | Yasin | Buka dashboard yang sudah login | Password disimpan sebagai hash, query memakai prepared statement |
| 1:40–2:40 | Yasin | Tambah artikel, klik **Analisis AI** | PHP memanggil Gemini dengan cURL, meminta JSON sesuai skema, lalu memvalidasinya sebelum disimpan |
| 2:40–3:40 | Zamil | Ubah `AI_ENABLED` ke `false` di layar laptop, klik **Analisis AI**, isi manual | Pesan jelas, data aman, dan admin tetap bisa bekerja |
| 3:40–4:20 | Yasin | Nyalakan lagi AI, klik **Analisis AI** pada satu foto | Gemini membaca gambar dan membuat alt text. Kegagalan tadi tercatat di `ai_logs` |
| 4:20–4:40 | Zamil | Tampilkan QA_CHECKLIST.md | Hasil uji dicatat apa adanya, termasuk yang gagal atau belum diuji |
| 4:40–5:00 | Yasin | Kembali ke halaman utama | Penutup dan tanya jawab |

Pembagian waktu: Zamil 2 menit 30 detik, Yasin 2 menit 30 detik.

**Jika waktu kurang:** lewati analisis foto. Jangan lewati demo mematikan AI, karena itu bagian dari penilaian.

**Jika skenario C3 di QA_CHECKLIST.md masih Fail:** jangan pakai `AI_ENABLED`. Kosongkan `GEMINI_API_KEY` untuk mematikan AI, lalu isi lagi setelahnya. Hasil di layar sama: pesan gagal dan pengisian manual.

**Jika perubahan konfigurasi belum terasa:** tunggu beberapa detik, lalu coba lagi. Server bisa menyimpan cache file PHP.

### Jika ada masalah

| Masalah | Yang dilakukan |
| --- | --- |
| Gemini sibuk atau kuota habis | Gunakan sebagai demo jalur manual, lalu tunjukkan artikel lain yang sudah dianalisis |
| Hosting tidak bisa dibuka | Putar video cadangan, lalu tunjukkan aplikasi di laptop |
| Internet kampus lambat | Gunakan hotspot HP |

## 4. Pembagian materi

**Yasin: backend, database, dan AI**

- Struktur tujuh tabel dan relasi artikel dengan tag
- `password_hash()` dan prepared statement
- `ai_helper.php`: cURL, JSON mode, dan timeout
- `ai_repository.php`: validasi, transaksi, dan `ai_logs`
- Analisis foto dan refleksi bulanan

**Zamil: frontend, pengujian, dan rilis**

- Halaman publik: galeri dinamis, filter tag, kalender mood, dan mode gelap
- Tombol Analisis AI dan pengisian manual
- Hasil pengujian di QA_CHECKLIST.md
- Dokumentasi dan deploy

## 5. Bank tanya jawab

**Mengapa API key disimpan di PHP, bukan JavaScript?**
Kode JavaScript dikirim ke browser dan bisa dibaca siapa saja. Di PHP, key tetap di server. Browser hanya mengirim ID artikel.

**Bagaimana cara kerja `password_hash()`?**
Password diubah menjadi hash satu arah dengan salt acak, sehingga dua password yang sama menghasilkan hash berbeda. Saat login, `password_verify()` mencocokkan password dengan hash itu. Password asli tidak pernah disimpan.

**Bagaimana prepared statement mencegah SQL injection?**
Struktur query dikirim lebih dulu ke database, lalu nilainya dikirim terpisah. Isian pengguna selalu dianggap data, bukan perintah SQL.

**Apa yang terjadi jika kuota Gemini habis?**
Gemini membalas HTTP 429. Aplikasi menampilkan pesan, menandai status `gagal`, dan mencatatnya di `ai_logs`. Data lama tidak hilang dan admin bisa mengisi manual.

**Bagaimana memastikan jawaban AI bisa dipakai?**
Ada dua lapis. Skema JSON meminta Gemini menjawab dengan bentuk tertentu, lalu PHP memeriksa lagi setiap nilainya. Mood di luar tiga pilihan, misalnya, langsung ditolak.

**Mengapa hasil AI disimpan di database?**
Supaya halaman publik cepat, kuota tidak terpakai setiap ada pengunjung, dan hasilnya tetap ada saat AI mati.

**Mengapa ada tabel `article_tags`?**
Satu artikel bisa memiliki banyak tag dan satu tag bisa dipakai banyak artikel. Tabel penghubung membuat filter mudah dan nama tag tidak tersimpan berulang.

**Apa beda status `sukses` dan `manual`?**
`sukses` berarti datanya dari AI. `manual` berarti diisi atau diubah admin. Mengubah judul saja tidak mengubah status.

**Bagaimana XSS dicegah?**
Semua teks dari pengguna dan AI melewati `htmlspecialchars()` sebelum ditampilkan, sehingga `<script>` tampil sebagai teks biasa.

**Bagaimana upload diamankan?**
Ekstensi dan ukuran dibatasi, isi file diperiksa dengan `getimagesize()`, dan nama file dibuat ulang oleh server.

**Apa kekurangan aplikasi ini?**
Form admin belum memakai token CSRF, dan percobaan login belum dibatasi. Keduanya menjadi prioritas jika aplikasi dikembangkan lagi.
