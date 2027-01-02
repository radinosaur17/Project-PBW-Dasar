<?php
// Hitung jumlah artikel
$jumlah_article = 0;
$resArticle = $conn->query("SELECT COUNT(*) AS total FROM article");
if ($resArticle && ($rowA = $resArticle->fetch_assoc())) {
    $jumlah_article = (int) $rowA['total'];
}

// Hitung jumlah gallery secara dinamis
$jumlah_gallery = 0;
$resGallery = $conn->query("SELECT COUNT(*) AS total FROM gallery");
if ($resGallery && ($rowG = $resGallery->fetch_assoc())) {
    $jumlah_gallery = (int) $rowG['total'];
}

// Ringkasan status AI artikel
$ai_counts = [
    'sukses' => 0,
    'manual' => 0,
    'gagal'  => 0,
    'belum'  => 0,
];
$resAiStatus = $conn->query("SELECT ai_status, COUNT(*) AS total FROM article GROUP BY ai_status");
if ($resAiStatus) {
    while ($rowS = $resAiStatus->fetch_assoc()) {
        $st = (string) ($rowS['ai_status'] ?? '');
        if (array_key_exists($st, $ai_counts)) {
            $ai_counts[$st] = (int) $rowS['total'];
        }
    }
}
?>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 justify-content-center pt-4">

    <!-- Card Article -->
    <div class="col">
        <div class="card border border-danger mb-3 shadow h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div class="p-2">
                    <h5 class="card-title mb-1">
                        <i class="bi bi-newspaper"></i> Article
                    </h5>
                    <a href="admin.php?page=article" class="small text-decoration-none text-danger">Kelola artikel &rarr;</a>
                </div>
                <div class="p-2">
                    <span class="badge rounded-pill text-bg-danger fs-2">
                        <?= $jumlah_article ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Gallery -->
    <div class="col">
        <div class="card border border-danger mb-3 shadow h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div class="p-2">
                    <h5 class="card-title mb-1">
                        <i class="bi bi-camera"></i> Gallery
                    </h5>
                    <a href="admin.php?page=gallery" class="small text-decoration-none text-danger">Kelola galeri &rarr;</a>
                </div>
                <div class="p-2">
                    <span class="badge rounded-pill text-bg-danger fs-2">
                        <?= $jumlah_gallery ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Status AI Sukses -->
    <div class="col">
        <div class="card border border-success mb-3 shadow h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div class="p-2">
                    <h5 class="card-title mb-1">
                        <i class="bi bi-stars text-success"></i> AI Sukses
                    </h5>
                    <small class="text-muted">Artikel teranalisis AI</small>
                </div>
                <div class="p-2">
                    <span class="badge rounded-pill text-bg-success fs-2">
                        <?= $ai_counts['sukses'] ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Status AI Manual / Belum / Gagal -->
    <div class="col">
        <div class="card border border-warning mb-3 shadow h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">
                    <i class="bi bi-sliders text-warning"></i> Status Lainnya
                </h5>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge text-bg-info">Manual: <?= $ai_counts['manual'] ?></span>
                    <span class="badge text-bg-secondary">Belum: <?= $ai_counts['belum'] ?></span>
                    <span class="badge text-bg-danger">Gagal: <?= $ai_counts['gagal'] ?></span>
                </div>
            </div>
        </div>
    </div>

</div>
