<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit;
}

$current_user = $_SESSION['user'];
$me           = (int)$current_user['id'];

// ── Detect which message columns exist (migration-safe) ─────
$_msg_cols_res = $conn->query(
    "SELECT COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'"
);
$_msg_cols = [];
if ($_msg_cols_res) {
    while ($c = $_msg_cols_res->fetch_row()) $_msg_cols[] = $c[0];
}
$_has_is_read  = in_array('is_read',  $_msg_cols);
$_has_msg_type = in_array('msg_type', $_msg_cols);
$_has_file_path= in_array('file_path',$_msg_cols);

// Build the SELECT fragment for messages queries
$_msg_select_extra  = ($_has_is_read   ? ', is_read'   : ', 0 AS is_read');
$_msg_select_extra .= ($_has_msg_type  ? ', msg_type'  : ", 'text' AS msg_type");
$_msg_select_extra .= ($_has_file_path ? ', file_path' : ', NULL AS file_path');

// ── Regional Filtering (Admin only) ────────────────────────
$class_filter = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$active_rec   = isset($_GET['chat'])     ? (int)$_GET['chat']     : 0;

// ── Get Recipients list ────────────────────────────────────
if ($current_user['role'] === 'admin') {
    $sql = "SELECT DISTINCT u.id, u.first_name, u.last_name, u.photo_path,
            (SELECT GROUP_CONCAT(c.name SEPARATOR ', ')
             FROM class_subjects cs JOIN classes c ON cs.class_id = c.id
             WHERE cs.teacher_id = u.id) as classes
            FROM users u";
    if ($class_filter > 0) {
        $sql .= " JOIN class_subjects cs ON u.id = cs.teacher_id
                  WHERE cs.class_id = $class_filter AND u.role = 'teacher'
                    AND u.school_id = " . (int)$current_user['school_id'];
    } else {
        $sql .= " WHERE u.role = 'teacher' AND u.school_id = " . (int)$current_user['school_id'];
    }
    $recipients = $conn->query($sql);
} else {
    $recipients = $conn->query(
        "SELECT id, first_name, last_name, photo_path FROM users
         WHERE role = 'admin' AND school_id = " . (int)$current_user['school_id']
    );
}

// ── Active chat partner ─────────────────────────────────────
$active_user_data = null;
if ($active_rec) {
    $active_user_data = $conn->query(
        "SELECT first_name, last_name, role, photo_path FROM users WHERE id = $active_rec"
    )->fetch_assoc();

    // Mark messages from that partner as read immediately (server-side)
    if ($_has_is_read) {
        $conn->query("UPDATE messages SET is_read = 1
                      WHERE receiver_id = $me AND sender_id = $active_rec AND is_read = 0");
    }
}

// ── Load chat history ────────────────────────────────────────
$chat_messages = [];
if ($active_rec) {
    $res = $conn->query(
        "SELECT id, sender_id, receiver_id, message, created_at
             $_msg_select_extra
         FROM messages
         WHERE (sender_id = $me AND receiver_id = $active_rec)
            OR (sender_id = $active_rec AND receiver_id = $me)
         ORDER BY created_at ASC"
    );
    while ($m = $res->fetch_assoc()) {
        $chat_messages[] = $m;
    }
}

// ── Sidebar unread counts per partner ────────────────────────
$unread_map = [];
if ($_has_is_read) {
    $ur_res = $conn->query(
        "SELECT sender_id, COUNT(*) AS cnt FROM messages
         WHERE receiver_id = $me AND is_read = 0
         GROUP BY sender_id"
    );
    if ($ur_res) {
        while ($ur = $ur_res->fetch_assoc()) {
            $unread_map[(int)$ur['sender_id']] = (int)$ur['cnt'];
        }
    }
}

// ── Last message preview per partner ─────────────────────────
$lastmsg_map = [];
// Build list of partner IDs
$partner_ids_raw = [];
while ($r = $recipients->fetch_assoc()) {
    $partner_ids_raw[] = $r;
}
$recipients_data = $partner_ids_raw; // save for rendering

if (!empty($partner_ids_raw)) {
    foreach ($partner_ids_raw as $r) {
        $pid = (int)$r['id'];
        $lm_res = $conn->query(
            "SELECT message $_msg_select_extra, created_at FROM messages
             WHERE (sender_id = $me AND receiver_id = $pid)
                OR (sender_id = $pid AND receiver_id = $me)
             ORDER BY created_at DESC LIMIT 1"
        );
        $lm = $lm_res ? $lm_res->fetch_assoc() : null;
        if ($lm) $lastmsg_map[$pid] = $lm;
    }
    // Sort by latest message
    usort($recipients_data, function($a, $b) use ($lastmsg_map) {
        $ta = $lastmsg_map[(int)$a['id']]['created_at'] ?? '0000-00-00';
        $tb = $lastmsg_map[(int)$b['id']]['created_at'] ?? '0000-00-00';
        return strcmp($tb, $ta);
    });
}

$total_unread = array_sum($unread_map);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communication Hub — RollCall</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        /* ── Root tokens ─────────────────────────────────────── */
        :root {
            --navy:       #1e3a8a;
            --blue:       #2563eb;
            --blue-light: #dbeafe;
            --bg:         #f0f4ff;
            --sidebar-w:  320px;
            --nav-h:      64px;
            --radius:     1.25rem;
            --shadow:     0 4px 24px rgba(37,99,235,.10);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg);
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* ── Top Navigation Bar ────────────────────────────── */
        .top-nav {
            height: var(--nav-h);
            background: #ffffff;
            border-bottom: 1px solid #e5eaf5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
        }
        .nav-brand { font-weight: 700; color: var(--navy); font-size: 1.1rem; display: flex; align-items: center; gap: .6rem; }
        .nav-back {
            display: flex; align-items: center; gap: .5rem;
            color: var(--blue); font-size: .85rem; font-weight: 600;
            text-decoration: none; background: var(--blue-light);
            padding: .45rem 1rem; border-radius: 2rem;
            transition: background .2s;
        }
        .nav-back:hover { background: #bfdbfe; }
        .nav-user { display: flex; align-items: center; gap: .75rem; }
        .nav-avatar {
            width: 38px; height: 38px; border-radius: 10px;
            object-fit: cover; border: 2px solid var(--blue-light);
        }
        .nav-avatar-init {
            width: 38px; height: 38px; border-radius: 10px;
            background: var(--blue); color: white;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: .9rem;
        }
        .nav-name { font-weight: 600; font-size: .85rem; color: var(--navy); line-height: 1; }
        .nav-role { font-size: .65rem; color: #64748b; }

        /* ── Layout ──────────────────────────────────────────── */
        .chat-layout {
            flex: 1;
            display: grid;
            grid-template-columns: var(--sidebar-w) 1fr;
            overflow: hidden;
        }

        /* ── Sidebar ─────────────────────────────────────────── */
        .chat-sidebar {
            background: #fff;
            border-right: 1px solid #e5eaf5;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .sidebar-header {
            padding: 1.25rem 1.25rem .75rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .sidebar-title { font-size: .7rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: .75rem; }
        .sidebar-search {
            position: relative;
        }
        .sidebar-search input {
            width: 100%; padding: .55rem 1rem .55rem 2.2rem;
            background: #f8fafc; border: 1px solid #e2e8f0;
            border-radius: 2rem; font-size: .8rem; color: #1e293b;
            outline: none; transition: border .2s;
        }
        .sidebar-search input:focus { border-color: var(--blue); }
        .sidebar-search i {
            position: absolute; left: .75rem; top: 50%; transform: translateY(-50%);
            color: #94a3b8; font-size: .85rem;
        }

        .contacts-list { flex: 1; overflow-y: auto; }
        .contacts-list::-webkit-scrollbar { width: 4px; }
        .contacts-list::-webkit-scrollbar-track { background: transparent; }
        .contacts-list::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 2px; }

        .contact-item {
            display: flex; align-items: center; gap: .9rem;
            padding: .85rem 1.25rem;
            border-bottom: 1px solid #f8fafc;
            cursor: pointer; text-decoration: none; color: inherit;
            border-left: 3px solid transparent;
            transition: background .15s, border-color .15s;
        }
        .contact-item:hover { background: #f8fafc; }
        .contact-item.active {
            background: var(--blue-light);
            border-left-color: var(--blue);
        }
        .contact-avatar {
            position: relative; flex-shrink: 0;
            width: 46px; height: 46px; border-radius: 14px;
            object-fit: cover; background: var(--blue-light);
            color: var(--blue); font-weight: 700; font-size: 1.1rem;
            display: flex; align-items: center; justify-content: center;
        }
        .contact-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 14px; }
        .unread-badge {
            position: absolute; top: -5px; right: -5px;
            background: #ef4444; color: white;
            font-size: .6rem; font-weight: 700;
            min-width: 18px; height: 18px;
            border-radius: 9px; display: flex;
            align-items: center; justify-content: center;
            padding: 0 4px; border: 2px solid #fff;
        }
        .contact-info { flex: 1; min-width: 0; }
        .contact-name { font-weight: 600; font-size: .875rem; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .contact-preview { font-size: .75rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
        .contact-meta { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex-shrink: 0; }
        .contact-time { font-size: .65rem; color: #94a3b8; }

        /* ── Filter for Admin ────────────────────────────────── */
        .filter-bar {
            padding: .75rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            background: #fafbfe;
        }
        .filter-bar select {
            width: 100%; font-size: .8rem; border: 1px solid #e2e8f0;
            border-radius: 8px; padding: .4rem .75rem;
            background: white; color: #1e293b; outline: none;
        }

        /* ── Chat Area ───────────────────────────────────────── */
        .chat-area {
            display: flex; flex-direction: column;
            background: #f8faff; overflow: hidden;
        }

        /* Chat Header */
        .chat-header {
            padding: .9rem 1.5rem;
            background: white; border-bottom: 1px solid #e5eaf5;
            display: flex; align-items: center; justify-content: space-between;
            box-shadow: 0 1px 8px rgba(37,99,235,.05);
        }
        .chat-header-left { display: flex; align-items: center; gap: .9rem; }
        .chat-header-avatar {
            width: 42px; height: 42px; border-radius: 13px;
            object-fit: cover; background: var(--blue-light);
            color: var(--blue); font-weight: 700;
            display: flex; align-items: center; justify-content: center; font-size: 1rem;
        }
        .chat-header-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 13px; }
        .chat-header-name { font-size: 1rem; font-weight: 700; color: var(--navy); }
        .chat-header-sub { font-size: .72rem; color: #64748b; display: flex; align-items: center; gap: .3rem; }
        .secure-badge { display: flex; align-items: center; gap: .35rem; background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; border-radius: 2rem; padding: .3rem .75rem; font-size: .72rem; font-weight: 600; }

        /* Messages Scrollable Area */
        .chat-messages {
            flex: 1; overflow-y: auto;
            padding: 1.5rem;
            display: flex; flex-direction: column; gap: .75rem;
        }
        .chat-messages::-webkit-scrollbar { width: 5px; }
        .chat-messages::-webkit-scrollbar-track { background: transparent; }
        .chat-messages::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 3px; }

        /* Date separator */
        .date-sep {
            display: flex; align-items: center; gap: .75rem;
            color: #94a3b8; font-size: .72rem; font-weight: 600;
            margin: .5rem 0;
        }
        .date-sep::before, .date-sep::after {
            content: ''; flex: 1; height: 1px; background: #e2e8f0;
        }

        /* Message bubbles */
        .msg-row { display: flex; gap: .5rem; max-width: 72%; }
        .msg-row.mine { align-self: flex-end; flex-direction: row-reverse; }
        .msg-row.theirs { align-self: flex-start; }

        .bubble {
            padding: .7rem 1rem;
            border-radius: 1rem;
            font-size: .875rem;
            line-height: 1.5;
            word-break: break-word;
        }
        .mine .bubble {
            background: linear-gradient(135deg, var(--blue), #3b82f6);
            color: white;
            border-bottom-right-radius: .3rem;
            box-shadow: 0 3px 12px rgba(37,99,235,.25);
        }
        .theirs .bubble {
            background: white;
            color: #1e293b;
            border-bottom-left-radius: .3rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
        }
        .msg-time {
            font-size: .62rem; opacity: .65; margin-top: 4px;
            text-align: right;
        }
        .mine .msg-time { color: rgba(255,255,255,.8); }
        .theirs .msg-time { color: #94a3b8; }

        /* Read receipt tick */
        .read-tick { font-size: .7rem; color: rgba(255,255,255,.7); }
        .read-tick.read { color: #93c5fd; }

        /* ── Image Message ─────────────────────────────────── */
        .msg-image {
            max-width: 260px; max-height: 200px;
            border-radius: .75rem; cursor: pointer;
            display: block; object-fit: cover;
            transition: opacity .2s;
        }
        .msg-image:hover { opacity: .9; }

        /* ── File Message ──────────────────────────────────── */
        .msg-file {
            display: flex; align-items: center; gap: .6rem;
            background: rgba(255,255,255,.15);
            border-radius: .6rem; padding: .5rem .75rem;
        }
        .theirs .msg-file { background: #f1f5f9; }
        .msg-file-icon { font-size: 1.4rem; }
        .msg-file-info { flex: 1; min-width: 0; }
        .msg-file-name { font-size: .8rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .msg-file-btn {
            display: inline-flex; align-items: center; gap: .3rem;
            font-size: .72rem; font-weight: 600;
            padding: .25rem .65rem; border-radius: 2rem;
            text-decoration: none; transition: background .2s;
        }
        .mine .msg-file-btn { background: rgba(255,255,255,.2); color: white; }
        .mine .msg-file-btn:hover { background: rgba(255,255,255,.3); color: white; }
        .theirs .msg-file-btn { background: var(--blue); color: white; }
        .theirs .msg-file-btn:hover { background: #1d4ed8; color: white; }

        /* ── Audio Message ─────────────────────────────────── */
        .msg-audio { 
            display: flex; align-items: center; gap: .75rem; 
            padding: .25rem .5rem; min-width: 240px;
        }
        .msg-audio audio {
            flex: 1; height: 35px; outline: none;
        }
        /* WhatsApp sender bubble style for audio */
        .mine .bubble.has-audio {
            background: #dcf8c6;
            color: #1e293b;
        }
        .mine .bubble.has-audio .msg-time { color: #64748b; }
        .mine .bubble.has-audio .read-tick { color: #94a3b8; }
        .mine .bubble.has-audio .read-tick.read { color: #3b82f6; }
        
        .theirs .bubble.has-audio {
            background: #ffffff;
            color: #1e293b;
        }
        .msg-audio i { font-size: 1.4rem; color: #2563eb; }

        /* ── Chat Input Area ─────────────────────────────────── */
        .chat-input-area {
            padding: 1rem 1.5rem;
            background: white;
            border-top: 1px solid #e5eaf5;
        }

        /* Attachment preview strip */
        #preview-strip {
            display: none;
            background: #f8fafc; border: 1px solid #e2e8f0;
            border-radius: .75rem; padding: .6rem .85rem;
            margin-bottom: .65rem;
            align-items: center; gap: .75rem;
        }
        #preview-img { max-height: 60px; border-radius: .5rem; }
        #preview-name { font-size: .8rem; font-weight: 600; color: #1e293b; flex: 1; }
        #preview-clear { background: none; border: none; color: #ef4444; font-size: 1.1rem; cursor: pointer; }

        /* Recording indicator */
        #record-indicator {
            display: none;
            align-items: center; gap: .6rem;
            color: #ef4444; font-weight: 600; font-size: .8rem;
            background: #fef2f2; border: 1px solid #fecaca;
            border-radius: 2rem; padding: .4rem 1rem;
            margin-bottom: .6rem;
        }
        .rec-dot {
            width: 8px; height: 8px; background: #ef4444;
            border-radius: 50%; animation: pulse 1s infinite;
        }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.3} }

        .input-row {
            display: flex; align-items: center; gap: .6rem;
        }
        .input-attach-btn {
            width: 42px; height: 42px; border-radius: 12px;
            border: 1.5px solid #e2e8f0; background: #f8fafc;
            color: #64748b; font-size: 1.1rem; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all .2s; flex-shrink: 0;
        }
        .input-attach-btn:hover { background: var(--blue-light); color: var(--blue); border-color: var(--blue); }
        .input-attach-btn.recording { background: #fef2f2; color: #ef4444; border-color: #fca5a5; animation: pulse 1s infinite; }

        #msg-input {
            flex: 1; padding: .65rem 1.1rem;
            background: #f8fafc; border: 1.5px solid #e2e8f0;
            border-radius: 2rem; font-size: .88rem; color: #1e293b;
            outline: none; transition: border .2s;
            font-family: inherit;
            resize: none; max-height: 120px; overflow-y: auto;
        }
        #msg-input:focus { border-color: var(--blue); background: white; }
        #msg-input::placeholder { color: #94a3b8; }

        .send-btn {
            width: 46px; height: 46px; border-radius: 14px;
            background: linear-gradient(135deg, var(--blue), #3b82f6);
            border: none; color: white; font-size: 1.1rem;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; transition: transform .15s, box-shadow .15s;
            box-shadow: 0 3px 12px rgba(37,99,235,.3);
        }
        .send-btn:hover { transform: scale(1.05); box-shadow: 0 4px 16px rgba(37,99,235,.4); }
        .send-btn:active { transform: scale(.95); }
        .send-btn:disabled { opacity: .5; cursor: not-allowed; transform: none; }

        /* ── Empty / Welcome State ─────────────────────────── */
        .chat-empty {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 1rem; color: #94a3b8;
        }
        .chat-empty-icon {
            width: 90px; height: 90px; background: linear-gradient(135deg, #dbeafe, #eff6ff);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem; color: var(--blue);
        }
        .chat-empty h4 { font-weight: 700; color: var(--navy); margin: 0; }
        .chat-empty p { font-size: .875rem; text-align: center; max-width: 280px; }

        /* ── Typing badge indicator ────────────────────────── */
        .typing-dots span {
            display: inline-block; width: 6px; height: 6px;
            background: #94a3b8; border-radius: 50%;
            margin: 0 1px; animation: tdot 1.2s infinite;
        }
        .typing-dots span:nth-child(2) { animation-delay: .2s; }
        .typing-dots span:nth-child(3) { animation-delay: .4s; }
        @keyframes tdot { 0%,60%,100%{transform:translateY(0)} 30%{transform:translateY(-5px)} }

        /* ── Image Lightbox ─────────────────────────────────── */
        .lightbox {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.85); z-index: 9999;
            align-items: center; justify-content: center;
            cursor: pointer;
        }
        .lightbox.open { display: flex; }
        .lightbox img { max-width: 90vw; max-height: 90vh; border-radius: 1rem; }

        /* ── Scrollbar global ─────────────────────────────── */
        * { scrollbar-width: thin; scrollbar-color: #e2e8f0 transparent; }

        /* ── EMOJI PICKER & CONTEXT MENUS ────────────────────── */
        #emoji-container { position: absolute; bottom: 80px; left: 1.5rem; z-index: 1000; display: none; box-shadow: var(--shadow); border-radius: 12px; overflow: hidden; }
        emoji-picker { width: 320px; height: 400px; }

        /* Hover menu for messages */
        .msg-actions { opacity: 0; transition: opacity .15s; position: absolute; top: 0; right: -40px; display: flex; flex-direction: column; gap: 4px; z-index: 10; }
        .mine:hover .msg-actions { opacity: 1; right: -45px; }
        .theirs:hover .msg-actions { opacity: 1; left: -45px; right: auto; }
        
        .action-btn { width: 30px; height: 30px; border-radius: 8px; background: white; border: 1px solid #e5eaf5; color: #64748b; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all .2s; font-size: .85rem; }
        .action-btn:hover { background: var(--blue-light); color: var(--blue); border-color: var(--blue); }
        .action-btn.del:hover { background: #fee2e2; color: #ef4444; border-color: #fecaca; }

        /* Edited & Deleted States */
        .edited-tag { font-size: .6rem; opacity: .7; font-style: italic; margin-left: 4px; }
        .deleted-msg { font-style: italic; opacity: .7; font-size: .8rem; display: flex; align-items: center; gap: .4rem; }

        /* Edit Mode UI */
        .edit-overlay { display: none; align-items: center; justify-content: space-between; padding: .5rem 1rem; background: #fffbeb; border-top: 1px solid #fde68a; border-bottom: 1px solid #fde68a; margin-bottom: -1px; }
        .edit-info { font-size: .75rem; color: #92400e; font-weight: 600; display: flex; align-items: center; gap: .4rem; }
        .edit-cancel { background: none; border: none; color: #92400e; font-size: 1.1rem; cursor: pointer; }

        /* ── Responsive ────────────────────────────────────── */
        @media (max-width: 768px) {
            :root { --sidebar-w: 100%; }
            .chat-layout { grid-template-columns: 1fr; }
            .chat-area { display: <?= $active_rec ? 'flex' : 'none' ?>; }
            .chat-sidebar { display: <?= $active_rec ? 'none' : 'flex' ?>; }
            #emoji-container { left: 0; right: 0; bottom: 70px; }
            emoji-picker { width: 100%; }
        }
    </style>
    <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@1/index.js"></script>
</head>
<body>

<!-- ── TOP NAV ────────────────────────────────────────────── -->
<nav class="top-nav">
    <div style="display:flex;align-items:center;gap:1rem;">
        <a href="<?= $current_user['role'] === 'admin' ? 'dashboard.php' : 'teacher_dashboard.php' ?>" class="nav-back">
            <i class="bi bi-arrow-left"></i> Exit Hub
        </a>
        <div class="nav-brand">
            <img src="favicon.png" alt="RollCall Logo" style="height: 32px; width: auto; border-radius: 6px;">
            Communication Hub
        </div>
    </div>
    <div class="nav-user">
        <div>
            <div class="nav-name"><?= htmlspecialchars($current_user['first_name'].' '.$current_user['last_name']) ?></div>
            <div class="nav-role"><?= $current_user['role'] === 'admin' ? 'Regional Administrator' : 'Institutional Faculty' ?></div>
        </div>
        <?php if($current_user['photo_path']): ?>
            <img src="<?= htmlspecialchars($current_user['photo_path']) ?>" class="nav-avatar" alt="">
        <?php else: ?>
            <div class="nav-avatar-init"><?= strtoupper(substr($current_user['first_name'],0,1)) ?></div>
        <?php endif; ?>
    </div>
</nav>

<!-- ── MAIN LAYOUT ─────────────────────────────────────────── -->
<div class="chat-layout">

    <!-- ═══ SIDEBAR ═══════════════════════════════════════════ -->
    <div class="chat-sidebar">
        <!-- Header -->
        <div class="sidebar-header">
            <div class="sidebar-title">
                Contacts
                <?php if($total_unread > 0): ?>
                    <span id="sidebar-badge" style="display:inline-flex;align-items:center;justify-content:center;background:#ef4444;color:white;border-radius:9px;padding:0 6px;height:18px;font-size:.62rem;font-weight:700;margin-left:.4rem;"><?= $total_unread ?></span>
                <?php else: ?>
                    <span id="sidebar-badge" style="display:none;align-items:center;justify-content:center;background:#ef4444;color:white;border-radius:9px;padding:0 6px;height:18px;font-size:.62rem;font-weight:700;margin-left:.4rem;"></span>
                <?php endif; ?>
            </div>
            <div class="sidebar-search">
                <i class="bi bi-search"></i>
                <input type="text" id="contactSearch" placeholder="Search contacts...">
            </div>
        </div>

        <!-- Class filter (Admin only) -->
        <?php if($current_user['role'] === 'admin'): ?>
        <div class="filter-bar">
            <form method="GET" id="filterForm">
                <input type="hidden" name="chat" value="<?= $active_rec ?>">
                <select name="class_id" onchange="document.getElementById('filterForm').submit()">
                    <option value="">All Faculty</option>
                    <?php
                    $cl_list = $conn->query("SELECT id, name FROM classes WHERE school_id = " . (int)$current_user['school_id']);
                    while($cl = $cl_list->fetch_assoc()):
                    ?>
                    <option value="<?= $cl['id'] ?>" <?= ($class_filter==$cl['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cl['name']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
        <?php endif; ?>

        <!-- Contacts List -->
        <div class="contacts-list" id="contactsList">
            <?php if(empty($recipients_data)): ?>
                <div style="padding:3rem 1.5rem;text-align:center;color:#94a3b8;">
                    <i class="bi bi-people" style="font-size:2rem;opacity:.3;display:block;margin-bottom:.5rem;"></i>
                    No contacts found.
                </div>
            <?php else:
                foreach($recipients_data as $r):
                    $rid   = (int)$r['id'];
                    $unrd  = $unread_map[$rid] ?? 0;
                    $lm    = $lastmsg_map[$rid] ?? null;
                    $preview = '';
                    $lm_time = '';
                    if($lm) {
                        switch($lm['msg_type']) {
                            case 'image': $preview = '<i class="bi bi-image"></i> Image'; break;
                            case 'file':  $preview = '<i class="bi bi-paperclip"></i> File'; break;
                            case 'audio': $preview = '<i class="bi bi-mic-fill"></i> Voice message'; break;
                            default:      $preview = htmlspecialchars(mb_substr($lm['message'] ?? '', 0, 40)); break;
                        }
                        $lm_time = date('H:i', strtotime($lm['created_at']));
                    }
            ?>
            <a href="?chat=<?= $rid ?><?= $class_filter ? "&class_id=$class_filter" : '' ?>"
               class="contact-item <?= ($active_rec == $rid) ? 'active' : '' ?>"
               data-name="<?= strtolower(htmlspecialchars($r['first_name'].' '.$r['last_name'])) ?>">
                <div class="contact-avatar" style="background:<?= $unrd > 0 ? 'var(--blue-light)' : '#f1f5f9' ?>;">
                    <?php if($r['photo_path']): ?>
                        <img src="<?= htmlspecialchars($r['photo_path']) ?>" alt="">
                    <?php else: ?>
                        <?= strtoupper(substr($r['first_name'],0,1)) ?>
                    <?php endif; ?>
                    <?php if($unrd > 0): ?>
                        <div class="unread-badge" id="badge-<?= $rid ?>"><?= $unrd ?></div>
                    <?php else: ?>
                        <div class="unread-badge" id="badge-<?= $rid ?>" style="display:none;"><?= $unrd ?></div>
                    <?php endif; ?>
                </div>
                <div class="contact-info">
                    <div class="contact-name"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></div>
                    <div class="contact-preview" id="preview-<?= $rid ?>"><?= $preview ?></div>
                </div>
                <?php if($lm_time): ?>
                <div class="contact-meta">
                    <span class="contact-time" id="time-<?= $rid ?>"><?= $lm_time ?></span>
                </div>
                <?php endif; ?>
            </a>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- ═══ CHAT AREA ══════════════════════════════════════════ -->
    <div class="chat-area">
        <?php if($active_rec && $active_user_data): ?>

        <!-- Chat Header -->
        <div class="chat-header">
            <div class="chat-header-left">
                <div class="chat-header-avatar">
                    <?php if($active_user_data['photo_path']): ?>
                        <img src="<?= htmlspecialchars($active_user_data['photo_path']) ?>" alt="">
                    <?php else: ?>
                        <?= strtoupper(substr($active_user_data['first_name'],0,1)) ?>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="chat-header-name"><?= htmlspecialchars($active_user_data['first_name'].' '.$active_user_data['last_name']) ?></div>
                    <div class="chat-header-sub">
                        <i class="bi bi-circle-fill" style="font-size:.45rem;color:#10b981;"></i>
                        <?= ucfirst($active_user_data['role']) ?>
                    </div>
                </div>
            </div>
            <div class="secure-badge">
                <i class="bi bi-shield-lock-fill"></i> Secure Channel
            </div>
        </div>

        <!-- Messages -->
        <div class="chat-messages" id="chatMessages">
            <?php
            $prev_date = '';
            foreach($chat_messages as $m):
                $is_mine  = ($m['sender_id'] == $me);
                $msg_date = date('M d, Y', strtotime($m['created_at']));
                $msg_time = date('H:i', strtotime($m['created_at']));
                $type     = $m['msg_type'] ?? 'text';

                if($msg_date !== $prev_date):
                    $prev_date = $msg_date;
            ?>
            <div class="date-sep"><?= $msg_date ?></div>
            <?php endif; ?>

            <div class="msg-row <?= $is_mine ? 'mine' : 'theirs' ?>" id="msg-<?= $m['id'] ?>">
                <div class="bubble <?= $type === 'audio' ? 'has-audio' : '' ?>">
                    <?php if(!empty($m['is_deleted'])): ?>
                        <div class="deleted-msg">
                            <i class="bi bi-slash-circle"></i> This message was deleted
                        </div>
                    <?php else: ?>
                        <?php if($type === 'image'): ?>
                            <img src="<?= htmlspecialchars($m['file_path']) ?>"
                                 class="msg-image" onclick="openLightbox(this.src)" alt="Image">
                        <?php elseif($type === 'file'): ?>
                            <div class="msg-file">
                                <?php
                                $ext = strtolower(pathinfo($m['file_path'] ?? '', PATHINFO_EXTENSION));
                                $iconMap = [
                                    'pdf'  => 'bi-file-earmark-pdf',
                                    'doc'  => 'bi-file-earmark-word', 'docx' => 'bi-file-earmark-word',
                                    'xls'  => 'bi-file-earmark-excel', 'xlsx' => 'bi-file-earmark-excel',
                                    'ppt'  => 'bi-file-earmark-slides', 'pptx' => 'bi-file-earmark-slides',
                                    'txt'  => 'bi-file-earmark-text',
                                    'zip'  => 'bi-file-earmark-zip', 'rtf' => 'bi-file-earmark-richtext'
                                ];
                                $icon = isset($iconMap[$ext]) ? $iconMap[$ext] : 'bi-file-earmark';
                                $fname_display = basename($m['file_path'] ?? 'File');
                                ?>
                                <i class="bi <?= $icon ?> msg-file-icon"></i>
                                <div class="msg-file-info">
                                    <div class="msg-file-name"><?= htmlspecialchars($fname_display) ?></div>
                                </div>
                                <a href="<?= htmlspecialchars($m['file_path']) ?>" download class="msg-file-btn" target="_blank">
                                    <i class="bi bi-download"></i> Save
                                </a>
                            </div>
                        <?php elseif($type === 'audio'): ?>
                            <div class="msg-audio">
                                <i class="bi bi-mic-fill" <?= $is_mine ? 'style="color:#2563eb"' : '' ?>></i>
                                <audio controls src="<?= htmlspecialchars($m['file_path']) ?>"></audio>
                            </div>
                        <?php else: ?>
                            <span class="msg-text-content"><?= nl2br(htmlspecialchars($m['message'] ?? '')) ?></span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="msg-time" style="display:flex; align-items:center; justify-content:flex-end; gap:4px;">
                        <?= $msg_time ?>
                        <?php if(!empty($m['is_edited']) && empty($m['is_deleted'])): ?>
                            <span class="edited-tag">(edited)</span>
                        <?php endif; ?>
                        <?php if($is_mine): ?>
                            <i class="bi bi-check2<?= $m['is_read'] ? '-all text-info' : ' opacity-50' ?> read-tick <?= $m['is_read'] ? 'read' : '' ?>"></i>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if($is_mine && empty($m['is_deleted'])): ?>
                <div class="msg-actions">
                    <?php if($type === 'text'): ?>
                    <button class="action-btn" onclick="enterEditMode(<?= $m['id'] ?>)" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <?php endif; ?>
                    <button class="action-btn del" onclick="deleteMessage(<?= $m['id'] ?>)" title="Delete for everyone">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <?php if(empty($chat_messages)): ?>
            <div style="margin:auto;text-align:center;color:#94a3b8;padding:3rem;">
                <i class="bi bi-chat-heart" style="font-size:2.5rem;opacity:.3;display:block;margin-bottom:.75rem;"></i>
                <p style="font-size:.875rem;">No messages yet. Say hello!</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Input Area -->
        <div class="chat-input-area">
            <!-- Attachment Preview -->
            <div id="preview-strip" style="display:none;align-items:center;">
                <img id="preview-img" src="" alt="" style="display:none;">
                <i class="bi bi-file-earmark" id="preview-file-icon" style="font-size:1.8rem;color:#64748b;display:none;"></i>
                <span id="preview-name" style="flex:1;margin-left:.6rem;font-size:.8rem;font-weight:600;color:#1e293b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                <button id="preview-clear" onclick="clearAttachment()" style="background:none;border:none;color:#ef4444;font-size:1.1rem;cursor:pointer;">
                    <i class="bi bi-x-circle-fill"></i>
                </button>
            </div>

            <!-- Recording Indicator -->
            <div id="record-indicator" style="display:none;align-items:center;gap:.6rem;color:#ef4444;font-weight:600;font-size:.8rem;background:#fef2f2;border:1px solid #fecaca;border-radius:2rem;padding:.4rem 1rem;margin-bottom:.6rem;">
                <div class="rec-dot"></div>
                Recording... <span id="rec-timer">0:00</span>
                <button onclick="cancelRecording()" style="margin-left:auto;background:none;border:none;color:#ef4444;cursor:pointer;font-size:.8rem;font-weight:700;">Cancel</button>
            </div>

            <!-- Edit Mode Overlay -->
            <div class="edit-overlay" id="edit-overlay">
                <div class="edit-info">
                    <i class="bi bi-pencil-fill"></i> Editing Message
                </div>
                <button class="edit-cancel" onclick="cancelEditMode()">
                    <i class="bi bi-x-circle-fill"></i>
                </button>
            </div>

            <div class="input-row" style="position:relative;">
                <div id="emoji-container">
                    <emoji-picker></emoji-picker>
                </div>

                <!-- Emoji Picker -->
                <button class="input-attach-btn" id="emojiBtn" title="Emojis">
                    <i class="bi bi-emoji-smile"></i>
                </button>

                <!-- File picker -->
                <label for="fileInput" class="input-attach-btn" title="Attach file or image">
                    <i class="bi bi-paperclip"></i>
                </label>
                <input type="file" id="fileInput" style="display:none;" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rtf">

                <!-- Voice record -->
                <button class="input-attach-btn" id="recordBtn" title="Hold to record voice message (tap to start/stop)">
                    <i class="bi bi-mic-fill"></i>
                </button>

                <!-- Text input -->
                <textarea id="msg-input" placeholder="Type a message..." rows="1"></textarea>

                <!-- Send button -->
                <button class="send-btn" id="sendBtn" title="Send">
                    <i class="bi bi-send-fill" id="sendBtnIcon"></i>
                </button>
            </div>
        </div>

        <?php else: ?>
        <!-- Empty welcome state -->
        <div class="chat-empty">
            <div class="chat-empty-icon">
                <i class="bi bi-chat-right-dots-fill"></i>
            </div>
            <h4>Campus Communication Hub</h4>
            <p>Select a contact from the directory to send messages, share files, or leave voice notes.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── IMAGE LIGHTBOX ────────────────────────────────────── -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <img id="lightbox-img" src="" alt="Preview">
</div>

<!-- ── SCRIPTS ─────────────────────────────────────────────── -->
<script>
// ══ Constants ═══════════════════════════════════════════════
const ME          = <?= $me ?>;
const RECEIVER_ID = <?= $active_rec ?>;
const POLL_INTERVAL = 5000; // ms

// ══ Scroll to bottom ════════════════════════════════════════
const chatMessages = document.getElementById('chatMessages');
function scrollBottom(smooth = false) {
    if (!chatMessages) return;
    chatMessages.scrollTo({ top: chatMessages.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
}
scrollBottom();

// ══ Auto-grow textarea ══════════════════════════════════════
const msgInput = document.getElementById('msg-input');
if (msgInput) {
    msgInput.addEventListener('input', () => {
        msgInput.style.height = 'auto';
        msgInput.style.height = Math.min(msgInput.scrollHeight, 120) + 'px';
    });
    msgInput.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });
}

// ══ Contact search ═══════════════════════════════════════════
document.getElementById('contactSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.contact-item').forEach(el => {
        el.style.display = el.dataset.name?.includes(q) ? '' : 'none';
    });
});

// ══ Lightbox ════════════════════════════════════════════════
function openLightbox(src) {
    document.getElementById('lightbox-img').src = src;
    document.getElementById('lightbox').classList.add('open');
}
function closeLightbox() {
    document.getElementById('lightbox').classList.remove('open');
}

// ══ Attachment handling ══════════════════════════════════════
let selectedFile = null;
const fileInput = document.getElementById('fileInput');

if (fileInput) {
    fileInput.addEventListener('change', () => {
        const f = fileInput.files[0];
        if (!f) return;

        if (f.size > 10 * 1024 * 1024) {
            alert('File is too large. Maximum size is 10 MB.');
            fileInput.value = '';
            return;
        }
        selectedFile = f;
        showPreview(f);
    });
}

function showPreview(file) {
    const strip = document.getElementById('preview-strip');
    const img   = document.getElementById('preview-img');
    const icon  = document.getElementById('preview-file-icon');
    const name  = document.getElementById('preview-name');

    strip.style.display = 'flex';
    name.textContent    = file.name;

    if (file.type.startsWith('image/')) {
        img.src           = URL.createObjectURL(file);
        img.style.display = 'block';
        icon.style.display = 'none';
    } else {
        img.style.display  = 'none';
        icon.style.display = 'block';
        icon.style.color   = '#64748b';
        icon.style.fontSize = '1.8rem';

        // Set icon based on extension
        const ext = file.name.split('.').pop().toLowerCase();
        let iconClass = 'bi-file-earmark';
        
        const iconMap = {
            pdf:  'bi-file-earmark-pdf',
            doc:  'bi-file-earmark-word', docx: 'bi-file-earmark-word',
            xls:  'bi-file-earmark-excel', xlsx: 'bi-file-earmark-excel',
            ppt:  'bi-file-earmark-slides', pptx: 'bi-file-earmark-slides',
            txt:  'bi-file-earmark-text',
            zip:  'bi-file-earmark-zip',  rtf:  'bi-file-earmark-richtext'
        };
        
        icon.className = 'bi ' + (iconMap[ext] || 'bi-file-earmark');
    }
}
function clearAttachment() {
    selectedFile = null;
    if (fileInput) fileInput.value = '';
    document.getElementById('preview-strip').style.display = 'none';
    document.getElementById('preview-img').src = '';
}

// ══ Voice Recording ══════════════════════════════════════════
let mediaRecorder  = null;
let audioChunks    = [];  // accumulate ALL data events before creating Blob
let recTimerInt    = null;
let recSeconds     = 0;
let isRecording    = false;
let recordingStream = null; // keep reference to stop tracks

const recordBtn = document.getElementById('recordBtn');
if (recordBtn) {
    recordBtn.addEventListener('click', () => {
        if (!isRecording) startRecording();
        else stopRecording();
    });
}

async function startRecording() {
    if (!navigator.mediaDevices?.getUserMedia) {
        alert('Voice recording requires HTTPS or localhost. Please check your server.');
        return;
    }
    try {
        recordingStream = await navigator.mediaDevices.getUserMedia({ audio: true });

        // Pick the best supported MIME type
        const mimeType = [
            'audio/webm;codecs=opus',
            'audio/webm',
            'audio/ogg;codecs=opus',
            'audio/ogg',
        ].find(m => MediaRecorder.isTypeSupported(m)) || '';

        mediaRecorder = mimeType
            ? new MediaRecorder(recordingStream, { mimeType })
            : new MediaRecorder(recordingStream);

        audioChunks = [];

        // CRITICAL: collect every chunk as it arrives
        mediaRecorder.ondataavailable = (e) => {
            if (e.data && e.data.size > 0) audioChunks.push(e.data);
        };

        // onstop fires AFTER the last ondataavailable — safe to build Blob here
        mediaRecorder.onstop = () => {
            const usedMime = mediaRecorder.mimeType || 'audio/webm';
            const blob = new Blob(audioChunks, { type: usedMime });

            // Determine extension: prefer .ogg for Ogg, else .webm
            const ext = usedMime.includes('ogg') ? 'ogg' : 'webm';
            const fileName = `voice-${Date.now()}.${ext}`;

            selectedFile = new File([blob], fileName, { type: usedMime });

            // Stop microphone tracks
            recordingStream.getTracks().forEach(t => t.stop());
            recordingStream = null;

            isRecording = false;
            clearInterval(recTimerInt);

            // Show audio preview in strip
            showAudioPreview(selectedFile, recSeconds);

            // Reset button UI
            document.getElementById('record-indicator').style.display = 'none';
            if (recordBtn) {
                recordBtn.classList.remove('recording');
                recordBtn.innerHTML = '<i class="bi bi-mic-fill"></i>';
            }
        };

        // Request data every 250ms — smaller chunks = more reliable final chunk
        mediaRecorder.start(250);
        isRecording = true;
        recSeconds  = 0;

        if (recordBtn) {
            recordBtn.classList.add('recording');
            recordBtn.innerHTML = '<i class="bi bi-stop-fill"></i>';
        }
        document.getElementById('record-indicator').style.display = 'flex';
        document.getElementById('rec-timer').textContent = '0:00';

        recTimerInt = setInterval(() => {
            recSeconds++;
            const m = Math.floor(recSeconds / 60);
            const s = recSeconds % 60;
            document.getElementById('rec-timer').textContent =
                `${m}:${s.toString().padStart(2, '0')}`;
            if (recSeconds >= 120) stopRecording(); // 2-min limit
        }, 1000);

    } catch (err) {
        isRecording = false;
        alert('Could not access microphone: ' + err.message);
    }
}

function stopRecording() {
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        // Request a final data chunk before stopping
        mediaRecorder.requestData();
        mediaRecorder.stop();
        // isRecording + clearInterval handled inside onstop
    }
}

function cancelRecording() {
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        // Suppress onstop side-effects by replacing handler
        mediaRecorder.onstop = null;
        mediaRecorder.ondataavailable = null;
        mediaRecorder.stop();
    }
    if (recordingStream) {
        recordingStream.getTracks().forEach(t => t.stop());
        recordingStream = null;
    }
    isRecording  = false;
    selectedFile = null;
    audioChunks  = [];
    clearInterval(recTimerInt);

    document.getElementById('record-indicator').style.display = 'none';
    document.getElementById('preview-strip').style.display = 'none';
    if (recordBtn) {
        recordBtn.classList.remove('recording');
        recordBtn.innerHTML = '<i class="bi bi-mic-fill"></i>';
    }
}

// Show audio preview in the attachment strip with a waveform look
function showAudioPreview(file, durationSecs) {
    const strip = document.getElementById('preview-strip');
    const img   = document.getElementById('preview-img');
    const icon  = document.getElementById('preview-file-icon');
    const name  = document.getElementById('preview-name');

    // Hide image, show mic icon
    img.style.display  = 'none';
    icon.className     = 'bi bi-mic-fill';
    icon.style.display = 'block';
    icon.style.color   = '#2563eb';
    icon.style.fontSize = '1.6rem';

    const dur = durationSecs > 0
        ? `${Math.floor(durationSecs/60)}:${(durationSecs%60).toString().padStart(2,'0')}`
        : '';
    name.textContent = 'Voice message' + (dur ? '  (' + dur + ')' : '');
    strip.style.display = 'flex';
}

// ══ Send Message (AJAX) ══════════════════════════════════════
document.getElementById('sendBtn')?.addEventListener('click', sendMessage);

function sendMessage() {
    if (!RECEIVER_ID) return;

    // If still recording, stop first then send after onstop fires
    if (isRecording) {
        stopRecording();
        // onstop will fire async; wait for it then auto-send
        const waitForStop = setInterval(() => {
            if (!isRecording && selectedFile) {
                clearInterval(waitForStop);
                doSend();
            }
        }, 100);
        return;
    }

    doSend();
}

function doSend() {
    const text    = msgInput ? msgInput.value.trim() : '';
    const hasFile = !!selectedFile;
    if (!text && !hasFile) return;

    const sendBtn = document.getElementById('sendBtn');
    if (sendBtn) sendBtn.disabled = true;

    const fd = new FormData();
    fd.append('receiver_id', RECEIVER_ID);
    fd.append('message', text);
    if (hasFile) fd.append('file', selectedFile);

    fetch('api/msg_send.php', { method: 'POST', body: fd })
        .then(async r => {
            const text = await r.text();
            try {
                return JSON.parse(text);
            } catch(e) {
                // Not JSON - probably a PHP error or migration warning
                throw new Error(text.substring(0, 200) || 'Server returned an empty or invalid response.');
            }
        })
        .then(data => {
            if (data.success) {
                appendMessage(data.msg);
                if (msgInput) { msgInput.value = ''; msgInput.style.height = 'auto'; }
                clearAttachment();
                scrollBottom(true);
            } else {
                alert(data.error || 'Failed to send message.');
            }
        })
        .catch(err => {
            console.error('Send Error:', err);
            alert('Error: ' + err.message);
        })
        .finally(() => {
            if (sendBtn) sendBtn.disabled = false;
        });
}

function appendMessage(msg) {
    const now  = new Date();
    const time = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');

    // ── Build content per type ──────────────────────────
    // NOTE: avoid const/let declarations directly inside switch cases
    // (syntax error in some engines). Use a function instead.
    let content = buildMsgContent(msg);

    const bubble = `
        <div class="msg-row mine" id="msg-${msg.id}">
            <div class="bubble ${msg.msg_type === 'audio' ? 'has-audio' : ''}">
                ${content}
                <div class="msg-time">
                    ${time}
                    <i class="bi bi-check2 ms-1 read-tick opacity-50"></i>
                </div>
            </div>
        </div>`;

    chatMessages?.insertAdjacentHTML('beforeend', bubble);
}

function buildMsgContent(msg) {
    const type = msg.msg_type || 'text';

    if (type === 'image') {
        return `<img src="${msg.file_path}" class="msg-image" onclick="openLightbox(this.src)" alt="Image">`;
    }

    if (type === 'file') {
        const ext      = (msg.file_path || '').split('.').pop().toLowerCase();
        const iconMap  = {
            pdf: 'bi-file-earmark-pdf',
            doc: 'bi-file-earmark-word', docx: 'bi-file-earmark-word',
            xls: 'bi-file-earmark-excel', xlsx: 'bi-file-earmark-excel',
            txt: 'bi-file-earmark-text'
        };
        const ico      = iconMap[ext] || 'bi-file-earmark';
        const fname    = msg.file_name || (msg.file_path || '').split('/').pop();
        return `
            <div class="msg-file">
                <i class="bi ${ico} msg-file-icon"></i>
                <div class="msg-file-info">
                    <div class="msg-file-name">${fname}</div>
                </div>
                <a href="${msg.file_path}" download class="msg-file-btn" target="_blank">
                    <i class="bi bi-download"></i> Save
                </a>
            </div>`;
    }

    if (type === 'audio') {
        // Use a blob URL if we still have selectedFile in memory (instant playback)
        // Otherwise fall back to the server path
        const src = msg.file_path || '';
        return `
            <div class="msg-audio">
                <i class="bi bi-mic-fill" style="color:var(--blue);"></i>
                <audio controls src="${src}"></audio>
            </div>`;
    }

    // Default: text
    return (msg.message || '').replace(/\n/g, '<br>');
}

// ── Emojis, Edit & Delete ──────────────────────────────
let editingMsgId = null;

// Emoji Picker Initialization
const emojiBtn = document.getElementById('emojiBtn');
const emojiContainer = document.getElementById('emoji-container');
const picker = document.querySelector('emoji-picker');

if (emojiBtn && emojiContainer) {
    emojiBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        emojiContainer.style.display = (emojiContainer.style.display === 'block') ? 'none' : 'block';
    });
    document.addEventListener('click', (e) => {
        if (!emojiContainer.contains(e.target) && e.target !== emojiBtn) {
            emojiContainer.style.display = 'none';
        }
    });
}
if (picker) {
    picker.addEventListener('emoji-click', event => {
        const emoji = event.detail.unicode;
        const start = msgInput.selectionStart;
        const end = msgInput.selectionEnd;
        const text = msgInput.value;
        msgInput.value = text.substring(0, start) + emoji + text.substring(end);
        msgInput.focus();
        msgInput.selectionStart = msgInput.selectionEnd = start + emoji.length;
        // Trigger resize
        msgInput.dispatchEvent(new Event('input'));
    });
}

// Edit Mode Logic
function enterEditMode(msgId) {
    const bubble = document.querySelector(`#msg-${msgId} .msg-text-content`);
    if (!bubble) return;

    editingMsgId = msgId;
    msgInput.value = bubble.innerText.trim();
    msgInput.focus();
    msgInput.dispatchEvent(new Event('input'));

    document.getElementById('edit-overlay').style.display = 'flex';
    document.getElementById('sendBtnIcon').className = 'bi bi-check-lg';
    document.getElementById('sendBtn').title = 'Save Changes';
    
    // Close emoji if open
    if (emojiContainer) emojiContainer.style.display = 'none';
}

function cancelEditMode() {
    editingMsgId = null;
    msgInput.value = '';
    msgInput.style.height = 'auto';
    document.getElementById('edit-overlay').style.display = 'none';
    document.getElementById('sendBtnIcon').className = 'bi bi-send-fill';
    document.getElementById('sendBtn').title = 'Send';
}

// Delete Logic
function deleteMessage(msgId) {
    if (!confirm('Are you sure you want to delete this message for everyone?')) return;

    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('msg_id', msgId);

    fetch('api/msg_action.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const bubble = document.querySelector(`#msg-${msgId} .bubble`);
                if (bubble) {
                    bubble.innerHTML = `<div class="deleted-msg"><i class="bi bi-slash-circle"></i> This message was deleted</div>`;
                }
                const actions = document.querySelector(`#msg-${msgId} .msg-actions`);
                if (actions) actions.remove();
            } else {
                alert(data.error || 'Failed to delete message.');
            }
        });
}

// ══ Send Message (Modified for Edit) ════════════════════════
function doSend() {
    const text    = msgInput ? msgInput.value.trim() : '';
    const hasFile = !!selectedFile;
    if (!text && !hasFile) return;

    // Handle Edit Mode
    if (editingMsgId) {
        saveEdit(editingMsgId, text);
        return;
    }

    const sendBtn = document.getElementById('sendBtn');
    if (sendBtn) sendBtn.disabled = true;

    const fd = new FormData();
    fd.append('receiver_id', RECEIVER_ID);
    fd.append('message', text);
    if (hasFile) fd.append('file', selectedFile);

    fetch('api/msg_send.php', { method: 'POST', body: fd })
        .then(async r => {
            const text = await r.text();
            try { return JSON.parse(text); } catch(e) { throw new Error(text.substring(0, 200)); }
        })
        .then(data => {
            if (data.success) {
                appendMessage(data.msg);
                if (msgInput) { msgInput.value = ''; msgInput.style.height = 'auto'; }
                clearAttachment();
                scrollBottom(true);
            } else {
                alert(data.error || 'Failed to send message.');
            }
        })
        .finally(() => { if (sendBtn) sendBtn.disabled = false; });
}

function saveEdit(msgId, text) {
    const fd = new FormData();
    fd.append('action', 'edit');
    fd.append('msg_id', msgId);
    fd.append('message', text);

    fetch('api/msg_action.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const textEl = document.querySelector(`#msg-${msgId} .msg-text-content`);
                if (textEl) textEl.innerText = text;
                
                // Add edited tag if not there
                const timeEl = document.querySelector(`#msg-${msgId} .msg-time`);
                if (timeEl && !timeEl.querySelector('.edited-tag')) {
                    timeEl.insertAdjacentHTML('afterbegin', '<span class="edited-tag">(edited)</span>');
                }
                cancelEditMode();
            } else {
                alert(data.error || 'Failed to save changes.');
            }
        });
}

// ══ AJAX Polling (Updated for Edit/Delete) ══════════════════
function pollUnread() {
    const url = `api/msg_poll.php?with=${RECEIVER_ID}&mark_read=1`;
    fetch(url)
        .then(r => r.json())
        .then(data => {
            updateBadges(data);
            syncMessages(data.current_chat || []);
        })
        .catch(() => {});
}

function syncMessages(msgs) {
    if (!msgs.length) return;
    msgs.forEach(m => {
        const el = document.getElementById(`msg-${m.id}`);
        if (!el) {
            // New message from them
            if (parseInt(m.sender_id) === RECEIVER_ID) {
                appendTheirs(m);
            }
            return;
        }

        // Check for Deleted state change
        if (m.is_deleted) {
            const bubble = el.querySelector('.bubble');
            if (bubble && !bubble.querySelector('.deleted-msg')) {
                bubble.innerHTML = `<div class="deleted-msg"><i class="bi bi-slash-circle"></i> This message was deleted</div>`;
                const actions = el.querySelector('.msg-actions');
                if (actions) actions.remove();
            }
        }

        // Check for Edit state change
        if (m.is_edited && !m.is_deleted) {
            const textEl = el.querySelector('.msg-text-content');
            if (textEl && textEl.innerText !== m.message) {
                textEl.innerText = m.message;
                const timeEl = el.querySelector('.msg-time');
                if (timeEl && !timeEl.querySelector('.edited-tag')) {
                    timeEl.insertAdjacentHTML('afterbegin', '<span class="edited-tag">(edited)</span>');
                }
            }
        }
    });
}

function appendTheirs(m) {
    const date = new Date(m.created_at);
    const time = date.getHours().toString().padStart(2,'0') + ':' + date.getMinutes().toString().padStart(2,'0');
    const content = buildMsgContent(m);
    const html = `
        <div class="msg-row theirs" id="msg-${m.id}">
            <div class="bubble ${m.msg_type === 'audio' ? 'has-audio' : ''}">
                ${content}
                <div class="msg-time">${time}</div>
            </div>
        </div>`;
    chatMessages?.insertAdjacentHTML('beforeend', html);
    scrollBottom(true);
}

function appendMessage(msg) {
    const now  = new Date();
    const time = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
    const content = buildMsgContent(msg);

    const html = `
        <div class="msg-row mine" id="msg-${msg.id}">
            <div class="bubble ${msg.msg_type === 'audio' ? 'has-audio' : ''}">
                ${content}
                <div class="msg-time">
                    ${time}
                    <i class="bi bi-check2 ms-1 read-tick opacity-50"></i>
                </div>
            </div>
            <div class="msg-actions">
                ${msg.msg_type === 'text' ? `<button class="action-btn" onclick="enterEditMode(${msg.id})"><i class="bi bi-pencil"></i></button>` : ''}
                <button class="action-btn del" onclick="deleteMessage(${msg.id})"><i class="bi bi-trash"></i></button>
            </div>
        </div>`;
    chatMessages?.insertAdjacentHTML('beforeend', html);
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
