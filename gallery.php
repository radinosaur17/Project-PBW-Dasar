<?php
// Pastikan user sudah login (aman jika diakses langsung maupun di-include dari admin.php)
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

$allowed_categories = ['Alam', 'Arsitektur', 'Hewan', 'School', 'Umum'];

// Handler SIMPAN (INSERT / UPDATE)
if (isset($_POST['simpan'])) {
    $judul = trim((string) ($_POST['judul'] ?? ''));
    $kategori = trim((string) ($_POST['kategori'] ?? 'Umum'));
    if (!in_array($kategori, $allowed_categories, true)) {
        $kategori = 'Umum';
    }
    $alt_text = trim((string) ($_POST['alt_text'] ?? ''));
    $tanggal = date("Y-m-d H:i:s");
    $username = $_SESSION['username'];
    $gambar = '';
    $nama_gambar = $_FILES['gambar']['name'] ?? '';
    $ai_status = $alt_text !== '' ? 'manual' : 'belum';

    if ($judul === '') {
        echo "<script>
            alert('Judul foto wajib diisi.');
            document.location='admin.php?page=gallery';
        </script>";
        exit;
    }

    // Jika ada file baru yang dikirim
    if ($nama_gambar !== '') {
        $cek_upload = upload_foto($_FILES['gambar']);
        if ($cek_upload['status']) {
            $gambar = $cek_upload['message'];
        } else {
            $msgEsc = json_encode($cek_upload['message']);
            echo "<script>
                alert($msgEsc);
                document.location='admin.php?page=gallery';
            </script>";
            exit;
        }
    }

    if (isset($_POST['id']) && $_POST['id'] !== '') {
        // UPDATE
        $id = (int) $_POST['id'];

        $stmt = $conn->prepare("SELECT kategori, alt_text, gambar, ai_status FROM gallery WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $lama = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$lama) {
            hapus_foto_tak_terpakai($conn, $gambar);
            echo "<script>
                alert('Data gallery tidak ditemukan');
                document.location='admin.php?page=gallery';
            </script>";
            exit;
        }

        // Jika tidak ganti gambar, pakai gambar yang tersimpan
        if ($gambar === '') {
            $gambar = $lama['gambar'];
        }

        // Form edit selalu mengirim isian lama, jadi status hasil AI hanya
        // berubah menjadi 'manual' jika kategori, alt text, atau gambar diubah
        $berubah = $kategori !== $lama['kategori']
            || $alt_text !== $lama['alt_text']
            || $gambar !== $lama['gambar'];

        if (!$berubah && ($alt_text === '' || $lama['ai_status'] === 'sukses')) {
            $ai_status = $lama['ai_status'];
        }

        // Tanggal foto tidak ikut diubah saat data diedit
        $stmt = $conn->prepare(
            "UPDATE gallery
             SET judul = ?, kategori = ?, alt_text = ?, gambar = ?, username = ?, ai_status = ?
             WHERE id = ?"
        );
        $stmt->bind_param("ssssssi", $judul, $kategori, $alt_text, $gambar, $username, $ai_status, $id);
        $simpan = $stmt->execute();
        $stmt->close();

        if ($simpan && $gambar !== $lama['gambar']) {
            hapus_foto_tak_terpakai($conn, $lama['gambar']);
        }
    } else {
        // INSERT baru (gambar wajib)
        if ($gambar === '') {
            echo "<script>
                alert('File gambar wajib dipilih untuk data gallery baru.');
                document.location='admin.php?page=gallery';
            </script>";
            exit;
        }

        $stmt = $conn->prepare(
            "INSERT INTO gallery (judul, kategori, alt_text, gambar, tanggal, username, ai_status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssss", $judul, $kategori, $alt_text, $gambar, $tanggal, $username, $ai_status);
        $simpan = $stmt->execute();
        $stmt->close();
    }

    if ($simpan) {
        echo "<script>
            alert('Simpan data gallery sukses');
            document.location='admin.php?page=gallery';
        </script>";
    } else {
        echo "<script>
            alert('Simpan data gallery gagal');
            document.location='admin.php?page=gallery';
        </script>";
    }
    exit;
}

// Handler HAPUS
if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = $conn->prepare("SELECT gambar FROM gallery WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $lama = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM gallery WHERE id = ?");
    $stmt->bind_param("i", $id);
    $hapus = $stmt->execute();
    $stmt->close();

    // File dihapus setelah datanya terhapus, dan hanya jika tidak dipakai data lain
    if ($hapus && $lama) {
        hapus_foto_tak_terpakai($conn, $lama['gambar']);
    }

    if ($hapus) {
        echo "<script>
            alert('Hapus data gallery sukses');
            document.location='admin.php?page=gallery';
        </script>";
    } else {
        echo "<script>
            alert('Hapus data gallery gagal');
            document.location='admin.php?page=gallery';
        </script>";
    }
    exit;
}
?>

<div class="container">

    <!-- Baris Tombol Tambah dan Search Box -->
    <div class="row mb-3">
        <div class="col-md-6">
            <button
                type="button"
                class="btn btn-secondary mb-2"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahGallery"
            >
                <i class="bi bi-plus-lg"></i> Tambah Gallery
            </button>
        </div>

        <div class="col-md-6">
            <div class="input-group">
                <input
                    type="text"
                    id="searchGallery"
                    class="form-control"
                    placeholder="Ketikkan minimal 3 karakter untuk pencarian..."
                >
                <span class="input-group-text">
                    <i class="bi bi-search"></i>
                </span>
            </div>
        </div>
    </div>

    <!-- Pesan hasil analisis foto AI -->
    <div id="aiNotice" aria-live="polite"></div>

    <!-- Tabel Gallery -->
    <div class="row">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th class="w-25">Judul &amp; Info</th>
                        <th class="w-25">Alt Text</th>
                        <th class="w-25">Gambar</th>
                        <th class="w-25">Aksi</th>
                    </tr>
                </thead>
                <tbody id="resultGallery">

                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Gallery -->
    <div class="modal fade" id="modalTambahGallery" tabindex="-1"
        aria-labelledby="modalTambahGalleryLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modalTambahGalleryLabel">Tambah Gallery</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form method="post" action="admin.php?page=gallery" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="gallery_judul" class="form-label">Judul Foto</label>
                            <input
                                type="text"
                                class="form-control"
                                id="gallery_judul"
                                name="judul"
                                placeholder="Tuliskan Judul Foto"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="gallery_kategori" class="form-label">Kategori</label>
                            <select class="form-select" id="gallery_kategori" name="kategori">
                                <?php foreach ($allowed_categories as $kat): ?>
                                    <option value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>"<?= $kat === 'Umum' ? ' selected' : '' ?>>
                                        <?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="gallery_alt_text" class="form-label">Alt Text (Opsional / Manual)</label>
                            <textarea
                                class="form-control"
                                id="gallery_alt_text"
                                name="alt_text"
                                rows="2"
                                maxlength="255"
                                placeholder="Deskripsi singkat foto untuk aksesibilitas"
                            ></textarea>
                            <div class="form-text">Jika dikosongkan, Anda dapat mengisinya otomatis menggunakan AI nanti atau manual lewat Edit.</div>
                        </div>

                        <div class="mb-3">
                            <label for="gallery_gambar" class="form-label">Gambar</label>
                            <input
                                type="file"
                                class="form-control"
                                id="gallery_gambar"
                                name="gambar"
                                accept=".jpg,.jpeg,.png,.gif"
                                required
                            >
                            <div class="form-text">Format: JPG, JPEG, PNG, GIF (maks. 2MB).</div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <input type="submit" value="simpan" name="simpan" class="btn btn-primary">
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Akhir Modal Tambah Gallery -->

</div>

<script>
    function loadGallery(keyword = '') {
        $.ajax({
            url: "gallery_search.php",
            type: "POST",
            data: {
                keyword: keyword
            },
            success: function(data) {
                $("#resultGallery").html(data);
            },
            error: function(xhr) {
                tampilkanPesan("danger", xhr.status === 401
                    ? "Sesi login sudah berakhir. Silakan login ulang."
                    : "Daftar gallery gagal dimuat. Periksa koneksi lalu muat ulang halaman.");
            }
        });
    }

    function tampilkanPesan(jenis, pesan) {
        $("<div>", { class: "alert alert-dismissible alert-" + jenis, role: "alert" })
            .text(pesan)
            .append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>')
            .appendTo($("#aiNotice").empty());
    }

    // Tunggu dulu jika modal edit/hapus sedang terbuka agar isian tidak hilang
    function muatUlangGallery() {
        const modalTerbuka = $("#resultGallery .modal.show");
        if (modalTerbuka.length) {
            modalTerbuka.one("hidden.bs.modal", muatUlangGallery);
            return;
        }
        loadGallery($("#searchGallery").val());
    }

    // Analisis foto dengan Gemini Vision
    let analisisBerjalan = false;

    $("#resultGallery").on("click", ".btn-analyze-gallery", function() {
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
            url: "ai_gallery_analyze.php",
            type: "POST",
            dataType: "json",
            timeout: 45000,
            data: {
                gallery_id: tombol.data("id")
            }
        }).done(function(res) {
            if (res.ok) {
                tampilkanPesan("success", res.message);
            } else {
                tampilkanPesan("warning", (res.message || "Analisis foto AI gagal.") + saranManual);
            }
        }).fail(function(xhr) {
            const pesan = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : "Analisis foto gagal karena server tidak memberi jawaban yang benar. Anda tetap dapat mengisi kategori dan alt-text secara manual.";
            tampilkanPesan("warning", pesan + (xhr.status === 401 ? "" : saranManual));
        }).always(function() {
            analisisBerjalan = false;
            tombol.prop("disabled", false).html(isiTombol);
            muatUlangGallery();
        });
    });

    // Muat data awal
    loadGallery();

    // Live search gallery
    $("#searchGallery").on("keyup", function() {
        let keyword = $(this).val();
        if (keyword.length >= 3 || keyword.length === 0) {
            loadGallery(keyword);
        }
    });
</script>
