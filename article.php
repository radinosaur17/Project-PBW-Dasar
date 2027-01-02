<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username'])) {
    header("location:login.php");
    exit;
}
if (!isset($conn)) {
    require_once "connection.php";
}

require_once "upload_foto.php";
require_once "ai_repository.php";

/**
 * Membaca dan merapikan isian manual tag, mood, suasana, dan ringkasan.
 * Nilai kosong menjadi null agar sama dengan kondisi "belum diisi" di database.
 */
function baca_isian_manual(array $post): array {
    $tags = [];
    foreach (explode(',', (string) ($post['tags_manual'] ?? '')) as $tag) {
        $tag = mb_strtolower(trim($tag), 'UTF-8');
        $tag = preg_replace('/^#+\s*/u', '', $tag) ?? '';
        $tag = preg_replace('/\s+/u', ' ', $tag) ?? '';
        $tag = mb_substr($tag, 0, 50, 'UTF-8');
        if ($tag !== '' && !in_array($tag, $tags, true)) {
            $tags[] = $tag;
        }
    }

    $mood = (string) ($post['mood'] ?? '');
    $suasana = mb_substr(trim((string) ($post['suasana'] ?? '')), 0, 30, 'UTF-8');
    // textarea mengirim baris baru sebagai \r\n, samakan dengan yang tersimpan
    $ringkasan = str_replace("\r\n", "\n", (string) ($post['ringkasan'] ?? ''));
    $ringkasan = mb_substr(trim($ringkasan), 0, 400, 'UTF-8');

    return [
        'tags'      => array_slice($tags, 0, 5),
        'mood'      => in_array($mood, ['positif', 'netral', 'negatif'], true) ? $mood : null,
        'suasana'   => $suasana !== '' ? $suasana : null,
        'ringkasan' => $ringkasan !== '' ? $ringkasan : null,
    ];
}

/**
 * Mengambil data artikel yang tersimpan beserta tag-nya.
 */
function ambil_artikel(mysqli $conn, int $id): ?array {
    $stmt = $conn->prepare("SELECT gambar, mood, suasana, ringkasan, ai_status FROM article WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $artikel = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$artikel) {
        return null;
    }

    $stmt = $conn->prepare("SELECT t.nama
                            FROM article_tags at
                            JOIN tags t ON t.id = at.tag_id
                            WHERE at.article_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $artikel['tags'] = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'nama');
    $stmt->close();

    return $artikel;
}

// jika tombol simpan diklik
if (isset($_POST['simpan'])) {

    $judul = trim((string) ($_POST['judul'] ?? ''));
    $isi = trim((string) ($_POST['isi'] ?? ''));
    $tanggal = date("Y-m-d H:i:s");
    $username = $_SESSION['username'];
    $gambar = '';
    $nama_gambar = $_FILES['gambar']['name'] ?? '';

    // jika ada file baru yang dikirim
    if ($nama_gambar !== '') {

        // panggil fungsi upload_foto
        $cek_upload = upload_foto($_FILES["gambar"]);

        // cek status upload
        if ($cek_upload['status']) {
            $gambar = $cek_upload['message'];
        } else {
            $msgEsc = json_encode($cek_upload['message']);
            echo "<script>
                alert($msgEsc);
                document.location='admin.php?page=article';
            </script>";
            exit;
        }
    }

    $manual = baca_isian_manual($_POST);
    $ada_isian = $manual['tags'] || $manual['mood'] || $manual['suasana'] || $manual['ringkasan'];

    // cek apakah ada id yang dikirimkan dari form
    if (isset($_POST['id']) && $_POST['id'] !== '') {

        // jika ada id, lakukan UPDATE
        $id = (int) $_POST['id'];
        $lama = ambil_artikel($conn, $id);

        if ($lama === null) {
            hapus_foto_tak_terpakai($conn, $gambar);
            echo "<script>
                alert('Artikel tidak ditemukan');
                document.location='admin.php?page=article';
            </script>";
            exit;
        }

        // jika tidak ganti gambar, pakai gambar yang tersimpan
        if ($gambar === '') {
            $gambar = $lama['gambar'];
        }

        // tanggal tidak ikut diubah agar posisi artikel di kalender mood tetap
        $stmt = $conn->prepare("UPDATE article
                                SET
                                judul = ?,
                                isi = ?,
                                gambar = ?,
                                username = ?
                                WHERE id = ?");

        $stmt->bind_param(
            "ssssi",
            $judul,
            $isi,
            $gambar,
            $username,
            $id
        );

        $simpan = $stmt->execute();
        $stmt->close();

        if ($simpan && $gambar !== $lama['gambar']) {
            hapus_foto_tak_terpakai($conn, $lama['gambar']);
        }

        // form edit selalu mengirim isian lama, jadi bandingkan dulu:
        // hasil AI hanya berubah menjadi 'manual' jika isinya memang diubah
        $tags_lama = $lama['tags'];
        $tags_baru = $manual['tags'];
        sort($tags_lama);
        sort($tags_baru);

        $berubah = $tags_lama !== $tags_baru
            || (string) $lama['mood'] !== (string) $manual['mood']
            || (string) $lama['suasana'] !== (string) $manual['suasana']
            || (string) $lama['ringkasan'] !== (string) $manual['ringkasan'];

        if ($simpan && ($berubah || ($ada_isian && $lama['ai_status'] !== 'sukses'))) {
            $simpan = saveArticleAiResult($conn, $id, $manual, $ada_isian ? 'manual' : 'belum');
        }

    } else {

        // jika tidak ada id, lakukan INSERT data baru dengan ai_status awal 'belum'
        $ai_status = 'belum';
        $stmt = $conn->prepare("INSERT INTO article
                                (judul, isi, gambar, tanggal, username, ai_status)
                                VALUES (?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "ssssss",
            $judul,
            $isi,
            $gambar,
            $tanggal,
            $username,
            $ai_status
        );

        $simpan = $stmt->execute();
        $id = (int) $stmt->insert_id;
        $stmt->close();

        // isian manual bersifat opsional
        if ($simpan && $ada_isian) {
            $simpan = saveArticleAiResult($conn, $id, $manual, 'manual');
        }
    }

    if ($simpan) {
        echo "<script>
            alert('Simpan data sukses');
            document.location='admin.php?page=article';
        </script>";
    } else {
        echo "<script>
            alert('Simpan data gagal');
            document.location='admin.php?page=article';
        </script>";
    }
    exit;
}

// jika tombol hapus diklik
if (isset($_POST['hapus'])) {

    $id = (int) ($_POST['id'] ?? 0);
    $lama = ambil_artikel($conn, $id);

    $stmt = $conn->prepare("DELETE FROM article WHERE id = ?");
    $stmt->bind_param("i", $id);
    $hapus = $stmt->execute();
    $stmt->close();

    // file gambar dihapus setelah datanya terhapus, dan hanya jika tidak dipakai data lain
    if ($hapus && $lama !== null) {
        hapus_foto_tak_terpakai($conn, $lama['gambar']);
    }

    if ($hapus) {
        echo "<script>
            alert('Hapus data sukses');
            document.location='admin.php?page=article';
        </script>";
    } else {
        echo "<script>
            alert('Hapus data gagal');
            document.location='admin.php?page=article';
        </script>";
    }
    exit;
}
?>

<div class="container">

    <!-- BARIS TOMBOL TAMBAH DAN SEARCH BOX -->
    <div class="row mb-2">

        <!-- KOLOM KIRI -->
        <div class="col-md-6">
            <button
                type="button"
                class="btn btn-secondary mb-2"
                data-bs-toggle="modal"
                data-bs-target="#modalTambah"
            >
                <i class="bi bi-plus-lg"></i> Tambah Article
            </button>
        </div>

        <!-- KOLOM KANAN -->
        <div class="col-md-6">
            <div class="input-group">
                <input
                    type="text"
                    id="search"
                    class="form-control"
                    placeholder="Ketikkan minimal 3 karakter untuk pencarian..."
                >
                <span class="input-group-text">
                    <i class="bi bi-search"></i>
                </span>
            </div>
        </div>

    </div>
    <!-- AKHIR BARIS TOMBOL DAN SEARCH -->

    <!-- Pesan hasil analisis AI -->
    <div id="aiNotice" aria-live="polite"></div>

    <div class="row">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th class="w-25">Judul</th>
                        <th class="w-50">Isi</th>
                        <th class="w-50">Gambar</th>
                        <th class="w-25">Aksi</th>
                    </tr>
                </thead>

                <tbody id="result">

                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Article -->
    <div class="modal fade" id="modalTambah" tabindex="-1"
        aria-labelledby="modalTambahLabel" aria-hidden="true">

        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modalTambahLabel">
                        Tambah Article
                    </h1>

                    <button type="button" class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                    </button>
                </div>

                <form method="post" action="admin.php?page=article" enctype="multipart/form-data">

                    <div class="modal-body">

                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul</label>
                            <input
                                type="text"
                                class="form-control"
                                id="judul"
                                name="judul"
                                placeholder="Tuliskan Judul Artikel"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="isi" class="form-label">Isi</label>
                            <textarea
                                class="form-control"
                                id="isi"
                                placeholder="Tuliskan Isi Artikel"
                                name="isi"
                                required
                            ></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="gambar" class="form-label">Gambar</label>
                            <input
                                type="file"
                                class="form-control"
                                id="gambar"
                                name="gambar"
                                accept=".jpg,.jpeg,.png,.gif"
                            >
                        </div>

                        <button
                            type="button"
                            class="btn btn-outline-secondary btn-sm"
                            data-bs-toggle="collapse"
                            data-bs-target="#isianManual"
                            aria-expanded="false"
                            aria-controls="isianManual"
                        >
                            Isi Tag &amp; Mood Manual (Opsional)
                        </button>

                        <div class="collapse mt-3" id="isianManual">
                            <div class="mb-3">
                                <label for="tags_manual" class="form-label">Tag</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="tags_manual"
                                    name="tags_manual"
                                    placeholder="alam, pagi, foto"
                                >
                                <div class="form-text">Pisahkan dengan koma, maksimal 5 tag.</div>
                            </div>

                            <div class="mb-3">
                                <label for="mood" class="form-label">Mood</label>
                                <select class="form-select" id="mood" name="mood">
                                    <option value="">Belum diisi</option>
                                    <option value="positif">Positif</option>
                                    <option value="netral">Netral</option>
                                    <option value="negatif">Negatif</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="suasana" class="form-label">Suasana</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="suasana"
                                    name="suasana"
                                    maxlength="30"
                                    placeholder="tenang"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="ringkasan" class="form-label">Ringkasan (TL;DR)</label>
                                <textarea
                                    class="form-control"
                                    id="ringkasan"
                                    name="ringkasan"
                                    rows="2"
                                    maxlength="400"
                                ></textarea>
                            </div>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">
                            Close
                        </button>

                        <input type="submit" value="simpan"
                            name="simpan" class="btn btn-primary">
                    </div>

                </form>

            </div>
        </div>
    </div>
    <!-- Akhir Modal Tambah Article -->

</div>

<script>
    function loadData(keyword = '') {
        $.ajax({
            url: "article_search.php",
            type: "POST",
            data: {
                keyword: keyword
            },
            success: function(data) {
                $("#result").html(data);
            },
            error: function(xhr) {
                tampilkanPesan("danger", xhr.status === 401
                    ? "Sesi login sudah berakhir. Silakan login ulang."
                    : "Daftar artikel gagal dimuat. Periksa koneksi lalu muat ulang halaman.");
            }
        });
    }

    function tampilkanPesan(jenis, pesan) {
        $("<div>", { class: "alert alert-dismissible alert-" + jenis, role: "alert" })
            .text(pesan)
            .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>')
            .appendTo($("#aiNotice").empty());
    }

    // muat ulang tabel, tetapi tunggu dulu jika modal edit/hapus sedang terbuka
    // agar isian yang sedang diketik tidak hilang
    function muatUlangTabel() {
        const modalTerbuka = $("#result .modal.show");
        if (modalTerbuka.length) {
            modalTerbuka.one("hidden.bs.modal", muatUlangTabel);
            return;
        }
        loadData($("#search").val());
    }

    // analisis AI untuk satu artikel
    let analisisBerjalan = false;

    $("#result").on("click", ".btn-analyze-article", function() {
        if (analisisBerjalan) {
            tampilkanPesan("info", "Masih ada analisis yang berjalan. Tunggu sampai selesai.");
            return;
        }

        const tombol = $(this);
        const isiTombol = tombol.html();
        const saranManual = " Klik ikon pensil (Edit) untuk mengisinya.";

        analisisBerjalan = true;
        tombol.prop("disabled", true).html(
            '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Menganalisis...'
        );

        $.ajax({
            url: "ai_analyze.php",
            type: "POST",
            dataType: "json",
            timeout: 40000,
            data: {
                article_id: tombol.data("id")
            }
        }).done(function(res) {
            if (res.ok) {
                tampilkanPesan("success", res.message);
            } else {
                tampilkanPesan("warning", (res.message || "Analisis AI gagal.") + saranManual);
            }
        }).fail(function(xhr) {
            const pesan = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : "Analisis AI gagal karena server tidak memberi jawaban yang benar. Anda tetap dapat mengisi tag dan mood secara manual.";
            tampilkanPesan("warning", pesan + (xhr.status === 401 ? "" : saranManual));
        }).always(function() {
            analisisBerjalan = false;
            tombol.prop("disabled", false).html(isiTombol);
            muatUlangTabel();
        });
    });

    // panggil fungsi pada saat awal load halaman article
    loadData();
    // event pencarian
    $("#search").on("keyup", function() {
        let keyword = $(this).val();

        if (keyword.length >= 3 || keyword.length === 0) {
            loadData(keyword);
        }
    });
</script>
