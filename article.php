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

    // cek apakah ada id yang dikirimkan dari form
    if (isset($_POST['id']) && $_POST['id'] !== '') {

        // jika ada id, lakukan UPDATE
        $id = (int) $_POST['id'];
        $gambar_lama = basename((string) ($_POST['gambar_lama'] ?? ''));

        if ($nama_gambar === '') {
            // jika tidak ganti gambar
            $gambar = $gambar_lama;
        } elseif ($gambar_lama !== '') {
            // jika ganti gambar, hapus gambar lama dengan aman
            $oldFilePath = __DIR__ . '/img/' . $gambar_lama;
            if (is_file($oldFilePath)) {
                unlink($oldFilePath);
            }
        }

        $stmt = $conn->prepare("UPDATE article
                                SET
                                judul = ?,
                                isi = ?,
                                gambar = ?,
                                tanggal = ?,
                                username = ?
                                WHERE id = ?");

        $stmt->bind_param(
            "sssssi",
            $judul,
            $isi,
            $gambar,
            $tanggal,
            $username,
            $id
        );

        $simpan = $stmt->execute();
        $stmt->close();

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
        $stmt->close();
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
    $gambar = basename((string) ($_POST['gambar'] ?? ''));

    if ($gambar !== '') {
        // hapus file gambar dari folder /img secara aman
        $filePath = __DIR__ . '/img/' . $gambar;
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    $stmt = $conn->prepare("DELETE FROM article WHERE id = ?");
    $stmt->bind_param("i", $id);
    $hapus = $stmt->execute();
    $stmt->close();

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
            }
        });
    }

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
