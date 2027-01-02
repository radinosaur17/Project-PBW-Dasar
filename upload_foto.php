<?php

function upload_foto(array $File): array {

    $uploadOk = 1;
    $hasil = array();
    $message = '';

    // Pastikan tidak ada error upload dari PHP
    if (!isset($File['error']) || $File['error'] !== UPLOAD_ERR_OK) {
        return array(
            'status' => false,
            'message' => 'Gagal menerima file upload. Pastikan ukuran file tidak melebihi batas server.'
        );
    }

    // File properties
    $FileName = (string) ($File['name'] ?? '');
    $TmpLocation = (string) ($File['tmp_name'] ?? '');
    $FileSize = (int) ($File['size'] ?? 0);

    // Mengambil ekstensi file
    $FileExt = strtolower(pathinfo($FileName, PATHINFO_EXTENSION));

    // Format file yang diperbolehkan
    $Allowed = array('jpg', 'png', 'gif', 'jpeg');

    // Check ukuran file (maks 2MB)
    if ($FileSize <= 0 || $FileSize > 2000000) {
        $message .= "Sorry, your file is too large, max 2MB. ";
        $uploadOk = 0;
    }

    // Check format file
    if (!in_array($FileExt, $Allowed, true)) {
        $message .= "Sorry, only JPG, JPEG, PNG & GIF files are allowed. ";
        $uploadOk = 0;
    }

    // Validasi bahwa file benar-benar gambar (mencegah file palsu)
    if ($uploadOk === 1 && ($TmpLocation === '' || @getimagesize($TmpLocation) === false)) {
        $message .= "Sorry, the uploaded file is not a valid image. ";
        $uploadOk = 0;
    }

    // Check status upload
    if ($uploadOk === 0) {
        $message .= "Sorry, your file was not uploaded. ";
        $hasil['status'] = false;
    } else {
        $imgDir = __DIR__ . '/img';
        if (!is_dir($imgDir)) {
            mkdir($imgDir, 0755, true);
        }

        // Membuat nama file baru yang unik agar tidak saling menimpa
        $NewName = date("YmdHis") . '_' . bin2hex(random_bytes(3)) . '.' . $FileExt;
        $UploadDestination = $imgDir . '/' . $NewName;

        // Memindahkan file ke folder img
        if (move_uploaded_file($TmpLocation, $UploadDestination)) {
            $message .= $NewName;
            $hasil['status'] = true;
        } else {
            $message .= "Sorry, there was an error uploading your file. ";
            $hasil['status'] = false;
        }
    }

    $hasil['message'] = $message;

    return $hasil;
}

/**
 * Menghapus file foto di folder img/ hanya jika tidak lagi dipakai
 * artikel, galeri, atau gambar tetap di halaman publik.
 * Panggil setelah baris di database diubah atau dihapus.
 */
function hapus_foto_tak_terpakai(mysqli $conn, string $namaFile): void {

    $namaFile = basename($namaFile);

    // Gambar yang ditulis langsung di index.php
    $fotoTetap = array('logo-dino.png', 'foto-profile.png', 'IMG_20250131_111430_first.jpg');

    if ($namaFile === '' || in_array($namaFile, $fotoTetap, true)) {
        return;
    }

    $stmt = $conn->prepare("SELECT
                                (SELECT COUNT(*) FROM article WHERE gambar = ?) +
                                (SELECT COUNT(*) FROM gallery WHERE gambar = ?) AS total");
    if (!$stmt) {
        return;
    }

    $stmt->bind_param("ss", $namaFile, $namaFile);
    $berhasil = $stmt->execute();
    $row = $berhasil ? $stmt->get_result()->fetch_assoc() : null;
    $stmt->close();

    // Jika ragu (query gagal), file dibiarkan
    if (!$row || (int) $row['total'] > 0) {
        return;
    }

    $path = __DIR__ . '/img/' . $namaFile;
    if (is_file($path)) {
        unlink($path);
    }
}
