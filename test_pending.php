<?php
require 'config/database.php';

echo "<h2>Database Status Check</h2>";

// Check pending admins
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='admin' AND status='pending'");
$row = $result->fetch_assoc();
echo "<p>Pending admins: <strong>" . $row['count'] . "</strong></p>";

// Check all admins
$result = $conn->query("SELECT id, first_name, last_name, email, status, school_id FROM users WHERE role='admin'");
echo "<h3>All Admins:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Status</th><th>School ID</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
    echo "<td>" . $row['email'] . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "<td>" . $row['school_id'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check schools
$result = $conn->query("SELECT id, name, education_type, status FROM schools");
echo "<h3>All Schools:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th><th>Type</th><th>Status</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['name'] . "</td>";
    echo "<td>" . $row['education_type'] . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>
