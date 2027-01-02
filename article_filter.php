<?php
/**
 * Endpoint AJAX filter artikel publik berdasarkan tag.
 * Method: GET atau POST (tag). Kosong atau 'all' berarti semua artikel.
 * Response: potongan HTML untuk #articleGrid di index.php
 */

header('Content-Type: text/html; charset=utf-8');

require_once "connection.php";
require_once "public_helper.php";

$tag = $_POST['tag'] ?? $_GET['tag'] ?? '';
$tag = is_string($tag) ? trim($tag) : '';
if ($tag === 'all') {
    $tag = '';
}

tampilkan_daftar_artikel(
    ambil_artikel_publik($conn, $tag),
    $tag === '' ? PESAN_ARTIKEL_KOSONG : 'Belum ada artikel dengan tag "' . $tag . '".'
);
