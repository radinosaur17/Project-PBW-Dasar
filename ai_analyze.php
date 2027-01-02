<?php
/**
 * Endpoint AJAX Analisis Artikel (Smart Journal + Bonus TL;DR)
 * Method: POST (article_id)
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

$articleId = isset($_POST['article_id']) ? (int) $_POST['article_id'] : 0;
if ($articleId <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Parameter article_id tidak valid.',
    ]);
    exit;
}

// Ambil artikel dari database
$stmt = $conn->prepare("SELECT id, judul, isi FROM article WHERE id = ? LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gagal menyiapkan query artikel.',
    ]);
    exit;
}

$stmt->bind_param("i", $articleId);
$stmt->execute();
$result = $stmt->get_result();
$article = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$article) {
    http_response_code(404);
    echo json_encode([
        'ok'      => false,
        'message' => 'Artikel tidak ditemukan.',
    ]);
    exit;
}

$judul = (string) $article['judul'];
$isi   = (string) $article['isi'];

$prompt = <<<PROMPT
Kamu adalah asisten analisis jurnal harian untuk aplikasi Dino'sJEPRET.
Analisis judul dan isi artikel jurnal berikut dalam Bahasa Indonesia, lalu kembalikan JSON persis sesuai skema:
- "tags": array berisi 3 sampai 5 kata/frasa pendek lowercase yang menggambarkan topik utama foto/jurnal.
- "mood": salah satu dari "positif", "netral", atau "negatif".
- "suasana": tepat 1 kata lowercase (contoh: "tenang", "senang", "rindu", "cerah", "damai").
- "ringkasan": ringkasan singkat TL;DR 1-2 kalimat dalam Bahasa Indonesia (maksimal 350 karakter).

Judul: {$judul}
Isi: {$isi}
PROMPT;

$schema = [
    'type'       => 'OBJECT',
    'properties' => [
        'tags' => [
            'type'  => 'ARRAY',
            'items' => ['type' => 'STRING'],
        ],
        'mood' => [
            'type' => 'STRING',
            'enum' => ['positif', 'netral', 'negatif'],
        ],
        'suasana' => [
            'type' => 'STRING',
        ],
        'ringkasan' => [
            'type' => 'STRING',
        ],
    ],
    'required' => ['tags', 'mood', 'suasana', 'ringkasan'],
];

$aiRes = callGeminiText($prompt, $schema, 20);

if (!$aiRes['ok'] || !is_array($aiRes['data'])) {
    $errorMsg = $aiRes['error'] !== '' ? $aiRes['error'] : 'Gagal mendapatkan hasil dari Gemini API.';
    markArticleAiFailed($conn, $articleId, $aiRes['raw'], $errorMsg);

    echo json_encode([
        'ok'              => false,
        'ai_status'       => 'gagal',
        'message'         => 'Analisis AI gagal: ' . $errorMsg . '. Anda tetap dapat mengisi tag dan mood secara manual.',
        'fallback_manual' => true,
    ]);
    exit;
}

$validation = validateArticleAiPayload($aiRes['data']);
if (!$validation['valid']) {
    markArticleAiFailed($conn, $articleId, $aiRes['raw'], $validation['error']);

    echo json_encode([
        'ok'              => false,
        'ai_status'       => 'gagal',
        'message'         => 'Analisis AI gagal: ' . $validation['error'] . '. Anda tetap dapat mengisi tag dan mood secara manual.',
        'fallback_manual' => true,
    ]);
    exit;
}

$cleanData = $validation['data'];
$saved = saveArticleAiResult($conn, $articleId, $cleanData, 'sukses');

if (!$saved) {
    logAiResult($conn, 'article', $articleId, 'gagal', $aiRes['raw'], 'Gagal menyimpan hasil AI ke database.');

    echo json_encode([
        'ok'              => false,
        'ai_status'       => 'gagal',
        'message'         => 'Gagal menyimpan hasil analisis AI ke database. Anda tetap dapat mengisi tag dan mood secara manual.',
        'fallback_manual' => true,
    ]);
    exit;
}

logAiResult($conn, 'article', $articleId, 'sukses', $aiRes['raw']);

echo json_encode([
    'ok'        => true,
    'ai_status' => 'sukses',
    'data'      => $cleanData,
    'message'   => 'Analisis AI berhasil disimpan',
]);
