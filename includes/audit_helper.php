<?php
function logAudit($conn, $userId, $action, $tableName = null, $recordId = null, $oldValue = null, $newValue = null) {
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, table_name, record_id, old_value, new_value, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississss", $userId, $action, $tableName, $recordId, $oldValue, $newValue, $ipAddress, $userAgent);
    $stmt->execute();
    $stmt->close();
}

function getAuditLogs($conn, $limit = 50, $userId = null) {
    $sql = "SELECT al.*, u.first_name, u.last_name 
            FROM audit_logs al 
            JOIN users u ON al.user_id = u.id ";
    
    if ($userId) {
        $sql .= "WHERE al.user_id = ? ";
    }
    
    $sql .= "ORDER BY al.created_at DESC LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    if ($userId) {
        $stmt->bind_param("ii", $userId, $limit);
    } else {
        $stmt->bind_param("i", $limit);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $logs = [];
    
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    
    $stmt->close();
    return $logs;
}
?>
