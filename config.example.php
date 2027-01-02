<?php
/**
 * Template Konfigurasi Dino'sJEPRET
 *
 * Salin file ini menjadi `config.local.php` lalu sesuaikan nilainya.
 * File `config.local.php` sudah masuk `.gitignore` sehingga kredensial
 * database dan API key TIDAK akan ikut ter-push ke GitHub.
 */

// Konfigurasi Database MySQL
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'webDinosJEPRET');

// Konfigurasi Google Gemini API
define('GEMINI_API_KEY', 'ISI_API_KEY_GEMINI_ANDA');
define('GEMINI_MODEL', 'gemini-2.5-flash');

// Toggle fitur AI (ubah ke false untuk uji mode offline / fallback manual)
define('AI_ENABLED', true);
