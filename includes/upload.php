<?php
// OWNER: Member 2 (Notes: Subjects and Upload)
// File upload helpers. Used by student/uploads.php (save / delete files).
const UPLOAD_DIR = __DIR__ . '/../uploads';
const UPLOAD_MAX_BYTES = 10 * 1024 * 1024;               // 10 MB
const UPLOAD_ALLOWED = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip'];

function upload_human_size($bytes) {
    $bytes = (int)$bytes;
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024) . ' KB';
    return $bytes . ' B';
}

function upload_error_text($code) {
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE: return 'The file is bigger than the server allows (check upload_max_filesize in php.ini).';
        case UPLOAD_ERR_PARTIAL:   return 'The file was only partly uploaded. Please try again.';
        case UPLOAD_ERR_NO_FILE:   return 'Please choose a file to upload.';
        default:                   return 'The file could not be uploaded (error ' . (int)$code . ').';
    }
}

// Validates and stores one uploaded file.
// Returns [true, ['file_path' => ..., 'original_name' => ..., 'file_type' => ..., 'file_size' => ...]]
// or      [false, 'error message'].
function save_material_file(array $f) {
    if (!isset($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
        return [false, upload_error_text($f['error'] ?? UPLOAD_ERR_NO_FILE)];
    }
    if ($f['size'] > UPLOAD_MAX_BYTES) {
        return [false, 'The file is too large. Maximum size is ' . upload_human_size(UPLOAD_MAX_BYTES) . '.'];
    }
    $original = basename($f['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, UPLOAD_ALLOWED, true)) {
        return [false, 'File type not allowed. Allowed types: ' . implode(', ', UPLOAD_ALLOWED) . '.'];
    }
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
    $stored = bin2hex(random_bytes(10)) . '.' . $ext;          // unique name, original name is kept in the database
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $stored)) {
        return [false, 'Could not save the file. Check that the uploads folder is writable.'];
    }
    return [true, [
        'file_path'     => $stored,
        'original_name' => mb_substr($original, 0, 255),
        'file_type'     => $ext,
        'file_size'     => (int)$f['size'],
    ]];
}

function delete_material_file($stored) {
    $path = UPLOAD_DIR . '/' . basename((string)$stored);
    if (is_file($path)) @unlink($path);
}
