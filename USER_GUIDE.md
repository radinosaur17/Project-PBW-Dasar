# Panduan Pengguna Dino'sJEPRET

Panduan ini untuk pengunjung, admin, dan penguji. Cara memasang aplikasi ada di [INSTALL.md](INSTALL.md).

- [Untuk pengunjung](#untuk-pengunjung)
- [Untuk admin](#untuk-admin)
- [Jika AI gagal](#jika-ai-gagal)
- [Pertanyaan umum](#pertanyaan-umum)

## Untuk pengunjung

Halaman publik bisa dibuka tanpa login.

### 1. Membaca artikel

Buka menu **Article**. Setiap kartu berisi foto, tanggal, mood, isi, dan tag. Kotak **TL;DR** berisi ringkasan satu sampai dua kalimat.

![Kartu artikel dengan ringkasan dan tag](screenshots/01-public-artikel.jpg)

### 2. Menyaring artikel berdasarkan tag

Klik salah satu tag di atas daftar artikel, atau tag bertanda `#` di dalam kartu. Daftar langsung berubah tanpa memuat ulang halaman. Klik **Semua** untuk kembali.

Di HP, geser baris tag ke samping untuk melihat tag lainnya.

![Filter tag "kota lama" sedang aktif](screenshots/02-public-tag-filter.jpg)

### 3. Melihat kalender mood dan refleksi bulanan

1. Buka menu **Mood**.
2. Pilih bulan. Hanya bulan yang memiliki artikel yang muncul.
3. Klik tanggal berwarna untuk melihat artikel dan moodnya.

| Warna | Arti |
| --- | --- |
| Hijau | Positif |
| Kuning kecokelatan | Netral |
| Merah | Negatif |
| Abu-abu | Belum dianalisis |

Setiap artikel punya penanda sendiri, jadi satu tanggal bisa memiliki beberapa penanda. Refleksi bulan tersebut ada di bawah kalender.

![Detail tanggal dan refleksi bulanan](screenshots/03-public-kalender-mood.jpg)

### 4. Melihat galeri

Buka menu **Gallery**. Foto berganti otomatis, atau gunakan panah kiri dan kanan.

![Galeri foto](screenshots/04-public-gallery.jpg)

### 5. Mengganti tema

Klik **Dark** atau **Light** di kanan atas.

![Halaman publik dalam mode gelap](screenshots/05-public-mode-gelap.jpg)

## Untuk admin

### 6. Login

1. Klik **Login** di menu halaman publik.
2. Masukkan username dan password, lalu klik **Login**.

Untuk instalasi lokal, gunakan akun yang tercantum di [INSTALL.md](INSTALL.md#6-jalankan-dan-login). Akun untuk situs online diberikan lewat KULINO.

![Halaman login](screenshots/06-login.jpg)

### 7. Melihat dashboard

Dashboard menampilkan jumlah artikel, jumlah foto, dan status analisis AI artikel.

| Status | Arti |
| --- | --- |
| Sukses | Data berasal dari AI |
| Manual | Data diisi atau diubah admin |
| Belum | Belum dianalisis |
| Gagal | Percobaan AI terakhir gagal |

### 8. Membuat refleksi bulanan

1. Di dashboard, pilih bulan pada bagian **Refleksi Bulanan AI**.
2. Klik **Generate Refleksi AI** dan tunggu beberapa detik.

Hasilnya langsung tampil di kalender mood pada halaman publik. Jika dibuat ulang, refleksi lama diganti. Bulan tanpa artikel tidak bisa dibuatkan refleksi.

![Dashboard setelah refleksi dibuat](screenshots/07-dashboard-refleksi.jpg)

### 9. Menambah artikel

1. Buka menu **Article**, lalu klik **Tambah Article**.
2. Isi judul dan isi.
3. Pilih foto jika ada. Format JPG, PNG, atau GIF, maksimal 2 MB.
4. Klik **simpan**.

Tag dan mood boleh dikosongkan karena bisa diisi AI setelahnya. Untuk mengisinya sendiri, klik **Isi Tag & Mood Manual (Opsional)**.

![Form tambah artikel](screenshots/08-article-tambah.jpg)

### 10. Menganalisis artikel dengan AI

Klik **Analisis AI** pada baris artikel dan tunggu beberapa detik. Tag, mood, suasana, dan ringkasan akan terisi, lalu muncul di halaman publik.

Menganalisis ulang akan mengganti tag, mood, suasana, dan ringkasan yang ada, termasuk isian manual.

![Analisis artikel berhasil](screenshots/09-article-analisis-ai.jpg)

### 11. Mengubah, menghapus, dan mencari

- **Mengubah:** klik ikon pensil hijau, ubah isinya, lalu klik **simpan**. Tanggal artikel tidak berubah.
- **Menghapus:** klik ikon silang merah, lalu konfirmasi. Data yang dihapus tidak bisa dikembalikan.
- **Mencari:** ketik minimal tiga huruf di kotak pencarian.

### 12. Mengelola galeri

1. Buka menu **Gallery**, lalu klik **Tambah Gallery**.
2. Isi judul, pilih foto, lalu simpan.
3. Klik **Analisis AI** untuk mengisi kategori dan alt text secara otomatis.

Alt text adalah penjelasan foto yang dibacakan aplikasi pembaca layar. Kategori yang tersedia: Alam, Arsitektur, Hewan, School, dan Umum.

![Analisis foto berhasil](screenshots/12-gallery-analisis-ai.jpg)

## Jika AI gagal

AI bisa gagal karena kuota habis, layanan sedang sibuk, internet terputus, atau sengaja dimatikan. Artikel dan foto tetap aman.

Saat gagal, muncul pesan kuning berisi penyebabnya.

![Pesan saat analisis AI gagal](screenshots/10-article-ai-gagal.jpg)

Kamu bisa mencoba lagi nanti, atau mengisinya sendiri:

1. Klik ikon pensil pada artikel.
2. Di bagian **Jalur Manual / Edit Hasil AI**, isi tag (pisahkan dengan koma, maksimal 5), mood, suasana, dan ringkasan.
3. Klik **simpan**. Statusnya menjadi `manual`, dan datanya tampil di halaman publik seperti biasa.

![Mengisi tag dan mood secara manual](screenshots/11-article-isi-manual.jpg)

Untuk foto, caranya sama: klik ikon pensil, lalu isi kategori dan alt text.

## Pertanyaan umum

**Mengapa hasil AI berbeda saat dianalisis ulang?**
AI menyusun jawaban baru setiap kali. Perbedaan kecil pada tag atau ringkasan itu wajar.

**Hasil AI kurang tepat. Apa yang harus dilakukan?**
Perbaiki lewat form Edit. Statusnya akan berubah menjadi `manual`.

**Mengapa foto ditolak?**
Periksa formatnya (JPG, PNG, atau GIF) dan ukurannya (maksimal 2 MB).

**Mengapa refleksi belum muncul di kalender?**
Refleksi harus dibuat dulu oleh admin lewat dashboard.
