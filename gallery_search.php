<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit('Unauthorized');
}

require_once "connection.php";

$keyword = trim((string) ($_POST['keyword'] ?? ''));
$allowed_categories = ['Alam', 'Arsitektur', 'Hewan', 'School', 'Umum'];

$sql = "SELECT id, judul, kategori, alt_text, gambar, tanggal, username, ai_status
        FROM gallery
        WHERE judul LIKE ?
           OR kategori LIKE ?
           OR alt_text LIKE ?
           OR username LIKE ?
        ORDER BY tanggal DESC";

$stmt = $conn->prepare($sql);
$search = "%" . $keyword . "%";
$stmt->bind_param("ssss", $search, $search, $search, $search);
$stmt->execute();
$hasil = $stmt->get_result();

$no = 1;

if ($hasil->num_rows === 0) {
    echo '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada data gallery yang cocok.</td></tr>';
}

while ($row = $hasil->fetch_assoc()) {
    $id = (int) $row['id'];
    $judulRaw = (string) ($row['judul'] ?? '');
    $kategoriRaw = (string) ($row['kategori'] ?? 'Umum');
    $altTextRaw = (string) ($row['alt_text'] ?? '');
    $tanggalRaw = (string) ($row['tanggal'] ?? '');
    $usernameRaw = (string) ($row['username'] ?? '');
    $aiStatusRaw = (string) ($row['ai_status'] ?? 'belum');

    $judul = htmlspecialchars($judulRaw, ENT_QUOTES, 'UTF-8');
    $kategori = htmlspecialchars($kategoriRaw, ENT_QUOTES, 'UTF-8');
    $altText = htmlspecialchars($altTextRaw, ENT_QUOTES, 'UTF-8');
    $tanggal = htmlspecialchars($tanggalRaw, ENT_QUOTES, 'UTF-8');
    $username = htmlspecialchars($usernameRaw, ENT_QUOTES, 'UTF-8');

    $gambar = basename((string) ($row['gambar'] ?? ''));
    $gambarEsc = htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8');

    $statusBadgeClass = match ($aiStatusRaw) {
        'sukses' => 'text-bg-success',
        'manual' => 'text-bg-info',
        'gagal' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
    $statusLabel = htmlspecialchars($aiStatusRaw, ENT_QUOTES, 'UTF-8');
?>
<tr>
    <td><?= $no++ ?></td>

    <td>
        <strong><?= $judul ?></strong>
        <br><small class="text-muted">pada: <?= $tanggal ?></small>
        <br><small class="text-muted">oleh: <?= $username ?></small>
        <div class="mt-1 d-flex flex-wrap gap-1">
            <span class="badge text-bg-light border"><?= $kategori ?></span>
            <span class="badge <?= $statusBadgeClass ?>">AI: <?= $statusLabel ?></span>
        </div>
    </td>

    <td>
        <?php if ($altText !== ''): ?>
            <?= nl2br($altText) ?>
        <?php else: ?>
            <span class="text-muted fst-italic">Belum ada alt-text</span>
        <?php endif; ?>
    </td>

    <td>
        <?php if ($gambar !== '' && is_file(__DIR__ . '/img/' . $gambar)): ?>
            <img src="img/<?= $gambarEsc ?>" class="img-fluid rounded" style="max-height: 120px;" alt="<?= $altText !== '' ? $altText : $judul ?>">
        <?php else: ?>
            <span class="text-muted small">File tidak ditemukan</span>
        <?php endif; ?>
    </td>

    <td>
        <div class="d-flex flex-wrap gap-1 align-items-center">
            <!-- Slot tombol Analisis Foto AI (akan dihubungkan oleh frontend ke ai_gallery_analyze.php) -->
            <button type="button"
                    class="badge rounded-pill text-bg-primary border-0 btn-analyze-gallery"
                    data-id="<?= $id ?>"
                    title="Analisis Foto dengan AI">
                <i class="bi bi-stars"></i> Analisis AI
            </button>

            <!-- Tombol Edit -->
            <a href="#" title="edit"
               class="badge rounded-pill text-bg-success"
               data-bs-toggle="modal"
               data-bs-target="#modalEditGallery<?= $id ?>">
                <i class="bi bi-pencil"></i>
            </a>

            <!-- Tombol Hapus -->
            <a href="#" title="delete"
               class="badge rounded-pill text-bg-danger"
               data-bs-toggle="modal"
               data-bs-target="#modalHapusGallery<?= $id ?>">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>

        <!-- Modal Edit Gallery -->
        <div class="modal fade"
             id="modalEditGallery<?= $id ?>"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             tabindex="-1"
             aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5">Edit Gallery</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <form method="post" action="admin.php?page=gallery" enctype="multipart/form-data">
                        <div class="modal-body">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="gambar_lama" value="<?= $gambarEsc ?>">

                            <div class="mb-3">
                                <label class="form-label">Judul Foto</label>
                                <input type="text" class="form-control" name="judul" value="<?= $judul ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="kategori">
                                    <?php foreach ($allowed_categories as $kat): ?>
                                        <option value="<?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>"<?= $kategoriRaw === $kat ? ' selected' : '' ?>>
                                            <?= htmlspecialchars($kat, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Alt Text</label>
                                <textarea class="form-control" name="alt_text" rows="2" maxlength="255"><?= $altText ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Ganti Gambar (Opsional)</label>
                                <input type="file" class="form-control" name="gambar" accept=".jpg,.jpeg,.png,.gif">
                            </div>

                            <?php if ($gambar !== '' && is_file(__DIR__ . '/img/' . $gambar)): ?>
                                <div class="mb-3">
                                    <label class="form-label d-block">Gambar Lama</label>
                                    <img src="img/<?= $gambarEsc ?>" class="img-fluid rounded" style="max-height: 150px;" alt="Gambar Lama">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <input type="submit" value="simpan" name="simpan" class="btn btn-primary">
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Akhir Modal Edit Gallery -->

        <!-- Modal Hapus Gallery -->
        <div class="modal fade"
             id="modalHapusGallery<?= $id ?>"
             data-bs-backdrop="static"
             data-bs-keyboard="false"
             tabindex="-1"
             aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5">Konfirmasi Hapus Gallery</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <form method="post" action="admin.php?page=gallery">
                        <div class="modal-body">
                            <p class="mb-0">Yakin akan menghapus foto "<strong><?= $judul ?></strong>"?</p>
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="gambar" value="<?= $gambarEsc ?>">
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <input type="submit" value="hapus" name="hapus" class="btn btn-danger">
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Akhir Modal Hapus Gallery -->
    </td>
</tr>
<?php
}
$stmt->close();
?>
