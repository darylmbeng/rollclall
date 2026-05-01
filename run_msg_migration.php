<?php
/**
 * run_msg_migration.php
 * ─────────────────────────────────────────────────────────────
 * One-click database migration for the messaging upgrade.
 * Visit this page ONCE in your browser, then delete it.
 *
 * URL: http://localhost/QRCODE_SYS/run_msg_migration.php
 */
session_start();
require_once 'config/database.php';

// Basic security: must be logged in as admin
if (!isset($_SESSION['user_id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    die('<b style="color:red">Access denied — you must be logged in as an admin.</b>');
}

$results = [];
$allOk   = true;

// ── Helper to run SQL and record result ─────────────────────
function runSQL(mysqli $conn, string $label, string $sql): array {
    try {
        $conn->query($sql);
        return ['ok' => true,  'label' => $label, 'msg' => 'Success'];
    } catch (mysqli_sql_exception $e) {
        // "Duplicate column" = already exists → treat as OK
        if (str_contains($e->getMessage(), 'Duplicate column')) {
            return ['ok' => true, 'label' => $label, 'msg' => 'Already exists (skipped)'];
        }
        return ['ok' => false, 'label' => $label, 'msg' => $e->getMessage()];
    }
}

// ── Migration Steps ─────────────────────────────────────────
$steps = [
    // 1. Add is_read column
    ['Add is_read column',
     "ALTER TABLE `messages` ADD COLUMN `is_read` TINYINT(1) NOT NULL DEFAULT 0"],

    // 2. Add msg_type column
    ['Add msg_type column',
     "ALTER TABLE `messages` ADD COLUMN `msg_type` ENUM('text','image','file','audio') NOT NULL DEFAULT 'text'"],

    // 3. Add file_path column
    ['Add file_path column',
     "ALTER TABLE `messages` ADD COLUMN `file_path` VARCHAR(500) DEFAULT NULL"],

    // 4. Add performance index (ignore if already exists)
    ['Add index idx_msg_receiver_read',
     "ALTER TABLE `messages` ADD INDEX `idx_msg_receiver_read` (`receiver_id`, `is_read`)"],
];

foreach ($steps as [$label, $sql]) {
    $r = runSQL($conn, $label, $sql);
    $results[] = $r;
    if (!$r['ok']) $allOk = false;
}

// ── Verify columns exist ────────────────────────────────────
$verify = $conn->query("
    SELECT COLUMN_NAME, COLUMN_TYPE
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
    ORDER BY ORDINAL_POSITION
");
$columns = [];
while ($row = $verify->fetch_assoc()) {
    $columns[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message Migration — RollCall</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f0f4ff; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: white; border-radius: 1.5rem; padding: 2.5rem; max-width: 600px; width: 90%; box-shadow: 0 8px 40px rgba(37,99,235,.12); }
        h1 { margin: 0 0 .3rem; font-size: 1.4rem; color: #1e3a8a; }
        p.sub { color: #64748b; font-size: .85rem; margin-bottom: 1.75rem; }
        .step { display: flex; align-items: center; gap: .75rem; padding: .65rem .9rem; border-radius: .75rem; margin-bottom: .5rem; font-size: .875rem; }
        .step.ok   { background: #f0fdf4; color: #15803d; }
        .step.fail { background: #fef2f2; color: #b91c1c; }
        .step .ico { font-size: 1.1rem; flex-shrink: 0; }
        .step .label { font-weight: 600; }
        .step .detail { font-size: .75rem; opacity: .75; margin-top: 2px; }
        .cols { margin-top: 1.5rem; }
        .cols h3 { font-size: .75rem; text-transform: uppercase; color: #94a3b8; letter-spacing: 1px; margin-bottom: .75rem; }
        table { width: 100%; border-collapse: collapse; font-size: .82rem; }
        th, td { text-align: left; padding: .45rem .75rem; border-bottom: 1px solid #f1f5f9; }
        th { color: #64748b; font-size: .72rem; text-transform: uppercase; letter-spacing: .5px; }
        td code { background: #f1f5f9; padding: 1px 6px; border-radius: 4px; font-size: .8rem; }
        .badge-ok  { background:#dcfce7;color:#16a34a;padding:2px 8px;border-radius:9px;font-size:.72rem;font-weight:700; }
        .badge-new { background:#dbeafe;color:#1e40af;padding:2px 8px;border-radius:9px;font-size:.72rem;font-weight:700; }
        .final { margin-top: 1.75rem; padding: 1rem 1.25rem; border-radius: .85rem; font-weight: 600; font-size: .9rem; }
        .final.ok   { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .final.fail { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .btns { margin-top: 1.5rem; display: flex; gap: .75rem; flex-wrap: wrap; }
        a.btn { display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; padding: .6rem 1.25rem; border-radius: 2rem; font-weight: 600; font-size: .83rem; }
        .btn-primary { background: #2563eb; color: white; }
        .btn-secondary { background: #f1f5f9; color: #1e293b; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary:hover { background: #e2e8f0; }
    </style>
</head>
<body>
<div class="card">
    <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem;">
        <div style="width:48px;height:48px;background:linear-gradient(135deg,#2563eb,#1e3a8a);border-radius:14px;display:flex;align-items:center;justify-content:center;color:white;font-size:1.4rem;">⚙️</div>
        <div>
            <h1>Messaging System Migration</h1>
            <p class="sub" style="margin:0;">Adding media & unread columns to messages table</p>
        </div>
    </div>

    <?php foreach ($results as $r): ?>
    <div class="step <?= $r['ok'] ? 'ok' : 'fail' ?>">
        <span class="ico"><?= $r['ok'] ? '✅' : '❌' ?></span>
        <div>
            <div class="label"><?= htmlspecialchars($r['label']) ?></div>
            <div class="detail"><?= htmlspecialchars($r['msg']) ?></div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="final <?= $allOk ? 'ok' : 'fail' ?>">
        <?= $allOk
            ? '✅ Migration complete! All columns are ready.'
            : '❌ Some steps failed. Check the details above.' ?>
    </div>

    <!-- Table structure verification -->
    <div class="cols">
        <h3>Current messages table columns</h3>
        <table>
            <tr><th>Column</th><th>Type</th><th>Status</th></tr>
            <?php
            $newCols = ['is_read', 'msg_type', 'file_path'];
            foreach ($columns as $col):
                $isNew = in_array($col['COLUMN_NAME'], $newCols);
            ?>
            <tr>
                <td><code><?= htmlspecialchars($col['COLUMN_NAME']) ?></code></td>
                <td><?= htmlspecialchars($col['COLUMN_TYPE']) ?></td>
                <td><?= $isNew ? '<span class="badge-new">NEW</span>' : '<span class="badge-ok">existing</span>' ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="btns">
        <a href="dashboard.php" class="btn btn-primary">🏠 Go to Admin Dashboard</a>
        <a href="messages.php" class="btn btn-secondary">💬 Open Messaging Hub</a>
    </div>

    <p style="margin-top:1.25rem;font-size:.73rem;color:#94a3b8;">
        ⚠️ You can safely delete <code>run_msg_migration.php</code> after this migration succeeds.
    </p>
</div>
</body>
</html>
