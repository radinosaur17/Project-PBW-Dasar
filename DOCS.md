# Dokumentasi Teknis Dino'sJEPRET

Dokumen ini menjelaskan arsitektur, database, integrasi AI, penanganan kegagalan, dan keamanan. Cara memasang aplikasi ada di [INSTALL.md](INSTALL.md).

## 1. Istilah

| Istilah | Arti |
| --- | --- |
| Artikel | Satu catatan jurnal: judul, isi, foto, dan tanggal |
| Tag | Topik artikel, 3–5 kata atau frasa pendek dari AI, atau isian manual |
| Mood | Penilaian nada tulisan: `positif`, `netral`, atau `negatif` |
| Suasana | Satu kata yang menggambarkan perasaan, misalnya "tenang" |
| Ringkasan | TL;DR artikel, 1–2 kalimat |
| Refleksi bulanan | Satu paragraf yang merangkum semua artikel dalam satu bulan |
| Jalur manual | Pengisian data lewat form Edit ketika AI gagal atau dimatikan |
| Status AI | Asal data analisis sebuah artikel atau foto (lihat bagian 3) |

## 2. Arsitektur

```mermaid
flowchart LR
    B["Browser<br>HTML, JS, AJAX"]
    subgraph S["Server PHP"]
        H["Halaman<br>index.php, admin.php"]
        E["Endpoint AI<br>ai_analyze.php<br>ai_gallery_analyze.php<br>ai_reflection.php"]
        C["ai_helper.php<br>cURL"]
        R["ai_repository.php<br>validasi dan simpan"]
    end
    G["Google Gemini API"]
    D[("MySQL")]

    B -->|buka halaman| H
    B -->|POST AJAX| E
    E --> C
    C -->|HTTPS + API key| G
    G -->|JSON| C
    E --> R
    R --> D
    H --> D
    E -->|JSON| B
```

| Lapisan | File | Tugas |
| --- | --- | --- |
| Halaman publik | `index.php`, `article_filter.php`, `public_helper.php` | Artikel, filter tag, kalender mood, refleksi, dan galeri |
| Halaman admin | `admin.php`, `dashboard.php`, `article.php`, `gallery.php` | CRUD, jalur manual, dan tombol AI |
| Pencarian AJAX | `article_search.php`, `gallery_search.php` | Potongan HTML untuk tabel admin |
| Endpoint AI | `ai_analyze.php`, `ai_gallery_analyze.php`, `ai_reflection.php` | Menerima request, mengembalikan JSON |
| Klien AI | `ai_helper.php` | Satu-satunya file yang menghubungi Gemini |
| Penyimpanan AI | `ai_repository.php` | Validasi, transaksi database, dan log |

### Kenapa AI dipanggil dari PHP

Kode JavaScript bisa dibaca siapa saja lewat DevTools. Jika browser memanggil Gemini langsung, API key ikut terkirim ke pengunjung dan bisa disalahgunakan. Karena itu browser hanya mengirim ID artikel, foto, atau bulan ke PHP. API key tetap berada di server.

## 3. Database

```mermaid
erDiagram
    article ||--o{ article_tags : memiliki
    tags ||--o{ article_tags : dipakai

    user {
        int id PK
        varchar username UK
        varchar password
        varchar foto
    }
    article {
        int id PK
        varchar judul
        text isi
        varchar gambar
        datetime tanggal
        varchar username
        enum mood
        varchar suasana
        text ringkasan
        enum ai_status
    }
    tags {
        int id PK
        varchar nama UK
    }
    article_tags {
        int article_id PK, FK
        int tag_id PK, FK
    }
    gallery {
        int id PK
        varchar judul
        varchar kategori
        varchar alt_text
        varchar gambar
        datetime tanggal
        varchar username
        enum ai_status
    }
    ai_logs {
        int id PK
        enum target_type
        int target_id
        varchar provider
        enum status
        text response_raw
        text error_message
        datetime created_at
    }
    monthly_reflections {
        int id PK
        char bulan UK
        text ringkasan
        datetime updated_at
    }
```

| Tabel | Fungsi |
| --- | --- |
| `user` | Akun admin. `password` berisi hash, bukan password asli |
| `article` | Artikel beserta hasil analisisnya |
| `tags` | Daftar nama tag yang unik |
| `article_tags` | Penghubung banyak-ke-banyak antara artikel dan tag |
| `gallery` | Foto, kategori, dan alt text |
| `ai_logs` | Riwayat pemanggilan AI, sukses maupun gagal |
| `monthly_reflections` | Satu refleksi per bulan, dengan format `YYYY-MM` |

**Relasi.** Hanya `article_tags` yang memakai foreign key, yaitu ke `article` dan `tags` dengan `ON DELETE CASCADE`. Menghapus artikel otomatis menghapus hubungan tag-nya. Kolom `username` di `article` dan `gallery` menyimpan nama pengguna tanpa foreign key. `ai_logs.target_id` juga tanpa foreign key, sehingga log tetap ada setelah datanya dihapus.

### Status AI

Kolom `ai_status` ada di `article` dan `gallery`.

| Nilai | Arti |
| --- | --- |
| `belum` | Belum dianalisis dan belum diisi manual |
| `sukses` | Data berasal dari AI |
| `gagal` | Percobaan AI terakhir gagal. Data lama tidak dihapus |
| `manual` | Data diisi atau diubah oleh admin |

Form Edit selalu mengirim ulang isian lama. Karena itu `article.php` dan `gallery.php` membandingkannya dengan data tersimpan. Status `sukses` hanya berubah menjadi `manual` jika data analisisnya memang diubah. Memperbaiki judul tidak mengubah status.

## 4. Integrasi AI

### Alur analisis artikel

```mermaid
sequenceDiagram
    actor A as Admin
    participant J as article.php (jQuery)
    participant E as ai_analyze.php
    participant H as ai_helper.php
    participant G as Gemini API
    participant R as ai_repository.php
    participant D as MySQL

    A->>J: Klik Analisis AI
    J->>E: POST article_id
    E->>D: Ambil judul dan isi
    E->>H: callGeminiText(prompt, schema)
    H->>G: POST generateContent
    G-->>H: JSON
    H-->>E: ok, data, raw, error
    alt Berhasil dan valid
        E->>R: saveArticleAiResult()
        R->>D: Simpan artikel dan tag dalam satu transaksi
        E->>R: logAiResult(sukses)
        E-->>J: ok: true
    else Gagal
        E->>R: markArticleAiFailed()
        R->>D: ai_status = gagal, catat ai_logs
        E-->>J: ok: false, fallback_manual: true
    end
    J-->>A: Pesan hasil, tabel dimuat ulang
```

### Endpoint

Semua endpoint AI hanya menerima `POST` dan mewajibkan login.

| Endpoint | Parameter | Hasil |
| --- | --- | --- |
| `ai_analyze.php` | `article_id` | Tag, mood, suasana, dan ringkasan |
| `ai_gallery_analyze.php` | `gallery_id` | Kategori dan alt text |
| `ai_reflection.php` | `bulan` (`YYYY-MM`) | Satu paragraf refleksi |

Kode HTTP: `401` belum login, `405` method salah, `400` parameter salah, `404` data tidak ditemukan. Kegagalan AI dikembalikan sebagai JSON dengan `ok: false`, sehingga JavaScript bisa menampilkan pesannya.

### Request ke Gemini

`ai_helper.php` mengirim request ke `/v1beta/models/{model}:generateContent`. API key dikirim lewat header `x-goog-api-key`, bukan di URL, agar tidak ikut tercatat di log server.

```json
{
  "contents": [
    { "parts": [{ "text": "Kamu adalah asisten analisis jurnal harian ..." }] }
  ],
  "generationConfig": {
    "temperature": 0.3,
    "responseMimeType": "application/json",
    "responseSchema": {
      "type": "OBJECT",
      "properties": {
        "tags": { "type": "ARRAY", "items": { "type": "STRING" } },
        "mood": { "type": "STRING", "enum": ["positif", "netral", "negatif"] },
        "suasana": { "type": "STRING" },
        "ringkasan": { "type": "STRING" }
      },
      "required": ["tags", "mood", "suasana", "ringkasan"]
    }
  }
}
```

`responseMimeType` meminta keluaran JSON dan `responseSchema` menentukan bentuknya. Nilai `temperature` yang rendah membuat hasil lebih konsisten.

Bentuk jawaban yang diharapkan:

```json
{
  "tags": ["kucing", "rumah", "hewan peliharaan"],
  "mood": "positif",
  "suasana": "ceria",
  "ringkasan": "Kucing kesayangan Dino bersantai di pot tanaman dan membuat hari terasa lebih ceria."
}
```

### Validasi jawaban

Jawaban AI tidak langsung dipercaya. `ai_helper.php` membersihkan pembungkus Markdown dan memeriksa JSON. Setelah itu `validateArticleAiPayload()` di `ai_repository.php` memeriksa setiap field:

| Field | Aturan |
| --- | --- |
| `mood` | Harus salah satu dari tiga nilai. Selain itu, hasil ditolak |
| `suasana` | Diambil kata pertama, huruf kecil, maksimal 30 karakter. Jika kosong, hasil ditolak |
| `tags` | Huruf kecil, tanpa `#` dan duplikat, maksimal 5 tag. Jika tidak ada yang valid, hasil ditolak |
| `ringkasan` | Dipotong pada 400 karakter |

Artikel dan tag disimpan dalam satu transaksi. Jika satu langkah gagal, semuanya dibatalkan.

### Analisis foto

Foto di atas 2 MB diperkecil dengan GD menjadi maksimal 1280 piksel, lalu dikirim sebagai base64. Jika GD tidak tersedia, foto asli dikirim selama ukurannya tidak lebih dari 4 MB. Gemini juga diminta mengembalikan `layak_tampil` dan `catatan_moderasi`. Keduanya dikirim dalam respons endpoint dan tercatat di `ai_logs`, tetapi tidak menyembunyikan foto secara otomatis.

## 5. Ketahanan dan jalur manual

| Keadaan | Yang terjadi |
| --- | --- |
| `AI_ENABLED` bernilai `false` | Dirancang berhenti sebelum menghubungi Gemini, lihat [batasan yang diketahui](#batasan-yang-diketahui) |
| API key kosong | Request berhenti dengan pesan "API key Gemini belum dikonfigurasi" |
| API key salah (400/403) | Pesan error dari Gemini diteruskan dan dicatat |
| Kuota habis (429) | Dicatat sebagai gagal, bisa dicoba lagi nanti |
| Timeout atau tanpa internet | cURL berhenti setelah 20–25 detik |
| JSON rusak atau isinya tidak valid | Hasil ditolak dan tidak disimpan |

Pada semua keadaan itu:

1. CRUD tetap berjalan karena tidak bergantung pada AI.
2. Kegagalan dicatat di `ai_logs` dengan status `gagal`.
3. Data analisis lama tidak dihapus.
4. Admin melihat pesan kegagalan. Untuk artikel dan foto, pesannya mengarahkan ke form Edit.

Hasil AI disimpan di database, jadi membuka halaman publik tidak memakai kuota Gemini.

## 6. Keamanan

| Risiko | Penanganan |
| --- | --- |
| SQL injection | Semua nilai dari pengguna masuk lewat prepared statement |
| XSS | Keluaran di-escape dengan `htmlspecialchars()`. Pesan AJAX dipasang sebagai teks, bukan HTML |
| Password bocor | Disimpan dengan `password_hash()`, diperiksa dengan `password_verify()` |
| Session fixation | `session_regenerate_id(true)` setelah login berhasil |
| Local file inclusion | `admin.php` hanya menerima `dashboard`, `article`, dan `gallery` |
| Upload berbahaya | Ekstensi dibatasi, ukuran maksimal 2 MB, isi diperiksa `getimagesize()`, nama file dibuat ulang |
| File terhapus tanpa sengaja | Nama file diambil dari database. Foto hanya dihapus jika tidak dipakai artikel atau foto galeri lain |
| API key bocor | Hanya ada di `config.local.php`, yang terdaftar di `.gitignore` |
| Akses tanpa login | Halaman admin, endpoint pencarian, dan endpoint AI memeriksa session |

### Batasan yang diketahui

Aplikasi ini berskala proof of concept. Form admin belum memakai token CSRF, dan percobaan login belum dibatasi.

Saat ini nilai `AI_ENABLED = false` belum dipatuhi oleh `ai_helper.php` (skenario C3 di [QA_CHECKLIST.md](QA_CHECKLIST.md)). Sampai diperbaiki, matikan AI dengan mengosongkan `GEMINI_API_KEY`.

## 7. Kalender mood dan filter tag

- **Filter tag.** `index.php` mengambil hasil dari `article_filter.php` dengan `fetch()`. Keduanya memakai fungsi kartu yang sama di `public_helper.php`, sehingga tampilannya selalu sama.
- **Kalender mood.** Artikel dikelompokkan per tanggal. Jika satu tanggal punya beberapa artikel, setiap artikel mendapat penanda mood sendiri.
- **Tanggal artikel.** Mengedit artikel tidak mengubah tanggalnya, sehingga posisinya di kalender tetap.
