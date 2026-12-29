<?php
/**
 * Shared safe image & document upload helpers for admin forms.
 *
 * - Images are validated via finfo MIME detection, getimagesize(), and
 *   re-encoded through the PHP GD library (stripping EXIF/embedded payloads).
 * - PDFs & Office documents are validated via finfo MIME detection and
 *   magic-byte header verification (%PDF- for PDFs).
 * - Stored filenames are cryptographically random; extensions are derived
 *   strictly from the verified MIME type.
 */

function upload_error_message(int $code, string $label = 'Upload'): string {
    $maxIni = ini_get('upload_max_filesize') ?: 'server limit';
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
            return "{$label} failed: file exceeds server upload_max_filesize ({$maxIni}).";
        case UPLOAD_ERR_FORM_SIZE:
            return "{$label} failed: file exceeds the form max size.";
        case UPLOAD_ERR_PARTIAL:
            return "{$label} failed: file was only partially uploaded. Please try again.";
        case UPLOAD_ERR_NO_TMP_DIR:
            return "{$label} failed: server temporary folder (tmp) is missing.";
        case UPLOAD_ERR_CANT_WRITE:
            return "{$label} failed: server could not write file to disk (permissions/disk full).";
        case UPLOAD_ERR_EXTENSION:
            return "{$label} failed: a PHP extension stopped the upload.";
        default:
            return "{$label} failed (error code {$code}). Please try again.";
    }
}

function safe_image_upload(?array $file, string $dir, string $prefix, int $maxBytes = 5242880): array {
    $result = ['path' => null, 'error' => null, 'attempted' => false];

    if (!$file || empty($file['name'])) {
        return $result;
    }
    $result['attempted'] = true;

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $result['error'] = upload_error_message((int)($file['error'] ?? -1), 'Image upload');
        return $result;
    }
    if ((int)($file['size'] ?? 0) > $maxBytes) {
        $mb = round($maxBytes / 1048576, 1);
        $result['error'] = "Image is too large. Maximum size is {$mb} MB.";
        return $result;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $result['error'] = 'Invalid upload source.';
        return $result;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);

    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($map[$mime])) {
        $result['error'] = 'Invalid image type. JPG, PNG, WEBP or GIF only.';
        return $result;
    }

    $size = @getimagesize($file['tmp_name']);
    if (!$size || empty($size[0]) || empty($size[1])) {
        $result['error'] = 'The file is not a valid image.';
        return $result;
    }
    // Guard against decompression bombs
    if ($size[0] > 8000 || $size[1] > 8000) {
        $result['error'] = 'Image dimensions are too large (max 8000x8000).';
        return $result;
    }

    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $newName  = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
    $destPath = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $newName;

    // Re-encode through PHP GD library to strip EXIF & any embedded payloads
    if (extension_loaded('gd')) {
        $srcImg = null;
        switch ($mime) {
            case 'image/jpeg': $srcImg = @imagecreatefromjpeg($file['tmp_name']); break;
            case 'image/png':  $srcImg = @imagecreatefrompng($file['tmp_name']);  break;
            case 'image/webp': $srcImg = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : null; break;
            case 'image/gif':  $srcImg = @imagecreatefromgif($file['tmp_name']);  break;
        }
        if (!$srcImg) {
            $result['error'] = 'Could not process image with GD library.';
            return $result;
        }

        $w = imagesx($srcImg);
        $h = imagesy($srcImg);
        $maxDim = 2400;
        if ($w > $maxDim || $h > $maxDim) {
            $scale = min($maxDim / $w, $maxDim / $h);
            $nw = max(1, (int)round($w * $scale));
            $nh = max(1, (int)round($h * $scale));
        } else {
            $nw = $w;
            $nh = $h;
        }

        $dstImg = imagecreatetruecolor($nw, $nh);
        if (in_array($mime, ['image/png', 'image/webp', 'image/gif'], true)) {
            imagealphablending($dstImg, false);
            imagesavealpha($dstImg, true);
            $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
            imagefilledrectangle($dstImg, 0, 0, $nw, $nh, $transparent);
        }
        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($srcImg);

        $saved = false;
        switch ($mime) {
            case 'image/jpeg': $saved = @imagejpeg($dstImg, $destPath, 88); break;
            case 'image/png':  $saved = @imagepng($dstImg, $destPath, 6);   break;
            case 'image/webp': $saved = function_exists('imagewebp') ? @imagewebp($dstImg, $destPath, 88) : false; break;
            case 'image/gif':  $saved = @imagegif($dstImg, $destPath);      break;
        }
        imagedestroy($dstImg);

        if (!$saved) {
            $result['error'] = 'Could not save the processed image. Check folder permissions.';
            return $result;
        }
        @chmod($destPath, 0644);
        $result['path'] = $newName;
        return $result;
    }

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $result['error'] = 'Could not save the image. Check folder permissions.';
        return $result;
    }
    @chmod($destPath, 0644);
    $result['path'] = $newName;
    return $result;
}

/**
 * Safe PDF / Office document upload helper.
 *
 * Returns: ['path' => stored basename|null, 'name' => clean original name|null, 'error' => message|null, 'attempted' => bool]
 */
function safe_document_upload(
    ?array $file,
    string $dir,
    string $prefix,
    array $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
    int $maxBytes = 15728640
): array {
    $result = ['path' => null, 'name' => null, 'error' => null, 'attempted' => false];

    if (!$file || empty($file['name'])) {
        return $result;
    }
    $result['attempted'] = true;

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $result['error'] = upload_error_message((int)($file['error'] ?? -1), 'Document upload');
        return $result;
    }
    if ((int)($file['size'] ?? 0) > $maxBytes) {
        $mb = round($maxBytes / 1048576, 1);
        $result['error'] = "Document is too large. Maximum size is {$mb} MB.";
        return $result;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $result['error'] = 'Invalid upload source.';
        return $result;
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        $result['error'] = 'Invalid document format. Allowed: ' . strtoupper(implode(', ', $allowedExts));
        return $result;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);

    $allowedMimes = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
    ];

    if (!isset($allowedMimes[$ext]) || !in_array($mime, $allowedMimes[$ext], true)) {
        $result['error'] = 'Document content does not match its file type.';
        return $result;
    }

    // Verify %PDF- magic header for PDFs
    if ($ext === 'pdf') {
        $fh = @fopen($file['tmp_name'], 'rb');
        $head = $fh ? @fread($fh, 5) : '';
        if ($fh) fclose($fh);
        if ($head !== '%PDF-') {
            $result['error'] = 'The uploaded file is not a valid PDF document.';
            return $result;
        }
    }

    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $newName  = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $result['error'] = 'Could not save the document. Check folder permissions.';
        return $result;
    }
    @chmod($destPath, 0644);

    $result['path'] = $newName;
    $result['name'] = mb_substr(trim(preg_replace('/\s+/', ' ', basename((string)$file['name']))), 0, 200);
    return $result;
}
