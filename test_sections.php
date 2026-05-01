<?php
require_once 'config/database.php';

echo "<h2>Testing Section and Subject System</h2>";

// Check if subjects exist
$result = $conn->query("SELECT COUNT(*) as count FROM subjects");
$row = $result->fetch_assoc();
echo "<p>Total subjects in database: " . $row['count'] . "</p>";

// Show subjects by section type
echo "<h3>English Section Subjects:</h3>";
$result = $conn->query("SELECT name FROM subjects WHERE section_type = 'English' OR section_type = 'Both' ORDER BY name");
echo "<ul>";
while ($row = $result->fetch_assoc()) {
    echo "<li>" . $row['name'] . "</li>";
}
echo "</ul>";

echo "<h3>French Section Subjects:</h3>";
$result = $conn->query("SELECT name FROM subjects WHERE section_type = 'French' OR section_type = 'Both' ORDER BY name");
echo "<ul>";
while ($row = $result->fetch_assoc()) {
    echo "<li>" . $row['name'] . "</li>";
}
echo "</ul>";

// Check schools and their sections
echo "<h3>Schools and Sections:</h3>";
$result = $conn->query("SELECT s.id, s.name, s.education_type, s.status, 
                        (SELECT COUNT(*) FROM sections WHERE school_id = s.id) as section_count
                        FROM schools s");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>School ID</th><th>School Name</th><th>Education Type</th><th>Status</th><th>Sections</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['name'] . "</td>";
    echo "<td>" . $row['education_type'] . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "<td>" . $row['section_count'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Show all sections
echo "<h3>All Sections:</h3>";
$result = $conn->query("SELECT sec.*, s.name as school_name FROM sections sec 
                        JOIN schools s ON sec.school_id = s.id 
                        ORDER BY s.name, sec.type");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Section ID</th><th>Section Name</th><th>Type</th><th>School</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['name'] . "</td>";
    echo "<td>" . $row['type'] . "</td>";
    echo "<td>" . $row['school_name'] . "</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>
