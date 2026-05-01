<?php
/**
 * api/msg_poll.php — Real-time message polling endpoint
 * Returns unread count + conversation previews.
 * 100% compatible with MariaDB / MySQL 5.7+ (no LATERAL JOIN).
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

// ── Auth guard ────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$me     = (int)$_SESSION['user_id'];
$with   = isset($_GET['with'])      ? (int)$_GET['with']  : 0;
$doMark = isset($_GET['mark_read']) && $_GET['mark_read'] == '1';

// ── Detect which columns exist (migration-safe) ───────────────
$_cols = [];
$_cr   = $conn->query(
    "SELECT COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'"
);
if ($_cr) { while ($c = $_cr->fetch_row()) $_cols[] = $c[0]; }

$has_read  = in_array('is_read',   $_cols);
$has_type  = in_array('msg_type',  $_cols);
$has_file  = in_array('file_path', $_cols);

$sel_type  = $has_type ? 'msg_type'  : "'text'  AS msg_type";
$sel_file  = $has_file ? 'file_path' : 'NULL    AS file_path';
$sel_read  = $has_read ? 'is_read'   : '0       AS is_read';

// ── Mark messages from `with` as read ────────────────────────
if ($with > 0 && $doMark && $has_read) {
    $upd = $conn->prepare(
        "UPDATE messages SET is_read = 1
         WHERE receiver_id = ? AND sender_id = ? AND is_read = 0"
    );
    if ($upd) {
        $upd->bind_param('ii', $me, $with);
        $upd->execute();
        $upd->close();
    }
}

// ── Total unread count ────────────────────────────────────────
$unread_total = 0;
if ($has_read) {
    $ts = $conn->prepare(
        "SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0"
    );
    if ($ts) {
        $ts->bind_param('i', $me);
        $ts->execute();
        $ts->bind_result($unread_total);
        $ts->fetch();
        $ts->close();
    }
}

// ── Build unread-per-sender map ──────────────────────────────
$unread_map = [];
if ($has_read) {
    $ur = $conn->query(
        "SELECT sender_id, COUNT(*) AS cnt
         FROM messages
         WHERE receiver_id = $me AND is_read = 0
         GROUP BY sender_id"
    );
    if ($ur) {
        while ($row = $ur->fetch_assoc()) {
            $unread_map[(int)$row['sender_id']] = (int)$row['cnt'];
        }
    }
}

// ── Find unique conversation partners ────────────────────────
$partners = [];
$pr = $conn->query(
    "SELECT DISTINCT
         CASE WHEN sender_id = $me THEN receiver_id ELSE sender_id END AS pid
     FROM messages
     WHERE sender_id = $me OR receiver_id = $me"
);
if ($pr) {
    while ($row = $pr->fetch_assoc()) {
        $partners[] = (int)$row['pid'];
    }
}

// ── Build conversation list ───────────────────────────────────
$conv_rows = [];

foreach ($partners as $pid) {
    // Partner user info
    $pu = $conn->query(
        "SELECT id, first_name, last_name, photo_path
         FROM users WHERE id = $pid LIMIT 1"
    );
    if (!$pu || $pu->num_rows === 0) continue;
    $pinfo = $pu->fetch_assoc();

    // Last message in conversation
    $lm = $conn->query(
        "SELECT message, $sel_type, $sel_file, created_at
         FROM messages
         WHERE (sender_id = $me AND receiver_id = $pid)
            OR (sender_id = $pid AND receiver_id = $me)
         ORDER BY created_at DESC
         LIMIT 1"
    );
    if (!$lm || $lm->num_rows === 0) continue;
    $last = $lm->fetch_assoc();

    $conv_rows[] = [
        'user_id'    => $pid,
        'first_name' => $pinfo['first_name'],
        'last_name'  => $pinfo['last_name'],
        'photo_path' => $pinfo['photo_path'],
        'last_msg'   => $last['message']   ?? '',
        'msg_type'   => $last['msg_type']  ?? 'text',
        'file_path'  => $last['file_path'] ?? null,
        'last_time'  => $last['created_at'],
        'unread'     => $unread_map[$pid]  ?? 0,
    ];
}

// Sort by latest message DESC (PHP 7.2-compatible closure)
usort($conv_rows, function($a, $b) {
    return strcmp($b['last_time'], $a['last_time']);
});
$conv_rows = array_slice($conv_rows, 0, 20);

// ── Format for output (PHP 7.2-compatible) ────────────────────
$conversations = [];
foreach ($conv_rows as $row) {
    // Build preview text per message type
    $mtype = $row['msg_type'];
    if ($mtype === 'image') {
        $preview = '<i class="bi bi-image"></i> Image';
    } elseif ($mtype === 'file') {
        $preview = '<i class="bi bi-paperclip"></i> File attachment';
    } elseif ($mtype === 'audio') {
        $preview = '<i class="bi bi-mic-fill"></i> Voice message';
    } else {
        $preview = htmlspecialchars(mb_substr($row['last_msg'], 0, 60));
    }

    $conversations[] = [
        'user_id'   => (int)$row['user_id'],
        'name'      => htmlspecialchars(trim($row['first_name'] . ' ' . $row['last_name'])),
        'photo'     => !empty($row['photo_path']) ? htmlspecialchars($row['photo_path']) : null,
        'last_msg'  => $preview, 
        'last_time' => $row['last_time'],
        'unread'    => (int)$row['unread'],
    ];
}

// ── Latest messages in current chat (if active) ───────────────
$current_chat = [];
if ($with > 0) {
    $has_edit = in_array('is_edited',  $_cols);
    $has_del  = in_array('is_deleted', $_cols);
    $sel_edit = $has_edit ? 'is_edited'  : '0 AS is_edited';
    $sel_del  = $has_del  ? 'is_deleted' : '0 AS is_deleted';

    $cc = $conn->query(
        "SELECT id, sender_id, receiver_id, message, $sel_type, $sel_file, $sel_read, $sel_edit, $sel_del, created_at
         FROM messages
         WHERE (sender_id = $me AND receiver_id = $with)
            OR (sender_id = $with AND receiver_id = $me)
         ORDER BY created_at DESC
         LIMIT 50"
    );
    if ($cc) {
        while ($m = $cc->fetch_assoc()) {
            $current_chat[] = [
                'id'          => (int)$m['id'],
                'sender_id'   => (int)$m['sender_id'],
                'message'     => $m['message'],
                'msg_type'    => $m['msg_type'],
                'file_path'   => $m['file_path'],
                'is_read'     => (int)$m['is_read'],
                'is_edited'   => (int)$m['is_edited'],
                'is_deleted'  => (int)$m['is_deleted'],
                'created_at'  => $m['created_at'],
            ];
        }
    }
}

echo json_encode([
    'unread_total'  => (int)$unread_total,
    'conversations' => $conversations,
    'current_chat'  => $current_chat,
]);
