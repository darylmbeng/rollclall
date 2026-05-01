<?php
require_once 'config/database.php';
$php_now = date('Y-m-d H:i:s');
$res = $conn->query("SELECT NOW() as db_now");
$db_now = $res->fetch_assoc()['db_now'];
echo "PHP NOW: $php_now\n";
echo "DB NOW: $db_now\n";
?>
