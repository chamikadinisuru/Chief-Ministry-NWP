<?php
// Rich-text editor image upload handler (authenticated admins only).
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/upload.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
    echo json_encode(['error' => 'No file uploaded']);
    exit();
}

// Safe upload: checks error code, 5 MB limit, real MIME type and image headers.
// The saved extension is derived from the MIME type, never from the filename.
$upload = safe_image_upload($_FILES['file'], '../uploads/editor/', 'editor_', 5 * 1024 * 1024);
if ($upload['error'] !== null || !$upload['path']) {
    echo json_encode(['error' => $upload['error'] ?: 'Upload failed.']);
    exit();
}

// Build the URL from SCRIPT_NAME (server-controlled) rather than HTTP_HOST.
$base = rtrim(str_replace('\\', '/', dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')))), '/');
echo json_encode(['location' => $base . '/uploads/editor/' . rawurlencode($upload['path'])]);
