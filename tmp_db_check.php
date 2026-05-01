<?php
require_once 'config/database.php';
$res = $conn->query("DESCRIBE periods");
while($row = $res->fetch_assoc()) {
    print_r($row);
}
