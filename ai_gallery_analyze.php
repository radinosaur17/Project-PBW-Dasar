<?php
/**
 * Endpoint AJAX Analisis Foto Gallery (Bonus Multimodal — Gemini Vision)
 * Method: POST (gallery_id)
 * Response: JSON
 */

header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode([
        'ok'      => false,
        'message' => 'Unauthorized. Silakan login terlebih dahulu.',
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok'      => false,
        'message' => 'Method tidak diizinkan. Gunakan POST.',
    ]);
    exit;
}

require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/ai_helper.php';
require_once __DIR__ . '/ai_repository.php';

$galleryId = isset($_POST['gallery_id']) ? (int) $_POST['gallery_id'] : 0;
if ($galleryId <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Parameter gallery_id tidak valid.',
    ]);
    exit;
}

// Ambil baris gallery dari database
$stmt = $conn->prepare("SELECT id, judul, gambar FROM gallery WHERE id = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gagal menyiapkan query gallery.',
    ]);
    exit;
}

$stmt->bind_param("i", $galleryId);
$stmt->execute();
$result = $stmt->get_result();
$item = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$item) {
    http_response_code(404);
    echo json_encode([
        'ok'      => false,
        'message' => 'Data gallery tidak ditemukan.',
    ]);
    exit;
}

$safeFileName = basename((string) ($item['gambar'] ?? ''));
$imagePath = __DIR__ . '/img/' . $safeFileName;

if ($safeFileName === '' || !is_file($imagePath)) {
    $errMsg = 'File gambar gallery tidak ditemukan di folder img/.';
    markGalleryAiFailed($conn, $galleryId, '', $errMsg);

    echo json_encode([
        'ok'              => false,
        'ai_status'       => 'gagal',
        'message'         => $errMsg . ' Anda tetap dapat mengisi kategori dan alt-text secara manual.',
        'fallback_manual' => true,
    ]);
    exit;
}

$judul = (string) $item['judul'];

$prompt = <<<PROMPT
Analisis foto galeri berikut (judul foto: "{$judul}") untuk aplikasi portofolio fotografi Dino'sJEPRET.
Kembalikan JSON persis sesuai skema:
- "kategori": pilih tepat satu dari ["Alam", "Arsitektur", "Hewan", "School", "Umum"].
- "alt_text": deskripsi singkat foto dalam 1 kalimat Bahasa Indonesia untuk aksesibilitas (maksimal 160 karakter).
- "layak_tampil": boolean (true jika foto aman/wajar untuk portofolio publik).
- "catatan_moderasi": string singkat (contoh: "aman").
PROMPT;

$schema = [
    'type'       => 'OBJECT',
    'properties' => [
        'kategori' => [
            'type' => 'STRING',
            'enum' => ['Alam', 'Arsitektur', 'Hewan', 'School', 'Umum'],
        ],
        'alt_text' => [
            'type' => 'STRING',
        ],
        'layak_tampil' => [
            'type' => 'BOOLEAN',
        ],
        'catatan_moderasi' => [
            'type' => 'STRING',
        ],
    ],
    'required' => ['kategori', 'alt_text', 'layak_tampil', 'catatan_moderasi'],
];

$aiRes = callGeminiVision($prompt, $imagePath, 25, $schema);

if (!$aiRes['ok'] || !is_array($aiRes['data'])) {
    $errorMsg = $aiRes['error'] !== '' ? $aiRes['error'] : 'Gagal menganalisis gambar dengan Gemini Vision.';
    markGalleryAiFailed($conn, $galleryId, $aiRes['raw'], $errorMsg);

    echo json_encode([
        'ok'              => false,
        'ai_status'       => 'gagal',
        'message'         => 'Analisis foto AI gagal: ' . $errorMsg . '. Anda tetap dapat mengisi kategori dan alt-text secara manual.',
        'fallback_manual' => true,
    ]);
    exit;
}

$validation = validateGalleryAiPayload($aiRes['data']);
if (!$validation['valid']) {
    markGalleryAiFailed($conn, $galleryId, $aiRes['raw'], $validation['error']);

    echo json_encode([
        'ok'              => false,
        'ai_status'       => 'gagal',
        'message'         => 'Analisis foto AI gagal: ' . $validation['error'] . '. Anda tetap dapat mengisi kategori dan alt-text secara manual.',
        'fallback_manual' => true,
    ]);
    exit;
}

$cleanData = $validation['data'];
$saved = saveGalleryAiResult($conn, $galleryId, $cleanData);

if (!$saved) {
    logAiResult($conn, 'gallery', $galleryId, 'gagal', $aiRes['raw'], 'Gagal menyimpan hasil AI gallery ke database.');

    echo json_encode([
        'ok'              => false,
        'ai_status'       => 'gagal',
        'message'         => 'Gagal menyimpan hasil analisis foto ke database. Silakan isi kategori dan alt-text secara manual.',
        'fallback_manual' => true,
    ]);
    exit;
}

logAiResult($conn, 'gallery', $galleryId, 'sukses', $aiRes['raw']);

echo json_encode([
    'ok'        => true,
    'ai_status' => 'sukses',
    'data'      => $cleanData,
    'message'   => 'Analisis foto AI berhasil disimpan',
]);
