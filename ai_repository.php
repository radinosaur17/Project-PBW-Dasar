<?php
/**
 * Layer Repository Database untuk Hasil & Log AI (Dino'sJEPRET)
 *
 * Seluruh operasi database wajib menggunakan MySQLi prepared statements.
 */

/**
 * Mencatat hasil pemanggilan AI (sukses maupun gagal) ke tabel `ai_logs`.
 */
function logAiResult(
    mysqli $conn,
    string $targetType,
    ?int $targetId,
    string $status,
    string $raw,
    string $errorMsg = ''
): void {
    $allowedTypes = ['article', 'gallery', 'refleksi'];
    if (!in_array($targetType, $allowedTypes, true)) {
        $targetType = 'article';
    }

    $status = $status === 'sukses' ? 'sukses' : 'gagal';

    // Batasi panjang response_raw agar ukuran database tetap rapi
    $rawTrimmed = function_exists('mb_substr')
        ? mb_substr($raw, 0, 5000, 'UTF-8')
        : substr($raw, 0, 5000);

    $errorTrimmed = function_exists('mb_substr')
        ? mb_substr($errorMsg, 0, 1000, 'UTF-8')
        : substr($errorMsg, 0, 1000);

    $provider = 'gemini';

    $stmt = $conn->prepare(
        "INSERT INTO ai_logs (target_type, target_id, provider, status, response_raw, error_message, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())"
    );
    if (!$stmt) {
        return;
    }

    $stmt->bind_param("sissss", $targetType, $targetId, $provider, $status, $rawTrimmed, $errorTrimmed);
    $stmt->execute();
    $stmt->close();
}

/**
 * Validasi ketat respons JSON AI untuk artikel.
 *
 * @param array<string, mixed> $data
 * @return array{valid: bool, data: array<string, mixed>, error: string}
 */
function validateArticleAiPayload(array $data): array {
    $allowedMoods = ['positif', 'netral', 'negatif'];

    // Validasi mood
    $mood = strtolower(trim((string) ($data['mood'] ?? '')));
    if (!in_array($mood, $allowedMoods, true)) {
        return [
            'valid' => false,
            'data'  => [],
            'error' => 'Field mood tidak valid (harus positif, netral, atau negatif).',
        ];
    }

    // Validasi suasana (1 kata lowercase, maks 30 karakter)
    $suasanaRaw = trim((string) ($data['suasana'] ?? ''));
    $suasanaClean = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $suasanaRaw) ?? '';
    $suasanaParts = preg_split('/\s+/', trim($suasanaClean)) ?: [];
    $suasanaWord = strtolower((string) ($suasanaParts[0] ?? ''));
    $suasana = function_exists('mb_substr')
        ? mb_substr($suasanaWord, 0, 30, 'UTF-8')
        : substr($suasanaWord, 0, 30);

    if ($suasana === '') {
        return [
            'valid' => false,
            'data'  => [],
            'error' => 'Field suasana kosong atau tidak valid.',
        ];
    }

    // Validasi tags (3-5 tag pendek lowercase, minimal 1 valid)
    $rawTags = $data['tags'] ?? null;
    if (!is_array($rawTags)) {
        return [
            'valid' => false,
            'data'  => [],
            'error' => 'Field tags harus berupa array.',
        ];
    }

    $cleanTags = [];
    foreach ($rawTags as $tag) {
        if (!is_string($tag)) {
            continue;
        }
        $t = strtolower(trim($tag));
        $t = preg_replace('/^#+/', '', $t) ?? $t;
        $t = preg_replace('/\s+/', ' ', $t) ?? $t;
        $t = function_exists('mb_substr')
            ? mb_substr($t, 0, 50, 'UTF-8')
            : substr($t, 0, 50);

        if ($t !== '' && !in_array($t, $cleanTags, true)) {
            $cleanTags[] = $t;
        }
        if (count($cleanTags) >= 5) {
            break;
        }
    }

    if (count($cleanTags) === 0) {
        return [
            'valid' => false,
            'data'  => [],
            'error' => 'Tidak ada tag valid yang dihasilkan AI.',
        ];
    }

    // Validasi ringkasan (TL;DR 1-2 kalimat, maks 400 karakter)
    $ringkasanRaw = trim((string) ($data['ringkasan'] ?? ''));
    $ringkasan = function_exists('mb_substr')
        ? mb_substr($ringkasanRaw, 0, 400, 'UTF-8')
        : substr($ringkasanRaw, 0, 400);

    return [
        'valid' => true,
        'data'  => [
            'tags'      => $cleanTags,
            'mood'      => $mood,
            'suasana'   => $suasana,
            'ringkasan' => $ringkasan,
        ],
        'error' => '',
    ];
}

/**
 * Menyimpan hasil analisis AI artikel ke tabel `article`, `tags`, dan `article_tags`
 * di dalam satu transaksi database.
 *
 * @param array{tags: array<int, string>, mood: string, suasana: string, ringkasan: string} $cleanData
 */
function saveArticleAiResult(
    mysqli $conn,
    int $articleId,
    array $cleanData,
    string $aiStatus = 'sukses'
): bool {
    $allowedStatuses = ['belum', 'sukses', 'gagal', 'manual'];
    if (!in_array($aiStatus, $allowedStatuses, true)) {
        $aiStatus = 'sukses';
    }

    $conn->begin_transaction();

    try {
        $stmtUpdate = $conn->prepare(
            "UPDATE article
             SET mood = ?, suasana = ?, ringkasan = ?, ai_status = ?
             WHERE id = ?"
        );
        if (!$stmtUpdate) {
            throw new RuntimeException('Gagal menyiapkan query update artikel.');
        }
        $stmtUpdate->bind_param(
            "ssssi",
            $cleanData['mood'],
            $cleanData['suasana'],
            $cleanData['ringkasan'],
            $aiStatus,
            $articleId
        );
        if (!$stmtUpdate->execute()) {
            $stmtUpdate->close();
            throw new RuntimeException('Gagal memperbarui data artikel.');
        }
        $stmtUpdate->close();

        // Hapus relasi tag lama artikel ini
        $stmtDel = $conn->prepare("DELETE FROM article_tags WHERE article_id = ?");
        if (!$stmtDel) {
            throw new RuntimeException('Gagal menyiapkan query hapus relasi tag.');
        }
        $stmtDel->bind_param("i", $articleId);
        if (!$stmtDel->execute()) {
            $stmtDel->close();
            throw new RuntimeException('Gagal menghapus relasi tag lama.');
        }
        $stmtDel->close();

        // Masukkan tag baru & relasi
        $stmtInsertTag = $conn->prepare("INSERT IGNORE INTO tags (nama) VALUES (?)");
        $stmtSelectTag = $conn->prepare("SELECT id FROM tags WHERE nama = ? LIMIT 1");
        $stmtLinkTag   = $conn->prepare("INSERT IGNORE INTO article_tags (article_id, tag_id) VALUES (?, ?)");

        if (!$stmtInsertTag || !$stmtSelectTag || !$stmtLinkTag) {
            throw new RuntimeException('Gagal menyiapkan query tag.');
        }

        foreach ($cleanData['tags'] as $tagName) {
            $stmtInsertTag->bind_param("s", $tagName);
            $stmtInsertTag->execute();

            $stmtSelectTag->bind_param("s", $tagName);
            $stmtSelectTag->execute();
            $resTag = $stmtSelectTag->get_result();
            $tagRow = $resTag ? $resTag->fetch_assoc() : null;

            if ($tagRow && isset($tagRow['id'])) {
                $tagId = (int) $tagRow['id'];
                $stmtLinkTag->bind_param("ii", $articleId, $tagId);
                $stmtLinkTag->execute();
            }
        }

        $stmtInsertTag->close();
        $stmtSelectTag->close();
        $stmtLinkTag->close();

        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        return false;
    }
}

/**
 * Menandai analisis AI artikel sebagai gagal tanpa menimpa mood/suasana/tags manual yang sudah ada.
 */
function markArticleAiFailed(mysqli $conn, int $articleId, string $raw, string $errorMsg): void {
    $stmt = $conn->prepare("UPDATE article SET ai_status = 'gagal' WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $articleId);
        $stmt->execute();
        $stmt->close();
    }

    logAiResult($conn, 'article', $articleId, 'gagal', $raw, $errorMsg);
}

/**
 * Validasi respons JSON Gemini Vision untuk item gallery.
 *
 * @param array<string, mixed> $data
 * @return array{valid: bool, data: array<string, mixed>, error: string}
 */
function validateGalleryAiPayload(array $data): array {
    $allowedCategories = ['Alam', 'Arsitektur', 'Hewan', 'School', 'Umum'];

    $kategoriRaw = trim((string) ($data['kategori'] ?? ''));
    $kategori = 'Umum';
    foreach ($allowedCategories as $allowed) {
        if (strcasecmp($kategoriRaw, $allowed) === 0) {
            $kategori = $allowed;
            break;
        }
    }

    $altTextRaw = trim((string) ($data['alt_text'] ?? ''));
    $altText = function_exists('mb_substr')
        ? mb_substr($altTextRaw, 0, 255, 'UTF-8')
        : substr($altTextRaw, 0, 255);

    if ($altText === '') {
        return [
            'valid' => false,
            'data'  => [],
            'error' => 'Field alt_text kosong atau tidak valid.',
        ];
    }

    $layakTampil = isset($data['layak_tampil']) ? (bool) $data['layak_tampil'] : true;
    $catatanModerasi = trim((string) ($data['catatan_moderasi'] ?? 'aman'));

    return [
        'valid' => true,
        'data'  => [
            'kategori'         => $kategori,
            'alt_text'         => $altText,
            'layak_tampil'     => $layakTampil,
            'catatan_moderasi' => $catatanModerasi,
        ],
        'error' => '',
    ];
}

/**
 * Menyimpan hasil analisis Gemini Vision ke tabel `gallery`.
 *
 * @param array{kategori: string, alt_text: string} $cleanData
 */
function saveGalleryAiResult(mysqli $conn, int $galleryId, array $cleanData): bool {
    $stmt = $conn->prepare(
        "UPDATE gallery
         SET kategori = ?, alt_text = ?, ai_status = 'sukses'
         WHERE id = ?"
    );
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ssi", $cleanData['kategori'], $cleanData['alt_text'], $galleryId);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

/**
 * Menandai analisis AI gallery sebagai gagal tanpa menghapus alt_text/kategori yang sudah ada.
 */
function markGalleryAiFailed(mysqli $conn, int $galleryId, string $raw, string $errorMsg): void {
    $stmt = $conn->prepare("UPDATE gallery SET ai_status = 'gagal' WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $galleryId);
        $stmt->execute();
        $stmt->close();
    }

    logAiResult($conn, 'gallery', $galleryId, 'gagal', $raw, $errorMsg);
}

/**
 * Menyimpan atau memperbarui refleksi bulanan AI di tabel `monthly_reflections`.
 */
function saveMonthlyReflection(mysqli $conn, string $bulan, string $ringkasan): bool {
    $stmt = $conn->prepare(
        "INSERT INTO monthly_reflections (bulan, ringkasan, updated_at)
         VALUES (?, ?, NOW())
         ON DUPLICATE KEY UPDATE ringkasan = VALUES(ringkasan), updated_at = NOW()"
    );
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ss", $bulan, $ringkasan);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}
