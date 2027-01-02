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

// Bulan awal untuk refleksi: bulan terbaru yang punya artikel
$bulan_refleksi = date('Y-m');
$resBulan = $conn->query("SELECT DATE_FORMAT(MAX(tanggal), '%Y-%m') AS bulan FROM article");
if ($resBulan && ($rowB = $resBulan->fetch_assoc()) && $rowB['bulan'] !== null) {
    $bulan_refleksi = (string) $rowB['bulan'];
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

<!-- Card Refleksi Bulanan AI -->
<div class="card border border-danger shadow mt-4">
    <div class="card-body p-4">
        <h5 class="card-title">
            <i class="bi bi-journal-text"></i> Refleksi Bulanan AI
        </h5>
        <p class="text-muted mb-3">
            AI merangkum semua jurnal pada bulan terpilih menjadi satu paragraf, lalu menampilkannya di halaman publik.
        </p>

        <form id="formRefleksi" class="row g-2 align-items-end">
            <div class="col-auto">
                <label for="bulanRefleksi" class="form-label">Bulan</label>
                <input
                    type="month"
                    class="form-control"
                    id="bulanRefleksi"
                    name="bulan"
                    value="<?= htmlspecialchars($bulan_refleksi, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="YYYY-MM"
                    pattern="\d{4}-\d{2}"
                    required
                >
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-danger" id="btnRefleksi">
                    <i class="bi bi-stars"></i> Generate Refleksi AI
                </button>
            </div>
        </form>

        <div id="hasilRefleksi" class="mt-3" aria-live="polite"></div>
    </div>
</div>

<script>
    $("#formRefleksi").on("submit", function(event) {
        event.preventDefault();

        const tombol = $("#btnRefleksi");
        const isiTombol = tombol.html();
        const hasil = $("#hasilRefleksi").empty();

        function tampilkanHasil(jenis, pesan) {
            $("<div>", { class: "alert mb-0 alert-" + jenis }).text(pesan).appendTo(hasil);
        }

        tombol.prop("disabled", true).html(
            '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Membuat refleksi...'
        );

        $.ajax({
            url: "ai_reflection.php",
            type: "POST",
            dataType: "json",
            timeout: 45000,
            data: {
                bulan: $("#bulanRefleksi").val()
            }
        }).done(function(res) {
            if (res.ok) {
                tampilkanHasil("success", res.refleksi);
            } else {
                tampilkanHasil("warning", res.message || "Refleksi gagal dibuat.");
            }
        }).fail(function(xhr) {
            tampilkanHasil("warning", xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : "Refleksi gagal dibuat karena server tidak memberi jawaban yang benar. Coba lagi nanti.");
        }).always(function() {
            tombol.prop("disabled", false).html(isiTombol);
        });
    });
</script>
