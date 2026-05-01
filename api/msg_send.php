<?php
/**
 * api/msg_send.php
 * ─────────────────────────────────────────────────────────────
 * Handles sending messages (text + media uploads).
 * Accepts multipart/form-data or JSON POST.
 *
 * POST fields:
 *   receiver_id  (int)    – recipient user ID
 *   message      (string) – text body (optional if file attached)
 *   file         (FILE)   – optional: image / document / audio
 *
 * Response JSON:
 *   { "success": true, "msg": { id, sender_id, msg_type, message,
 *                                file_path, file_name, created_at } }
 * or
 *   { "success": false, "error": "..." }
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// ── Auth guard ──────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$me          = (int)$_SESSION['user_id'];
$receiver_id = (int)($_POST['receiver_id'] ?? 0);
$text        = trim($_POST['message'] ?? '');

if ($receiver_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid receiver.']);
    exit;
}

// ── File upload handling ────────────────────────────────────
$msg_type  = 'text';
$file_path = null;
$file_name = null;

if (isset($_FILES['file']) && $_FILES['file']['name'] !== '') {
    $file = $_FILES['file'];

    // ── Check for PHP upload errors ─────────────────────────
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err_msg = 'Upload failed.';
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $err_msg = 'File is too large (server limit).';
                break;
            case UPLOAD_ERR_PARTIAL:
                $err_msg = 'File was only partially uploaded.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $err_msg = 'No file was uploaded.';
                break;
            default:
                $err_msg = 'Upload error code: ' . $file['error'];
        }
        echo json_encode(['success' => false, 'error' => $err_msg]);
        exit;
    }

    // ── Size check (10 MB manual limit) ────────────────────
    $max_bytes = 10 * 1024 * 1024;
    if ($file['size'] > $max_bytes) {
        echo json_encode(['success' => false, 'error' => 'File too large. Max 10 MB.']);
        exit;
    }

    // ── MIME sniffing ─────────────────────────────────────
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    // ── Allowed MIME map ──────────────────────────────────
    $allowed = [
        // Images
        'image/jpeg'    => ['jpg',  'image'],
        'image/png'     => ['png',  'image'],
        'image/gif'     => ['gif',  'image'],
        'image/webp'    => ['webp', 'image'],
        // Documents
        'application/pdf'                                                         => ['pdf',  'file'],
        'application/msword'                                                      => ['doc',  'file'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx', 'file'],
        'application/vnd.ms-excel'                                                => ['xls',  'file'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'      => ['xlsx', 'file'],
        'application/vnd.ms-powerpoint'                                           => ['ppt',  'file'],
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx', 'file'],
        'text/plain'                                                              => ['txt',  'file'],
        'application/rtf'                                                         => ['rtf',  'file'],
        'application/zip'                                                         => ['zip',  'file'],
        'application/x-zip-compressed'                                            => ['zip',  'file'],
        // Audio
        'audio/webm'                => ['webm', 'audio'],
        'audio/ogg'                 => ['ogg',  'audio'],
        'audio/mpeg'                => ['mp3',  'audio'],
        'audio/wav'                 => ['wav',  'audio'],
        'audio/wave'                => ['wav',  'audio'],
        'audio/mp4'                 => ['m4a',  'audio'],
        'audio/x-m4a'               => ['m4a',  'audio'],
        'video/webm'                => ['webm', 'audio'], 
    ];

    // ── Fallback for "octet-stream" or "zip" (docx/xlsx are zips) ─────
    if (!isset($allowed[$mime]) || $mime === 'application/zip' || $mime === 'application/x-zip-compressed') {
        $origExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $extMimeMap = [
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt'  => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'txt'  => 'text/plain',
            'zip'  => 'application/zip',
            'webm' => 'audio/webm',
            'ogg'  => 'audio/ogg',
            'mp3'  => 'audio/mpeg',
            'm4a'  => 'audio/mp4',
        ];
        if (isset($extMimeMap[$origExt])) {
            $mime = $extMimeMap[$origExt];
        }
    }

    if (!isset($allowed[$mime])) {
        echo json_encode(['success' => false, 'error' => "File type not supported ($mime)."]);
        exit;
    }

    [$ext, $category] = $allowed[$mime];
    $msg_type = $category;

    // ── Create upload directory ───────────────────────────
    $dir = '../uploads/messages/' . date('Y/m') . '/';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    // ── Random safe filename ──────────────────────────────
    $safe_name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest      = $dir . $safe_name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        echo json_encode(['success' => false, 'error' => 'Failed to save uploaded file.']);
        exit;
    }

    // Store relative path (from project root)
    $file_path = 'uploads/messages/' . date('Y/m') . '/' . $safe_name;
    $file_name = htmlspecialchars($file['name']);

    // Allow empty text for media messages
    if ($text === '') {
        $text = ''; // placeholder — UI will show the file instead
    }
}

// ── Must have either text or a file ────────────────────────
if ($text === '' && $file_path === null) {
    echo json_encode(['success' => false, 'error' => 'Message cannot be empty.']);
    exit;
}

// ── Detect which columns exist (migration-safe) ───────────────
$_cols = [];
$_cr   = $conn->query(
    "SELECT COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'"
);
if ($_cr) { while ($c = $_cr->fetch_row()) $_cols[] = $c[0]; }

$has_type = in_array('msg_type',  $_cols);
$has_file = in_array('file_path', $_cols);

// If user is trying to send media but columns are missing, return clear error
if ($msg_type !== 'text' && (!$has_type || !$has_file)) {
    echo json_encode([
        'success' => false, 
        'error'   => 'Database columns (msg_type, file_path) are missing. Please run run_msg_migration.php to update your table.'
    ]);
    exit;
}

// ── Insert into DB ──────────────────────────────────────────
if ($has_type && $has_file) {
    $stmt = $conn->prepare(
        "INSERT INTO messages (sender_id, receiver_id, message, msg_type, file_path, is_read, created_at)
         VALUES (?, ?, ?, ?, ?, 0, NOW())"
    );
    $stmt->bind_param('iisss', $me, $receiver_id, $text, $msg_type, $file_path);
} else {
    // Legacy fallback (only message column exists)
    $stmt = $conn->prepare(
        "INSERT INTO messages (sender_id, receiver_id, message, created_at)
         VALUES (?, ?, ?, NOW())"
    );
    $stmt->bind_param('iis', $me, $receiver_id, $text);
}

if (!$stmt || !$stmt->execute()) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . ($stmt ? $stmt->error : $conn->error)]);
    exit;
}

$new_id   = $conn->insert_id;
$created  = date('Y-m-d H:i:s');

echo json_encode([
    'success' => true,
    'msg' => [
        'id'         => $new_id,
        'sender_id'  => $me,
        'receiver_id'=> $receiver_id,
        'msg_type'   => $has_type ? $msg_type : 'text',
        'message'    => htmlspecialchars($text),
        'file_path'  => ($has_file && $file_path) ? htmlspecialchars($file_path) : null,
        'file_name'  => $file_name,
        'created_at' => $created,
    ]
]);
?>
