<?php
/**
 * Modul Helper Google Gemini REST API (Dino'sJEPRET)
 *
 * Seluruh komunikasi ke Google Gemini API dipisahkan di file ini agar
 * tidak bercampur dengan halaman tampilan dan API key tetap aman di server.
 */

// Muat konfigurasi lokal jika belum dimuat
$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    require_once $localConfigPath;
}

/**
 * Mengambil konfigurasi Gemini API dari konstanta atau environment variable.
 *
 * @return array{ok: bool, enabled: bool, api_key: string, model: string, error: string, raw: string}
 */
function getGeminiConfig(): array {
    // Cek toggle AI_ENABLED (default true)
    $enabledRaw = defined('AI_ENABLED') ? AI_ENABLED : getenv('AI_ENABLED');
    $enabled = true;
    if ($enabledRaw === false || $enabledRaw === null || $enabledRaw === '') {
        $enabled = true;
    } elseif (is_bool($enabledRaw)) {
        $enabled = $enabledRaw;
    } else {
        $parsed = filter_var($enabledRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $enabled = $parsed !== null ? $parsed : true;
    }

    if (!$enabled) {
        return [
            'ok'      => false,
            'enabled' => false,
            'api_key' => '',
            'model'   => 'gemini-2.5-flash',
            'error'   => 'Fitur AI sedang dinonaktifkan (AI_ENABLED = false)',
            'raw'     => '',
        ];
    }

    $apiKey = defined('GEMINI_API_KEY')
        ? trim((string) GEMINI_API_KEY)
        : trim((string) (getenv('GEMINI_API_KEY') ?: ''));

    $model = defined('GEMINI_MODEL')
        ? trim((string) GEMINI_MODEL)
        : trim((string) (getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash'));

    if ($model === '') {
        $model = 'gemini-2.5-flash';
    }

    if ($apiKey === '' || $apiKey === 'ISI_API_KEY_GEMINI_ANDA') {
        return [
            'ok'      => false,
            'enabled' => true,
            'api_key' => '',
            'model'   => $model,
            'error'   => 'API key Gemini belum dikonfigurasi',
            'raw'     => '',
        ];
    }

    return [
        'ok'      => true,
        'enabled' => true,
        'api_key' => $apiKey,
        'model'   => $model,
        'error'   => '',
        'raw'     => '',
    ];
}

/**
 * Membersihkan pembungkus markdown code fence (```json ... ```) bila ada.
 */
function stripMarkdownJsonFence(string $text): string {
    $trimmed = trim($text);
    if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $matches)) {
        return trim($matches[1]);
    }
    return $trimmed;
}

/**
 * Mengirim payload JSON ke endpoint Gemini REST API menggunakan cURL.
 *
 * @param array<string, mixed> $payload
 * @return array{ok: bool, data: array<string, mixed>|null, raw: string, error: string}
 */
function sendGeminiRequest(array $payload, int $timeoutSec = 20): array {
    $config = getGeminiConfig();
    if (!$config['ok']) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => $config['raw'],
            'error' => $config['error'],
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => '',
            'error' => 'Ekstensi PHP cURL belum aktif di server.',
        ];
    }

    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($config['model'])
        . ':generateContent';

    $bodyJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($bodyJson === false) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => '',
            'error' => 'Gagal menyusun payload JSON untuk Gemini.',
        ];
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => max(5, $timeoutSec),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $config['api_key'],
        ],
        CURLOPT_POSTFIELDS     => $bodyJson,
    ]);

    $responseBody = curl_exec($ch);
    $curlErrNo    = curl_errno($ch);
    $curlErrMsg   = curl_error($ch);
    $httpCode     = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErrNo !== 0 || $responseBody === false) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => '',
            'error' => 'Gagal terhubung ke Gemini API (cURL ' . $curlErrNo . '): ' . $curlErrMsg,
        ];
    }

    $responseStr = (string) $responseBody;

    if ($httpCode !== 200) {
        $apiErr = 'HTTP ' . $httpCode;
        $decodedErr = json_decode($responseStr, true);
        if (is_array($decodedErr) && isset($decodedErr['error']['message'])) {
            $apiErr .= ': ' . (string) $decodedErr['error']['message'];
        }
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => $responseStr,
            'error' => 'Gemini API mengembalikan error (' . $apiErr . ')',
        ];
    }

    $decoded = json_decode($responseStr, true);
    if (!is_array($decoded)) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => $responseStr,
            'error' => 'Respons Gemini bukan JSON yang valid.',
        ];
    }

    $candidateText = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($candidateText) || trim($candidateText) === '') {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => $responseStr,
            'error' => 'Respons Gemini tidak berisi teks hasil analisis.',
        ];
    }

    $cleanedText = stripMarkdownJsonFence($candidateText);
    $parsedData  = json_decode($cleanedText, true);

    if (!is_array($parsedData)) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => $candidateText,
            'error' => 'Output AI gagal di-parse sebagai JSON.',
        ];
    }

    return [
        'ok'    => true,
        'data'  => $parsedData,
        'raw'   => $candidateText,
        'error' => '',
    ];
}

/**
 * Memanggil Gemini API untuk input teks dengan output JSON mode.
 *
 * @param array<string, mixed>|null $jsonSchema
 * @return array{ok: bool, data: array<string, mixed>|null, raw: string, error: string}
 */
function callGeminiText(string $prompt, ?array $jsonSchema = null, int $timeoutSec = 20): array {
    $config = getGeminiConfig();
    if (!$config['ok']) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => $config['raw'],
            'error' => $config['error'],
        ];
    }

    $generationConfig = [
        'temperature'      => 0.3,
        'responseMimeType' => 'application/json',
    ];
    if ($jsonSchema !== null) {
        $generationConfig['responseSchema'] = $jsonSchema;
    }

    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt],
                ],
            ],
        ],
        'generationConfig' => $generationConfig,
    ];

    return sendGeminiRequest($payload, $timeoutSec);
}

/**
 * Memanggil Gemini Vision API untuk analisis gambar lokal dengan output JSON mode.
 *
 * @param array<string, mixed>|null $jsonSchema
 * @return array{ok: bool, data: array<string, mixed>|null, raw: string, error: string}
 */
function callGeminiVision(string $prompt, string $imagePath, int $timeoutSec = 25, ?array $jsonSchema = null): array {
    $config = getGeminiConfig();
    if (!$config['ok']) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => $config['raw'],
            'error' => $config['error'],
        ];
    }

    if (!is_file($imagePath) || !is_readable($imagePath)) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => '',
            'error' => 'File gambar tidak ditemukan atau tidak dapat dibaca.',
        ];
    }

    $imgInfo = @getimagesize($imagePath);
    if ($imgInfo === false || empty($imgInfo['mime'])) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => '',
            'error' => 'File yang dipilih bukan gambar yang valid.',
        ];
    }

    $mimeType = (string) $imgInfo['mime'];
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mimeType, $allowedMimes, true)) {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => '',
            'error' => 'Format gambar tidak didukung untuk analisis AI: ' . $mimeType,
        ];
    }

    $fileSize = (int) filesize($imagePath);
    $imageBinary = false;

    // Jika gambar > 2MB dan GD aktif, kompres/resize ringan di memory agar cepat & hemat kuota
    if ($fileSize > 2 * 1024 * 1024 && extension_loaded('gd')) {
        $srcImg = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($imagePath),
            'image/png'  => @imagecreatefrompng($imagePath),
            'image/gif'  => @imagecreatefromgif($imagePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($imagePath) : false,
            default      => false,
        };

        if ($srcImg !== false) {
            $origW = imagesx($srcImg);
            $origH = imagesy($srcImg);
            $maxDim = 1280;

            if ($origW > $maxDim || $origH > $maxDim) {
                $ratio = min($maxDim / $origW, $maxDim / $origH);
                $newW  = max(1, (int) round($origW * $ratio));
                $newH  = max(1, (int) round($origH * $ratio));
                $dstImg = imagecreatetruecolor($newW, $newH);
                imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                imagedestroy($srcImg);
                $srcImg = $dstImg;
            }

            ob_start();
            imagejpeg($srcImg, null, 78);
            $compressed = ob_get_clean();
            imagedestroy($srcImg);

            if (is_string($compressed) && $compressed !== '') {
                $imageBinary = $compressed;
                $mimeType = 'image/jpeg';
            }
        }
    }

    // Fallback ke file asli jika <= 4MB
    if ($imageBinary === false) {
        if ($fileSize > 4 * 1024 * 1024) {
            return [
                'ok'    => false,
                'data'  => null,
                'raw'   => '',
                'error' => 'Ukuran gambar melebihi batas 4MB untuk analisis AI.',
            ];
        }
        $imageBinary = file_get_contents($imagePath);
    }

    if ($imageBinary === false || $imageBinary === '') {
        return [
            'ok'    => false,
            'data'  => null,
            'raw'   => '',
            'error' => 'Gagal membaca data biner gambar.',
        ];
    }

    $generationConfig = [
        'temperature'      => 0.2,
        'responseMimeType' => 'application/json',
    ];
    if ($jsonSchema !== null) {
        $generationConfig['responseSchema'] = $jsonSchema;
    }

    $payload = [
        'contents' => [
            [
                'parts' => [
                    [
                        'inline_data' => [
                            'mime_type' => $mimeType,
                            'data'      => base64_encode($imageBinary),
                        ],
                    ],
                    ['text' => $prompt],
                ],
            ],
        ],
        'generationConfig' => $generationConfig,
    ];

    return sendGeminiRequest($payload, $timeoutSec);
}
