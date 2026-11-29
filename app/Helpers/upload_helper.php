<?php

declare(strict_types=1);

use App\Config\Env;

/**
 * Validate and store an uploaded image or PDF safely outside webroot (or designated upload dir).
 * Returns relative filename on success, or throws RuntimeException with friendly message.
 */
function store_secure_upload(array $file, string $targetDir, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'], bool $imagesOnly = false): string
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Format unggahan file tidak valid.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimal yang diizinkan.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diunggah.',
            default => 'Terjadi kesalahan saat mengunggah file.',
        };
        throw new RuntimeException($msg);
    }

    $maxBytes = Env::int('MAX_UPLOAD_BYTES', 2097152);
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        $maxMb = round($maxBytes / 1048576, 1);
        throw new RuntimeException("Ukuran file maksimal {$maxMb} MB.");
    }

    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        throw new RuntimeException('Ekstensi file harus berupa: ' . strtoupper(implode(', ', $allowedExtensions)) . '.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'pdf'  => ['application/pdf'],
    ];

    if ($mime === false || !isset($allowedMimes[$ext]) || !in_array($mime, $allowedMimes[$ext], true)) {
        throw new RuntimeException('Isi file tidak sesuai dengan ekstensi yang diizinkan.');
    }

    if ($ext !== 'pdf') {
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            throw new RuntimeException('File gambar tidak valid atau rusak.');
        }
    } elseif ($imagesOnly) {
        throw new RuntimeException('Hanya file gambar JPG atau PNG yang diizinkan.');
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Gagal menyiapkan direktori penyimpanan file.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Gagal menyimpan file yang diunggah.');
    }

    return $filename;
}
