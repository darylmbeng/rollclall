<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    header('Location: auth.php');
    exit;
}

$user_session = $_SESSION['user'];
$user_id      = $user_session['id'];

$stmt = $conn->prepare(
    "SELECT u.*, s.name as school_name, s.motto, s.location, s.education_type,
            s.region, s.logo_path as school_logo
     FROM users u
     LEFT JOIN schools s ON u.school_id = s.id
     WHERE u.id = ?"
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();

if (!$current_user) { session_destroy(); header('Location: auth.php'); exit; }

$dash_success = '';
$dash_error   = '';

// ── POST Actions ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'start_period' && isset($_POST['subject_class_id'])) {
        $parts = explode('-', $_POST['subject_class_id']);
        if (count($parts) === 2) {
            $sid = (int)$parts[0];
            $cid = (int)$parts[1];
            $date  = date('Y-m-d');
            $start = $_POST['start_time'] ?: date('H:i:s');
            $end   = $_POST['end_time'] ?: date('H:i:s', strtotime('+1 hour'));
            
            $stmt  = $conn->prepare("INSERT INTO periods (class_id, subject_id, teacher_id, date, start_time, end_time, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
            $stmt->bind_param('iiisss', $cid, $sid, $current_user['id'], $date, $start, $end);
            if ($stmt->execute()) {
                $_SESSION['active_period_id'] = $conn->insert_id;
                $dash_success = 'Class session started successfully!';
            } else {
                $dash_error = 'Failed to start institutional session.';
            }
        }
    }
    if ($_POST['action'] === 'end_period' && isset($_SESSION['active_period_id'])) {
        $pid = (int)$_SESSION['active_period_id'];
        $end = date('H:i:s');
        $stmt = $conn->prepare("UPDATE periods SET end_time = ?, status = 'completed' WHERE id = ?");
        $stmt->bind_param('si', $end, $pid);
        if ($stmt->execute()) {
            $p_data = $conn->query("SELECT class_id FROM periods WHERE id = $pid")->fetch_assoc();
            $cid    = $p_data['class_id'];
            $conn->query("INSERT INTO attendance (period_id, student_id, status)
                          SELECT $pid, s.id, 'absent' FROM students s
                          WHERE s.class_id = $cid
                          AND s.id NOT IN (SELECT student_id FROM attendance WHERE period_id = $pid)");
            unset($_SESSION['active_period_id']);
            $dash_success = 'Class ended. Absent students marked automatically.';
        }
    }
    if ($_POST['action'] === 'delete_period' && isset($_SESSION['active_period_id'])) {
        $pid = (int)$_SESSION['active_period_id'];
        $conn->query("DELETE FROM attendance WHERE period_id = $pid");
        $conn->query("DELETE FROM periods WHERE id = $pid");
        unset($_SESSION['active_period_id']);
        $dash_success = 'Class session cancelled and deleted completely.';
    }
}

// ── Data queries ────────────────────────────────────────────
$assignments = $conn->query(
    "SELECT cs.*, c.name AS class_name, s.name AS subject_name, s.code
     FROM class_subjects cs
     JOIN classes c ON cs.class_id = c.id
     JOIN subjects s ON cs.subject_id = s.id
     WHERE cs.teacher_id = " . (int)$current_user['id']
);

$active_period = null;
if (isset($_SESSION['active_period_id'])) {
    $pid = (int)$_SESSION['active_period_id'];
    $active_period = $conn->query(
        "SELECT p.*, c.name AS class_name, s.name AS subject_name
         FROM periods p
         JOIN classes c ON p.class_id = c.id
         JOIN subjects s ON p.subject_id = s.id
         WHERE p.id = $pid AND p.status = 'active'"
    )->fetch_assoc();
    
    // If period is no longer active, clear the session
    if (!$active_period) {
        unset($_SESSION['active_period_id']);
    }
}

// Stats
$total_assignments = $assignments->num_rows;
$total_students    = $conn->query(
    "SELECT COUNT(DISTINCT s.id) FROM students s
     JOIN class_subjects cs ON s.class_id = cs.class_id
     WHERE cs.teacher_id = " . (int)$current_user['id']
)->fetch_row()[0] ?? 0;

$today_periods = $conn->query(
    "SELECT COUNT(*) FROM periods WHERE teacher_id = {$current_user['id']} AND date = CURDATE()"
)->fetch_row()[0] ?? 0;

$present_today = $conn->query(
    "SELECT COUNT(*) FROM attendance a
     JOIN periods p ON a.period_id = p.id
     WHERE p.teacher_id = {$current_user['id']} AND p.date = CURDATE() AND a.status = 'present'"
)->fetch_row()[0] ?? 0;

// Notifications
$notifications = $conn->query(
    "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 8"
);

// Unread messages count
$unread_msgs = 0;
$um_cols = [];
$um_res  = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'");
if ($um_res) { while ($c = $um_res->fetch_row()) $um_cols[] = $c[0]; }
if (in_array('is_read', $um_cols)) {
    $unread_msgs = $conn->query("SELECT COUNT(*) FROM messages WHERE receiver_id = $user_id AND is_read = 0")->fetch_row()[0] ?? 0;
}

// Recent attendance history (last 5 sessions by teacher)
$recent_sessions = $conn->query(
    "SELECT p.id, p.date, p.start_time, p.end_time, p.status,
            c.name AS class_name, s.name AS subject_name,
            COUNT(CASE WHEN a.status='present' THEN 1 END) AS present_count,
            COUNT(CASE WHEN a.status='absent'  THEN 1 END) AS absent_count
     FROM periods p
     LEFT JOIN classes c ON p.class_id = c.id
     LEFT JOIN subjects s ON p.subject_id = s.id
     LEFT JOIN attendance a ON a.period_id = p.id
     WHERE p.teacher_id = {$current_user['id']}
     GROUP BY p.id
     ORDER BY p.date DESC, p.start_time DESC
     LIMIT 10"
);

$assignments->data_seek(0); // reset pointer after counting
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Portal — <?= htmlspecialchars($current_user['first_name'].' '.$current_user['last_name']) ?></title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
    /* ── RESET & ROOT ─────────────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
        --navy:      #0f172a;
        --navy2:     #1e293b;
        --blue:      #2563eb;
        --blue-l:    #dbeafe;
        --blue-d:    #1d4ed8;
        --emerald:   #10b981;
        --amber:     #f59e0b;
        --rose:      #ef4444;
        --side-w:    260px;
        --top-h:     70px;
        --radius:    14px;
        --tr:        0.25s ease;
        --bg-page:   #f0f4ff;
        --bg-card:   #ffffff;
        --bg-panel:  #ffffff;
        --border-clr:#e5eaf5;
        --txt-main:  #0f172a;
        --txt-muted: #64748b;
    }
    [data-theme="dark"] {
        --navy:      #020617;
        --navy2:     #0f172a;
        --bg-page:   #020617;
        --bg-card:   #0f172a;
        --bg-panel:  #0f172a;
        --border-clr:rgba(255,255,255,.08);
        --txt-main:  #f8fafc;
        --txt-muted: #94a3b8;
        --blue-l:    rgba(37,99,235,.15);
    }
    html, body { height: 100%; }
    body {
        font-family: 'Inter', sans-serif;
        background: var(--bg-page);
        display: flex;
        overflow-x: hidden;
        color: var(--txt-main);
        transition: background .3s, color .3s;
    }

    /* ════════════════════════════════════════════════════════
       SIDEBAR
    ════════════════════════════════════════════════════════ */
    .sidebar {
        width: var(--side-w);
        background: var(--navy);
        height: 100vh;
        position: fixed;
        top: 0; left: 0;
        display: flex; flex-direction: column;
        z-index: 1050;
        transition: transform var(--tr);
        overflow-y: auto;
    }
    
    @media (max-width: 992px) {
        .sidebar { transform: translateX(-100%); }
        .sidebar.active { transform: translateX(0); }
        .main-wrap { margin-left: 0 !important; }
        .sidebar-overlay { 
            display: none; position: fixed; inset: 0; 
            background: rgba(0,0,0,0.5); z-index: 1040; 
        }
        .sidebar-overlay.active { display: block; }
    }

    /* Brand */
    .sb-brand {
        display: flex; align-items: center; gap: .7rem;
        padding: 1.4rem 1.3rem 1rem;
        border-bottom: 1px solid rgba(255,255,255,.06);
    }
    .sb-logo {
        width: 38px; height: 38px; border-radius: 10px;
        background: var(--blue);
        display: flex; align-items: center; justify-content: center;
        color: white; font-size: 1.2rem;
        box-shadow: 0 4px 12px rgba(37,99,235,.4);
        overflow: hidden; flex-shrink: 0;
    }
    .sb-logo img { width: 100%; height: 100%; object-fit: contain; }
    .sb-title { color: white; font-size: 1.15rem; font-weight: 800; letter-spacing: -.5px; line-height: 1; }
    .sb-sub   { color: #64748b; font-size: .65rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; margin-top: 2px; }

    /* Profile card in sidebar */
    .sb-profile {
        margin: 1rem;
        background: rgba(255,255,255,.04);
        border: 1px solid rgba(255,255,255,.07);
        border-radius: var(--radius);
        padding: .9rem;
        display: flex; align-items: center; gap: .75rem;
    }
    .sb-avatar {
        width: 42px; height: 42px; border-radius: 12px;
        background: linear-gradient(135deg, var(--blue), #7c3aed);
        color: white; font-weight: 700; font-size: 1rem;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0; overflow: hidden;
    }
    .sb-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .sb-user-name { color: white; font-weight: 600; font-size: .85rem; line-height: 1.2; }
    .sb-user-role { color: #64748b; font-size: .65rem; text-transform: uppercase; letter-spacing: .5px; }

    .sb-profile-edit {
        margin-left: auto; color: #64748b; font-size: 1rem;
        cursor: pointer; transition: color .2s; border:none; background:none;
    }
    .sb-profile-edit:hover { color: var(--blue); }

    /* Nav section label */
    .sb-label {
        font-size: .6rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 1px;
        color: #334155; margin: 1.25rem 1.3rem .4rem;
    }

    /* Nav links */
    .sb-link {
        display: flex; align-items: center; gap: .8rem;
        padding: .65rem 1.1rem; margin: 1px .7rem;
        border-radius: 10px; color: #64748b;
        text-decoration: none; font-size: .875rem; font-weight: 500;
        transition: all var(--tr); position: relative;
    }
    .sb-link:hover { background: rgba(255,255,255,.06); color: #94a3b8; }
    .sb-link.active { background: var(--blue); color: white; box-shadow: 0 4px 14px rgba(37,99,235,.4); }
    .sb-link i { font-size: 1rem; flex-shrink: 0; width: 20px; text-align: center; }

    /* Unread badge on messages link */
    .msg-dot {
        margin-left: auto; background: var(--rose);
        color: white; font-size: .6rem; font-weight: 700;
        border-radius: 8px; padding: 1px 6px;
        display: none; min-width: 18px; text-align: center;
    }
    .msg-dot.show { display: inline-block; }

    /* Sidebar footer */
    .sb-footer {
        margin-top: auto;
        border-top: 1px solid rgba(255,255,255,.06);
        padding: 1rem;
    }
    .sb-logout {
        display: flex; align-items: center; gap: .75rem;
        padding: .65rem 1rem; border-radius: 10px;
        color: #ef4444; text-decoration: none; font-size: .875rem; font-weight: 600;
        background: rgba(239,68,68,.08); transition: background var(--tr);
    }
    .sb-logout:hover { background: rgba(239,68,68,.15); color: #ef4444; }

    /* ════════════════════════════════════════════════════════
       MAIN LAYOUT
    ════════════════════════════════════════════════════════ */
    .main-wrap {
        margin-left: var(--side-w);
        flex: 1; display: flex; flex-direction: column;
        min-height: 100vh;
        transition: margin-left var(--tr);
    }

    /* ── Top bar ──────────────────────────────────────────── */
    .topbar {
        height: var(--top-h);
        background: var(--bg-card);
        border-bottom: 1px solid var(--border-clr);
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 1.75rem;
        position: sticky; top: 0; z-index: 100;
        box-shadow: 0 2px 12px rgba(0,0,0,.04);
        transition: background .3s, border-color .3s;
    }
    .topbar-left { display: flex; align-items: center; gap: 1rem; }
    .menu-toggle {
        display: none; width: 40px; height: 40px; border-radius: 10px;
        background: var(--blue-l); color: var(--blue);
        border: none; align-items: center; justify-content: center;
        font-size: 1.25rem; cursor: pointer;
    }
    @media (max-width: 992px) { .menu-toggle { display: flex; } }

    .topbar-left h1 { font-size: 1.05rem; font-weight: 700; color: var(--txt-main); margin: 0; }
    .topbar-left p  { font-size: .72rem; color: var(--txt-muted); margin: 0; }
    .topbar-right { display: flex; align-items: center; gap: .9rem; }

    .tb-theme-toggle {
        width: 40px; height: 40px; border-radius: 10px;
        background: var(--bg-page); border: 1px solid var(--border-clr);
        display: flex; align-items: center; justify-content: center;
        cursor: pointer; color: var(--txt-main); transition: all .2s;
    }
    .tb-theme-toggle:hover { background: var(--blue-l); color: var(--blue); }

    .tb-school {
        display: flex; align-items: center; gap: .6rem;
        background: var(--bg-page); border: 1px solid var(--border-clr);
        border-radius: 10px; padding: .4rem .8rem;
    }
    @media (max-width: 576px) { .tb-school { display: none; } }
    .tb-school img { width: 28px; height: 28px; object-fit: contain; }
    .tb-school-name { font-size: .75rem; font-weight: 600; color: var(--txt-main); max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tb-school-sub  { font-size: .62rem; color: var(--txt-muted); }

    .tb-date {
        background: var(--blue-l); color: var(--blue);
        font-size: .72rem; font-weight: 600;
        padding: .4rem .9rem; border-radius: 8px;
    }

    /* ── Page content ─────────────────────────────────────── */
    .page-content { flex: 1; padding: 1.75rem; }
    @media (max-width: 576px) { .page-content { padding: 1rem; } }

    /* ── Stat cards ───────────────────────────────────────── */
    .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.1rem; margin-bottom: 1.75rem; }
    @media (max-width: 1200px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 576px) { .stats-row { grid-template-columns: 1fr; } }
    
    .stat-card {
        background: white; border-radius: var(--radius);
        padding: 1.25rem 1.35rem; border: 1px solid #e5eaf5;
        box-shadow: 0 2px 12px rgba(0,0,0,.04);
        transition: transform var(--tr), box-shadow var(--tr);
    }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 24px rgba(0,0,0,.08); }
    .stat-icon {
        width: 44px; height: 44px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem; margin-bottom: .85rem;
    }
    .stat-val  { font-size: 1.8rem; font-weight: 800; color: var(--navy); line-height: 1; margin-bottom: .25rem; }
    .stat-lbl  { font-size: .75rem; color: #64748b; font-weight: 500; }

    /* ════════════════════════════════════════════════════════
       ACTIVE CLASS PANEL
    ════════════════════════════════════════════════════════ */
    .active-session-panel {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
        border-radius: var(--radius);
        padding: 1.5rem;
        color: white;
        margin-bottom: 1.75rem;
        position: relative;
        overflow: hidden;
    }
    .active-session-panel::before {
        content: '';
        position: absolute; top: -40px; right: -40px;
        width: 200px; height: 200px;
        background: rgba(37,99,235,.2);
        border-radius: 50%;
    }
    .session-badge {
        display: inline-flex; align-items: center; gap: .4rem;
        background: rgba(16,185,129,.2); border: 1px solid rgba(16,185,129,.4);
        color: #6ee7b7; font-size: .72rem; font-weight: 700;
        padding: .3rem .75rem; border-radius: 2rem; margin-bottom: .75rem;
    }
    .session-badge .pulse-dot {
        width: 7px; height: 7px; background: #10b981;
        border-radius: 50%; animation: pulse 1.5s infinite;
    }
    @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.3} }

    .session-title { font-size: 1.3rem; font-weight: 800; margin-bottom: .2rem; }
    .session-sub   { color: rgba(255,255,255,.6); font-size: .8rem; margin-bottom: 1.2rem; }

    .session-stat-row { display: flex; gap: 1.5rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
    .session-stat {
        background: rgba(255,255,255,.08);
        border: 1px solid rgba(255,255,255,.1);
        border-radius: 10px; padding: .75rem 1.1rem; text-align: center;
        flex: 1; min-width: 80px;
    }
    .session-stat-num { font-size: 1.6rem; font-weight: 800; }
    .session-stat-lbl { font-size: .65rem; color: rgba(255,255,255,.5); text-transform: uppercase; letter-spacing: .5px; }

    /* Scanner box */
    .scanner-box {
        background: rgba(255,255,255,.06);
        border: 2px dashed rgba(255,255,255,.2);
        border-radius: 12px; padding: 1.25rem;
        text-align: center;
    }
    .scanner-box i { font-size: 2rem; color: rgba(255,255,255,.4); margin-bottom: .5rem; display: block; }
    .scanner-box p { color: rgba(255,255,255,.5); font-size: .8rem; margin-bottom: .75rem; }
    #stuReg {
        background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2);
        border-radius: 10px; color: white;
        padding: .7rem 1.25rem; font-size: .9rem;
        text-align: center; width: 100%; max-width: 360px;
        font-family: 'Inter', monospace; letter-spacing: 1px;
        transition: border var(--tr); outline: none;
    }
    #stuReg::placeholder { color: rgba(255,255,255,.3); }
    #stuReg:focus { border-color: rgba(37,99,235,.8); background: rgba(255,255,255,.14); }

    .end-btn {
        display: inline-flex; align-items: center; gap: .5rem;
        background: rgba(239,68,68,.15); border: 1px solid rgba(239,68,68,.3);
        color: #fca5a5; font-size: .83rem; font-weight: 600;
        padding: .55rem 1.25rem; border-radius: 10px;
        cursor: pointer; transition: background var(--tr);
    }
    .end-btn:hover { background: rgba(239,68,68,.25); }

    /* ════════════════════════════════════════════════════════
       MY CLASSES GRID
    ════════════════════════════════════════════════════════ */
    .section-hd {
        display: flex; align-items: center; justify-content: space-between;
        margin-bottom: 1rem;
    }
    .section-hd h2 {
        font-size: 1rem; font-weight: 700; color: var(--navy);
        display: flex; align-items: center; gap: .5rem;
    }
    .section-hd h2 i { color: var(--blue); }

    .classes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1.75rem; }

    .class-card {
        background: white; border-radius: var(--radius);
        border: 1px solid #e5eaf5;
        padding: 1.25rem;
        box-shadow: 0 2px 12px rgba(0,0,0,.04);
        transition: all var(--tr);
        position: relative; overflow: hidden;
    }
    .class-card::before {
        content: ''; position: absolute; top: 0; left: 0;
        width: 4px; height: 100%;
        background: linear-gradient(to bottom, var(--blue), #7c3aed);
        border-radius: 4px 0 0 4px;
    }
    .class-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(37,99,235,.12); }

    .class-subject { font-size: 1rem; font-weight: 700; color: var(--navy); margin-bottom: .2rem; }
    .class-name    { font-size: .78rem; color: #64748b; margin-bottom: .2rem; }
    .class-code    { display: inline-block; background: var(--blue-l); color: var(--blue); font-size: .65rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; margin-bottom: .9rem; }

    .start-btn {
        display: flex; align-items: center; justify-content: center; gap: .4rem;
        width: 100%; padding: .55rem;
        background: var(--blue); color: white; border: none;
        border-radius: 9px; font-size: .8rem; font-weight: 600;
        cursor: pointer; transition: background var(--tr), transform var(--tr);
    }
    .start-btn:hover { background: var(--blue-d); transform: scale(1.01); }

    /* ════════════════════════════════════════════════════════
       BOTTOM TWO-COLUMN
    ════════════════════════════════════════════════════════ */
    .bottom-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
    @media (max-width: 1100px) { .bottom-cols { grid-template-columns: 1fr; } }

    .panel {
        background: white; border-radius: var(--radius);
        border: 1px solid #e5eaf5;
        box-shadow: 0 2px 12px rgba(0,0,0,.04);
        overflow: hidden;
    }
    .panel-hd {
        padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9;
        display: flex; align-items: center; justify-content: space-between;
    }
    .panel-hd h3 { font-size: .9rem; font-weight: 700; color: var(--navy); display: flex; align-items: center; gap: .5rem; margin: 0; }
    .panel-hd h3 i { color: var(--blue); }
    .panel-body { padding: 1rem 1.25rem; }

    /* Session history rows */
    .history-item {
        display: flex; align-items: flex-start; gap: .75rem;
        padding: .6rem 0; border-bottom: 1px solid #f8fafc;
    }
    .history-item:last-child { border-bottom: none; }
    .history-dot {
        width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; margin-top: 5px;
    }
    .history-info { flex: 1; min-width: 0; }
    .history-title { font-size: .82rem; font-weight: 600; color: var(--navy); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .history-sub   { font-size: .72rem; color: #64748b; margin-top: 1px; }
    .history-meta  { font-size: .68rem; color: #94a3b8; text-align: right; flex-shrink: 0; }

    .empty-state { padding: 2rem; text-align: center; color: #94a3b8; font-size: .82rem; }
    .empty-state i { font-size: 2rem; display: block; margin-bottom: .5rem; opacity: .3; }

    /* Dark Mode overrides */
    [data-theme="dark"] .panel { background: var(--navy2); border-color: var(--border-clr); }
    [data-theme="dark"] .stat-card { background: var(--navy2); border-color: var(--border-clr); }
    [data-theme="dark"] .class-card { background: var(--navy2); border-color: var(--border-clr); }
    [data-theme="dark"] .topbar { background: var(--navy2); border-color: var(--border-clr); }
    [data-theme="dark"] .modal-content { background: var(--navy2); color: white; border: 1px solid var(--border-clr); }
    [data-theme="dark"] .bg-light { background: rgba(255,255,255,.03) !important; }
    [data-theme="dark"] input, [data-theme="dark"] select, [data-theme="dark"] textarea { 
        background: rgba(255,255,255,.05); border-color: rgba(255,255,255,.1); color: white; 
    }

    /* ── SCANNER ENHANCEMENTS ───────────────────────────── */
    .scan-feedback-overlay {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        z-index: 100; pointer-events: none;
        opacity: 0; transform: scale(0.5);
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .scan-feedback-overlay.active { opacity: 1; transform: scale(1); }
    
    .feedback-icon {
        width: 100px; height: 100px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 4rem; color: white;
        box-shadow: 0 0 30px rgba(0,0,0,0.3);
    }
    .feedback-icon.success { background: #10b981; }
    .feedback-icon.error   { background: #ef4444; }

    @keyframes scan {
        0% { top: 0; }
        100% { top: 100%; }
    }
    
    #reader-modal video { border-radius: 1.5rem; object-fit: cover !important; }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ════════════════════ SIDEBAR ════════════════════════════ -->
<aside class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sb-brand">
        <div class="sb-logo">
            <img src="favicon.png" alt="RollCall Logo">
        </div>
        <div>
            <div class="sb-title">RollCall</div>
            <div class="sb-sub">Faculty Portal</div>
        </div>
    </div>

    <!-- Profile card -->
    <div class="sb-profile">
        <div class="sb-avatar">
            <?php if($current_user['photo_path']): ?>
                <img src="<?= htmlspecialchars($current_user['photo_path']) ?>" alt="">
            <?php else: ?>
                <?= strtoupper(substr($current_user['first_name'],0,1)) ?>
            <?php endif; ?>
        </div>
        <div style="min-width:0;">
            <div class="sb-user-name"><?= htmlspecialchars($current_user['first_name'].' '.$current_user['last_name']) ?></div>
            <div class="sb-user-role">Faculty Member</div>
            <?php if($current_user['registration_number']): ?>
                <div class="staff-id-chip mt-1">
                    <i class="bi bi-person-badge" style="color:var(--blue);"></i>
                    <?= htmlspecialchars($current_user['registration_number']) ?>
                </div>
            <?php endif; ?>
        </div>
        <button class="sb-profile-edit" data-bs-toggle="modal" data-bs-target="#profileEditModal" title="Edit Profile">
            <i class="bi bi-pencil-square"></i>
        </button>
    </div>

    <!-- Navigation -->
    <div class="sb-label">Main Menu</div>
    <a class="sb-link active" href="teacher_dashboard.php">
        <i class="bi bi-grid-fill"></i> Dashboard
    </a>
    <a class="sb-link" href="#" data-bs-toggle="modal" data-bs-target="#startPeriodModal">
        <i class="bi bi-play-circle-fill"></i> Start Period
    </a>
    <a class="sb-link <?= $active_period ? '' : 'opacity-50' ?>" href="#" <?= $active_period ? 'data-bs-toggle="modal" data-bs-target="#attendanceScannerModal"' : 'onclick="alert(\'Start a classroom session first to take attendance.\'); return false;"' ?>>
        <i class="bi bi-qr-code-scan"></i> Take Attendance
    </a>
    <a class="sb-link" href="#" data-bs-toggle="modal" data-bs-target="#studentsViewModal">
        <i class="bi bi-people-fill"></i> See Students
    </a>
    <a class="sb-link" href="messages.php" id="teacher-msg-link">
        <i class="bi bi-chat-dots-fill"></i> Messages
        <span class="msg-dot" id="teacher-msg-badge"></span>
    </a>

    <!-- Logout -->
    <div class="sb-footer">
        <a href="auth.php?action=logout" class="sb-logout">
            <i class="bi bi-box-arrow-left"></i> Sign Out
        </a>
    </div>
</aside>

<!-- ════════════════════ MAIN WRAP ══════════════════════════ -->
<div class="main-wrap">

    <!-- Top Bar -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle"><i class="bi bi-list"></i></button>
            <div class="d-none d-sm-block">
                <h1>Welcome back, <?= htmlspecialchars($current_user['first_name']) ?>!</h1>
                <p><?= date('l, F j, Y') ?></p>
            </div>
        </div>
        <div class="topbar-right">
            <!-- Google Translate Module -->
            <script type="text/javascript">
                function googleTranslateElementInit() {
                    new google.translate.TranslateElement({
                        pageLanguage: 'en',
                        includedLanguages: 'en,fr',
                        layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
                        autoDisplay: false
                    }, 'google_translate_element');
                }
            </script>
            <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
            <div class="tb-theme-toggle" id="themeToggle" title="Toggle Light/Dark Mode">
                <i class="bi bi-sun-fill" id="themeIcon"></i>
            </div>
            <a href="messages.php" style="position:relative;text-decoration:none;display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:10px;background:var(--bg-page);border:1px solid var(--border-clr);color:var(--txt-main);font-size:1.1rem;transition:all var(--tr);">
                <i class="bi bi-chat-dots-fill"></i>
                <span id="topbar-msg-badge" style="display:none;position:absolute;top:-4px;right:-4px;background:#ef4444;color:white;font-size:.55rem;font-weight:700;border-radius:8px;padding:1px 5px;border:2px solid var(--bg-page);min-width:16px;text-align:center;"></span>
            </a>
        </div>
    </div>

    <!-- Page Content -->
    <div class="page-content">

        <!-- Alerts -->
        <?php if($dash_success): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" style="border-radius: var(--radius);">
            <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($dash_success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <?php endif; ?>
        <?php if($dash_error): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" style="border-radius: var(--radius);">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($dash_error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <?php endif; ?>

        <!-- ── Stats Row ────────────────────────────── -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(37,99,235,.1);color:var(--blue);"><i class="bi bi-journal-bookmark-fill"></i></div>
                <div class="stat-val"><?= $total_assignments ?></div>
                <div class="stat-lbl">Assigned Subjects</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-people-fill"></i></div>
                <div class="stat-val"><?= $total_students ?></div>
                <div class="stat-lbl">Students Under Me</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(245,158,11,.1);color:#f59e0b;"><i class="bi bi-calendar-check-fill"></i></div>
                <div class="stat-val"><?= $today_periods ?></div>
                <div class="stat-lbl">Sessions Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(139,92,246,.1);color:#8b5cf6;"><i class="bi bi-person-check-fill"></i></div>
                <div class="stat-val"><?= $present_today ?></div>
                <div class="stat-lbl">Present Today</div>
            </div>
        </div>

        <!-- ── Active Session Panel ─────────────────── -->
        <?php if($active_period): ?>
        <div class="active-session-panel" id="activeSession">
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
                <div style="position:relative;z-index:1;">
                    <div class="session-badge"><div class="pulse-dot"></div>LIVE SESSION</div>
                    <div class="session-title"><?= htmlspecialchars($active_period['subject_name']) ?></div>
                    <div class="session-sub">
                        <i class="bi bi-houses-fill me-1"></i><?= htmlspecialchars($active_period['class_name']) ?>
                        &nbsp;·&nbsp;
                        <i class="bi bi-clock-fill me-1"></i><?= date('H:i', strtotime($active_period['start_time'])) ?> - <?= date('H:i', strtotime($active_period['end_time'])) ?>
                    </div>

                    <?php
                    $scanned  = $conn->query("SELECT COUNT(*) FROM attendance WHERE period_id = {$active_period['id']} AND status = 'present'")->fetch_row()[0];
                    $total_cl = $conn->query("SELECT COUNT(*) FROM students WHERE class_id = {$active_period['class_id']}")->fetch_row()[0];
                    $absent_n = max(0, $total_cl - $scanned);
                    ?>
                    <div class="session-stat-row">
                        <div class="session-stat">
                            <div class="session-stat-num" style="color:#6ee7b7;"><?= $scanned ?></div>
                            <div class="session-stat-lbl">Present</div>
                        </div>
                        <div class="session-stat">
                            <div class="session-stat-num" style="color:#fca5a5;"><?= $absent_n ?></div>
                            <div class="session-stat-lbl">Absent</div>
                        </div>
                        <div class="session-stat">
                            <div class="session-stat-num" style="color:rgba(255,255,255,.7);"><?= $total_cl ?></div>
                            <div class="session-stat-lbl">Total</div>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2" style="position:relative;z-index:1;">
                    <button type="button" class="btn btn-sm btn-light px-3 py-2" data-bs-toggle="modal" data-bs-target="#attendanceScannerModal" style="border-radius:10px;font-weight:600;"><i class="bi bi-qr-code-scan text-primary me-1"></i> Start Scanning</button>
                    <button type="button" class="end-btn" onclick="showStopScanModal()" style="background:var(--blue);border-color:var(--blue);color:white;padding:.4rem 1rem;font-weight:600;">
                        <i class="bi bi-stop-circle-fill"></i> Stop & End Session
                    </button>
                </div>
            </div>
            <div class="mt-3" id="scannedStudentsList">
                <div class="d-flex flex-wrap gap-2" id="scannedListContainer"></div>
            </div>
        </div>
        <?php else: ?>
        <div id="classesSection">
            <div class="section-hd">
                <h2><i class="bi bi-grid-fill"></i> My Assigned Classes</h2>
                <button class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#startPeriodModal"><i class="bi bi-plus-circle me-1"></i> Start New Session</button>
            </div>
            <div class="classes-grid">
                <?php if($assignments->num_rows > 0):
                    while($a = $assignments->fetch_assoc()): ?>
                <div class="class-card">
                    <div class="class-subject"><?= htmlspecialchars($a['subject_name']) ?></div>
                    <div class="class-name"><i class="bi bi-houses" style="color:var(--blue);"></i> <?= htmlspecialchars($a['class_name']) ?></div>
                    <div class="class-code"><?= htmlspecialchars($a['code']) ?></div>
                    <button type="button" class="start-btn" onclick="openStartModalWith('<?= $a['subject_id'] ?>-<?= $a['class_id'] ?>')">
                        <i class="bi bi-play-fill"></i> Select Session
                    </button>
                </div>
                <?php endwhile; else: ?>
                <div class="empty-state" style="grid-column:1/-1;">
                    <i class="bi bi-journal-x"></i> No classes assigned yet.
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Bottom Two Columns ───────────────────── -->
        <div class="bottom-cols">
            <div class="panel">
                <div class="panel-hd">
                    <h3><i class="bi bi-clock-history"></i> Recent Sessions History</h3>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead>
                                <tr class="text-muted small uppercase">
                                    <th>Session</th>
                                    <th>Interval</th>
                                    <th>Status</th>
                                    <th class="text-center">Att.</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($recent_sessions && $recent_sessions->num_rows > 0):
                                    while($rs = $recent_sessions->fetch_assoc()):
                                        $status_clr = ['active'=>'text-success','completed'=>'text-primary'][$rs['status']] ?? 'text-secondary';
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($rs['subject_name']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($rs['class_name']) ?> &middot; <?= date('d M', strtotime($rs['date'])) ?></div>
                                    </td>
                                    <td><?= date('H:i', strtotime($rs['start_time'])) ?> - <?= $rs['end_time'] ? date('H:i', strtotime($rs['end_time'])) : '--:--' ?></td>
                                    <td><span class="<?= $status_clr ?> fw-600 text-capitalize"><?= $rs['status'] ?></span></td>
                                    <td class="text-center">
                                        <span class="badge bg-success-subtle text-success"><?= $rs['present_count'] ?>P</span>
                                        <span class="badge bg-danger-subtle text-danger"><?= $rs['absent_count'] ?>A</span>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-danger border-0" onclick="confirmDelete(<?= $rs['id'] ?>)"><i class="bi bi-trash3"></i></button>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No session records found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-hd">
                    <h3><i class="bi bi-bell-fill"></i> Institutional Notifications</h3>
                </div>
                <div class="panel-body">
                    <?php if($notifications && $notifications->num_rows > 0):
                        while($n = $notifications->fetch_assoc()):
                            $t = $n['type'] ?? 'info';
                    ?>
                    <div class="notif-item">
                        <div class="notif-title fw-bold"><?= htmlspecialchars($n['title']) ?></div>
                        <div class="notif-msg small text-muted"><?= htmlspecialchars($n['message']) ?></div>
                        <div class="notif-time extra-small opacity-50"><?= date('M j, H:i', strtotime($n['created_at'])) ?></div>
                    </div>
                    <?php endwhile; else: ?>
                    <div class="empty-state"><i class="bi bi-bell-slash"></i> No notifications.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ════════════════════ MODALS ════════════════════════════ -->

<!-- Start Period Modal -->
<div class="modal fade" id="startPeriodModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:1.5rem;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Configure Class Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="modal-body p-4">
                <input type="hidden" name="action" value="start_period">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Subject & Classroom</label>
                    <select name="subject_class_id" id="subject_class_id" class="form-select" required style="border-radius:10px;">
                        <option value="">Choose an assigned asset...</option>
                        <?php 
                        $assignments->data_seek(0);
                        while($a = $assignments->fetch_assoc()): ?>
                        <option value="<?= $a['subject_id'] ?>-<?= $a['class_id'] ?>"><?= htmlspecialchars($a['subject_name'].' ('.$a['class_name'].')') ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Start Time</label>
                        <input type="time" name="start_time" class="form-control" value="<?= date('H:i') ?>" required style="border-radius:10px;">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Expected End</label>
                        <input type="time" name="end_time" class="form-control" value="<?= date('H:i', strtotime('+1 hour')) ?>" required style="border-radius:10px;">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3 mt-4 fw-bold" style="border-radius:12px;">Authorize & Start Session</button>
            </form>
        </div>
    </div>
</div>

<!-- Attendance Scanner Modal -->
<div class="modal fade" id="attendanceScannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:2rem; overflow:hidden;">
            <div class="modal-body text-center p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Identity Scanner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div id="scannerWrapperModal" style="max-width: 100%; border-radius: 1.5rem; overflow: hidden; position: relative; aspect-ratio:1; background:#000; margin-bottom:1rem;">
                    <div id="reader-modal" style="width: 100%; height: 100%;"></div>
                    
                    <!-- Feedback Overlay -->
                    <div id="scanFeedback" class="scan-feedback-overlay">
                        <div class="feedback-icon" id="feedbackIcon">
                            <i class="bi bi-check-lg" id="feedbackIconIco"></i>
                        </div>
                    </div>

                    <!-- Loading Overlay -->
                    <div id="scannerLoading" style="position:absolute; inset:0; background:rgba(0,0,0,0.8); display:flex; flex-direction:column; align-items:center; justify-content:center; z-index:20; color:white;">
                        <div class="spinner-border text-primary mb-3"></div>
                        <div class="small fw-600">Initializing Optical Hardware...</div>
                    </div>
                </div>

                <!-- Camera Selection -->
                <div id="camSelectWrapper" class="mb-3" style="display:none;">
                    <label class="extra-small text-muted fw-bold d-block mb-1">SELECT ACTIVE CAMERA</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-camera-video"></i></span>
                        <select id="cameraSelect" class="form-select form-select-sm border-0 bg-light fw-600" style="border-radius:0 10px 10px 0;"></select>
                    </div>
                </div>

                <div class="d-flex gap-2 mb-3">
                    <button id="toggleManualBtn" class="btn btn-light flex-grow-1 py-2 fw-600" style="border-radius:10px;"><i class="bi bi-keyboard me-1"></i> Manual Entry</button>
                    <button id="switchCamBtn" class="btn btn-light flex-grow-1 py-2 fw-600" style="border-radius:10px;"><i class="bi bi-camera-rotate me-1"></i> Quick Switch</button>
                </div>

                <!-- Manual Input Section (Hidden by Default) -->
                <div id="manualInputSection" class="animate__animated animate__fadeIn" style="display:none;">
                    <div class="input-group mb-3">
                        <input type="text" id="manualStuId" class="form-control" placeholder="Enter Student Registration ID" style="border-radius:10px 0 0 10px; border:1px solid var(--blue-l);">
                        <button id="submitManualId" class="btn btn-primary px-3" style="border-radius:0 10px 10px 0;">Record</button>
                    </div>
                </div>

                <div id="scanStatus" class="small fw-600 mb-2 text-white-50">Ready to scan...</div>
                <div id="deviceDetected" class="extra-small text-muted mt-2">Detecting device...</div>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Delete Modal -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1.5rem;">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3"><i class="bi bi-exclamation-octagon-fill" style="font-size: 3rem;"></i></div>
                <h5 class="fw-bold">Delete Session?</h5>
                <p class="small text-muted">This action will permanently erase all attendance records for this period.</p>
                <div class="d-grid gap-2 mt-4">
                    <button type="button" class="btn btn-danger py-2 fw-bold" id="executeDeleteBtn" style="border-radius: 10px;">Yes, Delete Permanently</button>
                    <button type="button" class="btn btn-light py-2 fw-bold" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stop Scan Modal -->
<div class="modal fade" id="stopScanModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:1.5rem;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-stop-circle-fill text-danger me-2"></i>Stop Scanning & Complete Attendance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="stopScanLoading" class="text-center py-4">
                    <div class="spinner-border text-primary mb-3"></div>
                    <p class="mb-0">Generating attendance report...</p>
                </div>
                <div id="stopScanContent" style="display:none;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-success-subtle rounded-3">
                                <div class="text-success fw-bold h5 mb-1"><i class="bi bi-check-circle-fill me-1"></i> Present</div>
                                <div class="h3 mb-0" id="presentCount">0</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-danger-subtle rounded-3">
                                <div class="text-danger fw-bold h5 mb-1"><i class="bi bi-x-circle-fill me-1"></i> Absent</div>
                                <div class="h3 mb-0" id="absentCount">0</div>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="fw-bold mb-2">Student List</h6>
                    <div class="table-responsive" style="max-height:300px;overflow-y:auto;">
                        <table class="table table-sm table-hover mb-0" id="studentListTable">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th width="10%">#</th>
                                    <th width="15%">Photo</th>
                                    <th width="45%">Name</th>
                                    <th width="30%">Status</th>
                                </tr>
                            </thead>
                            <tbody id="studentListBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="cancelStopBtn">
                    <i class="bi bi-x-lg me-1"></i> Close
                </button>
                <button type="button" class="btn btn-danger" id="endSessionBtn">
                    <i class="bi bi-stop-circle-fill me-1"></i> Stop & End Session
                </button>
                <button type="button" class="btn btn-primary" id="downloadPdfBtn" disabled>
                    <i class="bi bi-download me-1"></i> Download PDF
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ════════════════════ SCRIPTS ════════════════════════════ -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
$(document).ready(function () {
    // ── Sidebar Toggle ──────────────────────────────────────
    $('#menuToggle, #sidebarOverlay').on('click', function() {
        $('#sidebar, #sidebarOverlay').toggleClass('active');
    });

    // ── Theme Logic ────────────────────────────────────────
    let currentTheme = localStorage.getItem('theme') || 'light';
    const setTheme = (theme) => {
        $('body').attr('data-theme', theme);
        localStorage.setItem('theme', theme);
        $('#themeIcon').attr('class', theme === 'dark' ? 'bi bi-moon-fill' : 'bi bi-sun-fill');
    };
    setTheme(currentTheme);
    $('#themeToggle').on('click', () => {
        currentTheme = currentTheme === 'light' ? 'dark' : 'light';
        setTheme(currentTheme);
    });

    // ── Session Modal Helper ────────────────────────────────
    window.openStartModalWith = (val) => {
        $('#subject_class_id').val(val);
        $('#startPeriodModal').modal('show');
    };

    // ── Custom Deletion Logic ───────────────────────────────
    let sessionToDelete = null;
    window.confirmDelete = (pid) => {
        sessionToDelete = pid;
        $('#confirmDeleteModal').modal('show');
    };
    $('#executeDeleteBtn').on('click', function() {
        if(!sessionToDelete) return;
        $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        $.post('api/delete_session.php', { period_id: sessionToDelete }, function(res) {
            if(res.success) location.reload();
            else { alert(res.message); $('#confirmDeleteModal').modal('hide'); }
        }, 'json');
    });

    // ── Enhanced QR Scanner ────────────────────────────────
    let html5QrCode = null;
    let cameraList = [];
    let currentCameraIndex = 0;

    const getDeviceInfo = () => {
        const ua = navigator.userAgent;
        if (/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i.test(ua)) return "Tablet";
        if (/Mobile|Android|iP(hone|od)|IEMobile|BlackBerry|Kindle|Silk-Accelerated|(hpw|web)OS|Opera M(obi|ini)/.test(ua)) return "Mobile (Phone)";
        return "Laptop/Desktop";
    };

    const scannerModal = document.getElementById('attendanceScannerModal');
    
    // ── Scanner Initialization ──────────────────────────────
    scannerModal.addEventListener('shown.bs.modal', async function () {
        if (html5QrCode) return;
        
        $('#scannerLoading').show();
        const deviceType = getDeviceInfo();
        $('#deviceDetected').text("Scanning Environment: " + deviceType);
        
        html5QrCode = new Html5Qrcode("reader-modal");
        
        try {
            // Get available cameras
            cameraList = await Html5Qrcode.getCameras();
            if (cameraList && cameraList.length > 0) {
                $('#camSelectWrapper').show();
                const camSelect = $('#cameraSelect');
                camSelect.empty();
                cameraList.forEach((cam, index) => {
                    camSelect.append(`<option value="${cam.id}">${cam.label || 'Camera ' + (index+1)}</option>`);
                });
                
                // Auto-select back camera if possible
                let backCam = cameraList.find(c => c.label.toLowerCase().includes('back') || c.label.toLowerCase().includes('environment'));
                if (backCam) {
                    currentCameraIndex = cameraList.indexOf(backCam);
                    camSelect.val(backCam.id);
                }
                
                startAdaptiveScanner(cameraList[currentCameraIndex].id);
            } else {
                throw new Error("No optical hardware detected.");
            }
        } catch (err) {
            handleScannerError(err);
        }
    });

    async function startAdaptiveScanner(cameraId) {
        if (!html5QrCode) return;
        $('#scannerLoading').show();
        
        // Removed qrbox to allow full-frame scanning (much better for small QR codes)
        const baseConfig = { fps: 20, aspectRatio: 1.0 };
        
        // Strategy 1: Ideal High-Res
        const highRes = { width: { min: 640, ideal: 1280, max: 1920 }, height: { min: 480, ideal: 720, max: 1080 } };
        
        try {
            await html5QrCode.start(cameraId, { ...baseConfig, videoConstraints: highRes }, onScanSuccess);
            onScannerStarted();
        } catch (err) {
            console.warn("High-res failed, falling back to standard...", err);
            try {
                // Strategy 2: Standard Res
                await html5QrCode.start(cameraId, baseConfig, onScanSuccess);
                onScannerStarted();
            } catch (err2) {
                console.error("Scanner failed completely", err2);
                handleScannerError(err2);
            }
        }
    }

    function onScannerStarted() {
        $('#scannerLoading').hide();
        $('#scanStatus').html('<span class="text-white-50">Lens calibrated. Ready to scan.</span>');
    }

    function handleScannerError(err) {
        $('#scannerLoading').hide();
        let msg = "Camera access error.";
        if (err.name === 'NotAllowedError') msg = "Permissions denied. Please enable camera in settings.";
        if (err.name === 'NotFoundError') msg = "No camera found on this device.";
        if (typeof err === 'string') msg = err;
        
        $('#scanStatus').html(`<span class="text-danger fw-bold">${msg}</span>`);
    }

    function showFeedback(type) {
        const overlay = $('#scanFeedback');
        const icon    = $('#feedbackIcon');
        const icoIco  = $('#feedbackIconIco');
        
        if (type === 'success') {
            icon.attr('class', 'feedback-icon success');
            icoIco.attr('class', 'bi bi-check-lg');
        } else {
            icon.attr('class', 'feedback-icon error');
            icoIco.attr('class', 'bi bi-x-lg');
        }
        
        overlay.addClass('active');
        setTimeout(() => overlay.removeClass('active'), 1200);
    }

    function onScanSuccess(decodedText) {
        if(window.isScanning) return;
        window.isScanning = true;
        if ("vibrate" in navigator) navigator.vibrate(100);

        $('#scanStatus').html('<span class="text-primary"><span class="spinner-border spinner-border-sm me-2"></span>Authenticating...</span>');
        
        let reg = decodedText;
        try { const url = new URL(decodedText); reg = url.searchParams.get("id") || decodedText; } catch (e) {}
        
        processAttendance(reg);
    }

    function processAttendance(regNum) {
        $.post('api/record_attendance.php', { reg: regNum }, function(res) {
            if(res.success) {
                showFeedback('success');
                $('#scanStatus').html('<span class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i> ' + res.student_name + '</span>');
                addScannedStudent(res.student_name);
            } else {
                showFeedback('error');
                $('#scanStatus').html(`<span class="text-danger fw-bold">${res.message}</span>`);
            }
            
            setTimeout(() => { 
                window.isScanning = false; 
                $('#scanStatus').html('<span class="text-white-50">Ready to scan...</span>');
            }, 1500);
        }, 'json').fail(() => {
            showFeedback('error');
            window.isScanning = false;
            $('#scanStatus').html('<span class="text-danger fw-bold">Link Error. Check connection.</span>');
        });
    }

    // ── UI Controls ──────────────────────────────────────────
    $('#cameraSelect').on('change', function() {
        const newId = $(this).val();
        if (html5QrCode) {
            html5QrCode.stop().then(() => {
                html5QrCode = null;
                html5QrCode = new Html5Qrcode("reader-modal");
                startAdaptiveScanner(newId);
            });
        }
    });

    $('#switchCamBtn').on('click', function() {
        if (cameraList.length < 2 || !html5QrCode) return;
        currentCameraIndex = (currentCameraIndex + 1) % cameraList.length;
        const newId = cameraList[currentCameraIndex].id;
        $('#cameraSelect').val(newId).trigger('change');
    });

    $('#toggleManualBtn').on('click', function() {
        $('#manualInputSection').slideToggle();
        $(this).toggleClass('btn-primary').toggleClass('btn-light');
    });

    $('#submitManualId').on('click', function() {
        const regNum = $('#manualStuId').val().trim();
        if (!regNum) return;
        
        if (window.isScanning) return;
        window.isScanning = true;
        $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        
        processAttendance(regNum);
        
        setTimeout(() => {
            $('#manualStuId').val('');
            $(this).prop('disabled', false).text('Record');
        }, 1000);
    });

    scannerModal.addEventListener('hidden.bs.modal', function () {
        if (html5QrCode) {
            html5QrCode.stop().then(() => { html5QrCode = null; });
        }
    });

    function addScannedStudent(name) {
        const container = $('#scannedListContainer');
        const badge = $('<span class="badge bg-success py-2 px-3 fw-bold animate__animated animate__fadeIn" style="animation-duration: 0.3s;"><i class="bi bi-check-circle-fill me-1"></i>' + name + '</span>');
        container.append(badge);
        // Update count
        const presentCount = parseInt($('.session-stat-num').eq(0).text()) + 1;
        $('.session-stat-num').eq(0).text(presentCount);
        const absentCount = parseInt($('.session-stat-num').eq(1).text()) - 1;
        if(absentCount >= 0) $('.session-stat-num').eq(1).text(absentCount);
    }

    function loadScannedStudents() {
        const pid = <?= isset($active_period['id']) ? $active_period['id'] : 'null' ?>;
        if (!pid) return;
        $.get('api/get_scanned_students.php', { period_id: pid }, function(res) {
            if (res.success && res.students) {
                let html = '';
                res.students.forEach(function(st) {
                    html += '<span class="badge bg-success py-2 px-3 fw-bold"><i class="bi bi-check-circle-fill me-1"></i>' + st.first_name + ' ' + st.last_name + '</span>';
                });
                $('#scannedListContainer').html(html);
            }
        }, 'json');
    }

    // Poll for new scanned students every 3 seconds
    setInterval(loadScannedStudents, 3000);
    loadScannedStudents();

    // ── Live Messaging Status Polling ─────────────────────
    (function () {
        const sideBadge = document.getElementById('teacher-msg-badge');
        const topBadge  = document.getElementById('topbar-msg-badge');

        function pollStatus() {
            fetch('api/msg_status.php')
                .then(r => r.json())
                .then(data => {
                    const total = data.unread_total || 0;
                    const badges = [sideBadge, topBadge];
                    badges.forEach(b => {
                        if (!b) return;
                        b.textContent = total > 99 ? '99+' : total;
                        b.style.display = total > 0 ? 'inline-block' : 'none';
                    });
                })
                .catch(() => {});
        }
        pollStatus();
        setInterval(pollStatus, 15000);
    })();

    // ── Stop Scan & Generate Report ─────────────────────────
    let stopScanPeriodId = null;
    let reportPdfPath = null;

    window.showStopScanModal = function() {
        stopScanPeriodId = <?= isset($active_period['id']) ? $active_period['id'] : 'null' ?>;
        if (!stopScanPeriodId) {
            alert('No active session found');
            return;
        }

        // Stop scanner immediately
        if (html5QrCode) {
            html5QrCode.stop().then(() => {
                html5QrCode = null;
            }).catch(() => {});
        }
        $('#attendanceScannerModal').modal('hide');

        $('#stopScanModal').modal('show');
        $('#stopScanLoading').show();
        $('#stopScanContent').hide();
        $('#downloadPdfBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Generating...');
        $('#studentListBody').html('');

        $.post('api/end_period_fast.php', { period_id: stopScanPeriodId }, function(res) {
            if (res.success) {
                $('#presentCount').text(res.summary.present);
                $('#absentCount').text(res.summary.absent);
                $('#stopScanLoading').hide();
                $('#stopScanContent').show();
                
                $.post('api/end_period_students.php', { period_id: stopScanPeriodId }, function(stRes) {
                    if (stRes.success && stRes.students) {
                        let html = '';
                        let counter = 1;
                        stRes.students.forEach(function(st) {
                            const isPresent = st.status === 'present';
                            let photoHtml = '';
                            if (st.photo_path) {
                                photoHtml = '<img src="' + st.photo_path + '" style="width:35px;height:35px;border-radius:50%;object-fit:cover;">';
                            } else {
                                const initial = st.first_name ? st.first_name.charAt(0).toUpperCase() : '?';
                                photoHtml = '<div style="width:35px;height:35px;border-radius:50%;background:#e2e8f0;color:#64748b;font-weight:bold;display:flex;align-items:center;justify-content:center;font-size:14px;">' + initial + '</div>';
                            }
                            html += '<tr>' +
                                '<td>' + counter + '</td>' +
                                '<td>' + photoHtml + '</td>' +
                                '<td class="fw-semibold">' + st.first_name + ' ' + st.last_name + '</td>' +
                                '<td>' +
                                    (isPresent ? 
                                        '<span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Present</span>' : 
                                        '<span class="badge bg-danger"><i class="bi bi-x-circle-fill"></i> Absent</span>'
                                    ) +
                                '</td>' +
                                '</tr>';
                            counter++;
                        });
                        $('#studentListBody').html(html);
                        $('#downloadPdfBtn').prop('disabled', false).html('<i class="bi bi-download me-1"></i> Download PDF');
                    }
                }, 'json');
            } else {
                alert(res.message || 'Failed to load report');
                $('#stopScanModal').modal('hide');
            }
        }, 'json');
    };

    $('#downloadPdfBtn').on('click', function() {
        const btn = $(this);
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        
        window.open('api/print_attendance.php?period_id=' + stopScanPeriodId, '_blank');
        
        $.post('api/end_period.php', { period_id: stopScanPeriodId }, function() {
            $('#stopScanModal').modal('hide');
            setTimeout(() => location.reload(), 1500);
        });
    });

    $('#endSessionBtn').on('click', function() {
        if (!stopScanPeriodId) return;
        if (!confirm('Are you sure you want to stop the scanning session? This will mark all absent students.')) return;
        
        const btn = $(this);
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Ending...');
        
        // Stop the QR scanner if running
        if (html5QrCode) {
            html5QrCode.stop().then(() => {
                html5QrCode = null;
            }).catch(() => {});
        }
        $('#attendanceScannerModal').modal('hide');
        
        $.post('api/end_period.php', { period_id: stopScanPeriodId }, function() {
            $('#stopScanModal').modal('hide');
            setTimeout(() => location.reload(), 500);
        });
    });

    $('#cancelStopBtn').on('click', function() {
        stopScanPeriodId = null;
        reportPdfPath = null;
    });
});
</script>
</body>
</html>