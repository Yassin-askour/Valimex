<?php

function valimexUploadExtension(array $file, array $extensions, int $limit = 10485760): ?string
{
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !isset($file['size'], $file['tmp_name'], $file['name'])
        || !is_int($file['size']) || $file['size'] < 1 || $file['size'] > $limit
        || !is_string($file['tmp_name']) || !is_string($file['name']) || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extensions, true)) {
        return null;
    }
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $mime = match ($ext) {
        'jpg', 'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'csv' => ['text/plain', 'text/csv', 'application/csv'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        default => [],
    };
    if (!in_array($type, $mime, true)) {
        return null;
    }
    if ($ext === 'xlsx') {
        $zip = new ZipArchive();
        if ($zip->open($file['tmp_name'], ZipArchive::RDONLY) !== true) {
            return null;
        }
        $valid = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName('xl/workbook.xml') !== false;
        $zip->close();
        return $valid ? $ext : null;
    }
    return $ext;
}

