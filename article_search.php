<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit('Unauthorized');
}

// memanggil koneksi database
require_once "connection.php";

// mengambil keyword yang dikirim dari AJAX
$keyword = $_POST['keyword'] ?? '';

// query pencarian artikel beserta daftar tag-nya
$sql = "SELECT article.*,
               (SELECT GROUP_CONCAT(tags.nama ORDER BY tags.nama SEPARATOR ', ')
                FROM article_tags
                JOIN tags ON tags.id = article_tags.tag_id
                WHERE article_tags.article_id = article.id) AS daftar_tag
        FROM article
        WHERE judul LIKE ?
        OR isi LIKE ?
        OR tanggal LIKE ?
        OR username LIKE ?
        ORDER BY tanggal DESC";

$stmt = $conn->prepare($sql);

$search = "%" . $keyword . "%";

$stmt->bind_param(
    "ssss",
    $search,
    $search,
    $search,
    $search
);

$stmt->execute();

$hasil = $stmt->get_result();

$no = 1;

// menampilkan data artikel
while ($row = $hasil->fetch_assoc()) {

    // mengambil dan mengamankan data
    $id = (int) $row["id"];
    $judul = htmlspecialchars($row["judul"], ENT_QUOTES, 'UTF-8');
    $isi = htmlspecialchars($row["isi"], ENT_QUOTES, 'UTF-8');
    $tanggal = htmlspecialchars($row["tanggal"], ENT_QUOTES, 'UTF-8');
    $username = htmlspecialchars($row["username"], ENT_QUOTES, 'UTF-8');

    // mengambil nama file gambar
    $gambar = basename($row["gambar"] ?? '');
    $gambarEsc = htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8');

    // hasil analisis AI atau isian manual
    $moodRaw = (string) ($row["mood"] ?? '');
    $mood = htmlspecialchars($moodRaw, ENT_QUOTES, 'UTF-8');
    $suasana = htmlspecialchars((string) ($row["suasana"] ?? ''), ENT_QUOTES, 'UTF-8');
    $ringkasanRaw = (string) ($row["ringkasan"] ?? '');
    $ringkasan = htmlspecialchars($ringkasanRaw, ENT_QUOTES, 'UTF-8');
    $cuplikan = htmlspecialchars(mb_strimwidth($ringkasanRaw, 0, 120, '...', 'UTF-8'), ENT_QUOTES, 'UTF-8');
    $daftarTagRaw = (string) ($row["daftar_tag"] ?? '');
    $daftarTag = htmlspecialchars($daftarTagRaw, ENT_QUOTES, 'UTF-8');
    $aiStatus = htmlspecialchars((string) $row["ai_status"], ENT_QUOTES, 'UTF-8');
    $aiStatusBadge = match ($row["ai_status"]) {
        'sukses' => 'text-bg-success',
        'manual' => 'text-bg-info',
        'gagal'  => 'text-bg-danger',
        default  => 'text-bg-secondary',
    };

    // variabel untuk menampung hasil highlight
    $judul_tampil = $judul;
    $tanggal_tampil = $tanggal;
    $username_tampil = $username;
    $isi_tampil = $isi;

    // jika keyword tidak kosong, lakukan highlight
    if ($keyword != '') {

        $keyword_html = htmlspecialchars(
            $keyword,
            ENT_QUOTES,
            'UTF-8'
        );

        $highlight = '<span class="bg-danger-subtle">'
                    . $keyword_html .
                    '</span>';

        $judul_tampil = str_ireplace(
            $keyword_html,
            $highlight,
            $judul
        );

        $tanggal_tampil = str_ireplace(
            $keyword_html,
            $highlight,
            $tanggal
        );

        $username_tampil = str_ireplace(
            $keyword_html,
            $highlight,
            $username
        );

        $isi_tampil = str_ireplace(
            $keyword_html,
            $highlight,
            $isi
        );
    }
?>

<!-- Baris artikel -->
<tr>

    <td><?= $no++ ?></td>

    <!-- Judul, tanggal, dan username -->
    <td>
        <strong><?= $judul_tampil ?></strong>
        <br>pada : <?= $tanggal_tampil ?>
        <br>oleh : <?= $username_tampil ?>

        <div class="d-flex flex-wrap gap-1 mt-2">
            <span class="badge <?= $aiStatusBadge ?>">AI: <?= $aiStatus ?></span>
            <?php if ($mood !== ''): ?>
                <span class="badge text-bg-light border">Mood: <?= $mood ?></span>
            <?php endif; ?>
            <?php if ($suasana !== ''): ?>
                <span class="badge text-bg-light border">Suasana: <?= $suasana ?></span>
            <?php endif; ?>
        </div>

        <?php if ($daftarTag !== ''): ?>
            <small class="d-block mt-1">Tag: <?= $daftarTag ?></small>
        <?php endif; ?>

        <?php if ($cuplikan !== ''): ?>
            <small class="d-block mt-1 text-muted">TL;DR: <?= $cuplikan ?></small>
        <?php endif; ?>
    </td>

    <!-- Isi artikel -->
    <td><?= nl2br($isi_tampil) ?></td>

    <!-- Gambar artikel -->
    <td>
        <?php
        if ($gambar != '') {
            if (file_exists(__DIR__ . '/img/' . $gambar)) {
                echo '<img src="img/' . $gambarEsc . '" class="img-fluid" alt="Gambar Artikel">';
            }
        }
        ?>
    </td>

    <!-- Kolom aksi -->
    <td>

        <!-- Tombol Analisis AI -->
        <button type="button"
                class="badge rounded-pill text-bg-primary border-0 btn-analyze-article"
                data-id="<?= $id ?>"
                title="Analisis artikel dengan AI">
            <i class="bi bi-stars"></i> Analisis AI
        </button>

        <!-- Tombol Edit -->
        <a href="#" title="edit"
           class="badge rounded-pill text-bg-success"
           data-bs-toggle="modal"
           data-bs-target="#modalEdit<?= $id ?>">
            <i class="bi bi-pencil"></i>
        </a>

        <!-- Tombol Hapus -->
        <a href="#" title="delete"
           class="badge rounded-pill text-bg-danger"
           data-bs-toggle="modal"
           data-bs-target="#modalHapus<?= $id ?>">
            <i class="bi bi-x-circle"></i>
        </a>

        <!-- Modal Edit -->
        <div class="modal fade"
             id="modalEdit<?= $id ?>"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             tabindex="-1"
             aria-hidden="true">

            <div class="modal-dialog">
                <div class="modal-content">

                    <div class="modal-header">
                        <h1 class="modal-title fs-5">
                            Edit Article
                        </h1>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close">
                        </button>
                    </div>

                    <form method="post"
                          action="admin.php?page=article"
                          enctype="multipart/form-data">

                        <div class="modal-body">

                            <!-- Input ID -->
                            <div class="mb-3">
                                <label class="form-label">
                                    Judul
                                </label>

                                <input type="hidden"
                                       name="id"
                                       value="<?= $id ?>">

                                <input type="text"
                                       class="form-control"
                                       name="judul"
                                       placeholder="Tuliskan Judul Artikel"
                                       value="<?= $judul ?>"
                                       required>
                            </div>

                            <!-- Input Isi -->
                            <div class="mb-3">
                                <label class="form-label">
                                    Isi
                                </label>

                                <textarea
                                    class="form-control"
                                    placeholder="Tuliskan Isi Artikel"
                                    name="isi"
                                    required><?= $isi ?></textarea>
                            </div>

                            <!-- Input Gambar Baru -->
                            <div class="mb-3">
                                <label class="form-label">
                                    Ganti Gambar
                                </label>

                                <input type="file"
                                       class="form-control"
                                       name="gambar"
                                       accept=".jpg,.jpeg,.png,.gif">
                            </div>

                            <!-- Gambar Lama -->
                            <div class="mb-3">
                                <label class="form-label">
                                    Gambar Lama
                                </label>

                                <?php
                                if ($gambar != '') {
                                    if (file_exists(__DIR__ . '/img/' . $gambar)) {
                                        echo '<br><img src="img/' . $gambarEsc . '" class="img-fluid" alt="Gambar Lama">';
                                    }
                                }
                                ?>

                                <input type="hidden"
                                       name="gambar_lama"
                                       value="<?= $gambarEsc ?>">
                            </div>

                            <!-- Jalur manual / edit hasil AI -->
                            <fieldset class="border-top pt-3">
                                <legend class="fs-6 fw-semibold">Jalur Manual / Edit Hasil AI</legend>

                                <div class="mb-3">
                                    <label class="form-label" for="tags<?= $id ?>">Tag</label>
                                    <input type="text"
                                           class="form-control"
                                           id="tags<?= $id ?>"
                                           name="tags_manual"
                                           placeholder="alam, pagi, foto"
                                           value="<?= $daftarTag ?>">
                                    <div class="form-text">Pisahkan dengan koma, maksimal 5 tag.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="mood<?= $id ?>">Mood</label>
                                    <select class="form-select" id="mood<?= $id ?>" name="mood">
                                        <option value="">Belum diisi</option>
                                        <?php foreach (['positif', 'netral', 'negatif'] as $pilihan): ?>
                                            <option value="<?= $pilihan ?>"<?= $moodRaw === $pilihan ? ' selected' : '' ?>><?= ucfirst($pilihan) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="suasana<?= $id ?>">Suasana</label>
                                    <input type="text"
                                           class="form-control"
                                           id="suasana<?= $id ?>"
                                           name="suasana"
                                           maxlength="30"
                                           placeholder="tenang"
                                           value="<?= $suasana ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="ringkasan<?= $id ?>">Ringkasan (TL;DR)</label>
                                    <textarea class="form-control"
                                              id="ringkasan<?= $id ?>"
                                              name="ringkasan"
                                              rows="3"
                                              maxlength="400"><?= $ringkasan ?></textarea>
                                </div>
                            </fieldset>

                        </div>

                        <!-- Footer Modal Edit -->
                        <div class="modal-footer">

                            <button type="button"
                                    class="btn btn-secondary"
                                    data-bs-dismiss="modal">
                                Close
                            </button>

                            <input type="submit"
                                   value="simpan"
                                   name="simpan"
                                   class="btn btn-primary">

                        </div>

                    </form>

                </div>
            </div>

        </div>
        <!-- Akhir Modal Edit -->


        <!-- Modal Hapus -->
        <div class="modal fade"
             id="modalHapus<?= $id ?>"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             tabindex="-1"
             aria-hidden="true">

            <div class="modal-dialog">
                <div class="modal-content">

                    <div class="modal-header">
                        <h1 class="modal-title fs-5">
                            Konfirmasi Hapus Article
                        </h1>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close">
                        </button>
                    </div>

                    <form method="post"
                          action="admin.php?page=article"
                          enctype="multipart/form-data">

                        <div class="modal-body">

                            <div class="mb-3">

                                <label class="form-label">
                                    Yakin akan menghapus artikel
                                    "<strong><?= $judul ?></strong>"?
                                </label>

                                <input type="hidden"
                                       name="id"
                                       value="<?= $id ?>">

                                <input type="hidden"
                                       name="gambar"
                                       value="<?= $gambarEsc ?>">

                            </div>

                        </div>

                        <!-- Footer Modal Hapus -->
                        <div class="modal-footer">

                            <button type="button"
                                    class="btn btn-secondary"
                                    data-bs-dismiss="modal">
                                batal
                            </button>

                            <input type="submit"
                                   value="hapus"
                                   name="hapus"
                                   class="btn btn-primary">

                        </div>

                    </form>

                </div>
            </div>

        </div>
        <!-- Akhir Modal Hapus -->

    </td>

</tr>

<?php
}

// menutup statement
$stmt->close();
?>
