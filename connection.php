<?php
date_default_timezone_set("Asia/Jakarta");

// Muat konfigurasi lokal jika tersedia
$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    require_once $localConfigPath;
}

// Ambil kredensial database dari konstanta atau environment variable
$servername = defined('DB_HOST') ? DB_HOST : (getenv('DB_HOST') !== false ? getenv('DB_HOST') : '');
$username   = defined('DB_USER') ? DB_USER : (getenv('DB_USER') !== false ? getenv('DB_USER') : '');
$password   = defined('DB_PASS') ? DB_PASS : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
$db         = defined('DB_NAME') ? DB_NAME : (getenv('DB_NAME') !== false ? getenv('DB_NAME') : '');

if ($servername === '' || $username === '' || $db === '') {
    http_response_code(500);
    die("Konfigurasi database tidak ditemukan. Salin config.example.php menjadi config.local.php atau atur environment variable DB_HOST, DB_USER, DB_PASS, dan DB_NAME.");
}

// Buat koneksi MySQLi
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($servername, $username, $password, $db);

// Cek koneksi
if ($conn->connect_error) {
    http_response_code(500);
    die("Connection failed: " . htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}

// Pastikan charset utf8mb4 untuk dukungan teks dan emoji
$conn->set_charset("utf8mb4");
