<?php
/**
 * Endpoint AJAX Refleksi Bulanan AI (Bonus Pengayaan)
 * Method: POST (bulan format YYYY-MM)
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

$bulan = trim((string) ($_POST['bulan'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Format bulan tidak valid. Gunakan format YYYY-MM (contoh: 2025-01).',
    ]);
    exit;
}

// Ambil seluruh artikel pada bulan yang dipilih
$stmt = $conn->prepare(
    "SELECT id, judul, isi, mood, suasana, ringkasan, tanggal
     FROM article
     WHERE DATE_FORMAT(tanggal, '%Y-%m') = ?
     ORDER BY tanggal ASC"
);
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gagal menyiapkan query artikel bulanan.',
    ]);
    exit;
}

$stmt->bind_param("s", $bulan);
$stmt->execute();
$result = $stmt->get_result();

$entries = [];
while ($row = $result->fetch_assoc()) {
    $snippet = trim((string) ($row['ringkasan'] ?? ''));
    if ($snippet === '') {
        $isiText = trim((string) ($row['isi'] ?? ''));
        $snippet = function_exists('mb_substr')
            ? mb_substr($isiText, 0, 200, 'UTF-8')
            : substr($isiText, 0, 200);
    }

    $moodText = (string) ($row['mood'] ?? 'belum dianalisis');
    $suasanaText = (string) ($row['suasana'] ?? '-');

    $entries[] = sprintf(
        "- [%s] %s | Mood: %s | Suasana: %s | Catatan: %s",
        (string) $row['tanggal'],
        (string) $row['judul'],
        $moodText,
        $suasanaText,
        $snippet
    );
}
$stmt->close();

if (count($entries) === 0) {
    echo json_encode([
        'ok'      => false,
        'message' => "Belum ada jurnal pada bulan {$bulan}.",
    ]);
    exit;
}

$daftarJurnal = implode("\n", $entries);

$prompt = <<<PROMPT
Kamu adalah penulis refleksi jurnal harian untuk aplikasi Dino'sJEPRET.
Berdasarkan daftar jurnal bulan {$bulan} berikut, buat tepat 1 paragraf refleksi bulanan dalam Bahasa Indonesia yang hangat, natural, dan objektif (3-5 kalimat).
Kembalikan JSON persis sesuai skema:
{"refleksi": "..."}

Daftar jurnal bulan {$bulan}:
{$daftarJurnal}
PROMPT;

$schema = [
    'type'       => 'OBJECT',
    'properties' => [
        'refleksi' => [
            'type' => 'STRING',
        ],
    ],
    'required' => ['refleksi'],
];

$aiRes = callGeminiText($prompt, $schema, 25);

if (!$aiRes['ok'] || !is_array($aiRes['data'])) {
    $errorMsg = $aiRes['error'] !== '' ? $aiRes['error'] : 'Gagal membuat refleksi bulanan.';
    logAiResult($conn, 'refleksi', null, 'gagal', $aiRes['raw'], $errorMsg);

    echo json_encode([
        'ok'      => false,
        'message' => 'Generate refleksi bulanan gagal: ' . $errorMsg,
    ]);
    exit;
}

$refleksi = trim((string) ($aiRes['data']['refleksi'] ?? ''));
if ($refleksi === '') {
    $errMsg = 'Output refleksi dari AI kosong.';
    logAiResult($conn, 'refleksi', null, 'gagal', $aiRes['raw'], $errMsg);

    echo json_encode([
        'ok'      => false,
        'message' => $errMsg,
    ]);
    exit;
}

$saved = saveMonthlyReflection($conn, $bulan, $refleksi);
if (!$saved) {
    logAiResult($conn, 'refleksi', null, 'gagal', $aiRes['raw'], 'Gagal menyimpan refleksi bulanan ke database.');

    echo json_encode([
        'ok'      => false,
        'message' => 'Gagal menyimpan refleksi bulanan ke database.',
    ]);
    exit;
}

logAiResult($conn, 'refleksi', null, 'sukses', $aiRes['raw']);

echo json_encode([
    'ok'       => true,
    'bulan'    => $bulan,
    'refleksi' => $refleksi,
    'message'  => "Refleksi bulanan {$bulan} berhasil disimpan.",
]);
