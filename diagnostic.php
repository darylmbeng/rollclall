<?php
/**
 * Login Diagnostic Script
 * Helps identify why login is not working
 */

echo "<h2>QR Attendance System - Login Diagnostic</h2>";
echo "<hr>";

// Test 1: Database Connection
echo "<h3>Test 1: Database Connection</h3>";
try {
    require_once 'config/database.php';
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    $db_name = $_ENV['DB_NAME'] ?? 'qr_attendance';
    echo "<p>Connected to database: <strong>" . htmlspecialchars($db_name) . "</strong></p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please check your .env file or config/database.php</p>";
    exit;
}

// Test 2: Check if users table exists
echo "<h3>Test 2: Check users table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✓ users table exists</p>";
} else {
    echo "<p style='color: red;'>✗ users table does not exist</p>";
    echo "<p>Please run setup.php to create the database tables</p>";
    exit;
}

// Test 3: Check if admin user exists
echo "<h3>Test 3: Check admin user</h3>";
$adminEmail = 'admin@school.cm';
$stmt = $conn->prepare("SELECT id, first_name, last_name, email, role FROM users WHERE email = ?");
if ($stmt) {
    $stmt->bind_param("s", $adminEmail);
    $stmt->execute();
} else {
    echo "<p style='color: red;'>✗ Failed to prepare statement for admin check.</p>";
}
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "<p style='color: green;'>✓ Admin user found</p>";
    echo "<ul>";
    echo "<li>ID: " . $user['id'] . "</li>";
    echo "<li>Name: " . $user['first_name'] . " " . $user['last_name'] . "</li>";
    echo "<li>Email: " . $user['email'] . "</li>";
    echo "<li>Role: " . $user['role'] . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ Admin user not found</p>";
    echo "<p>Expected email: admin@school.cm</p>";
    echo "<p>Please run setup.php to create the admin user</p>";
    exit;
}

// Test 4: Check password hash
echo "<h3>Test 4: Check password hash</h3>";
$stmt = $conn->prepare("SELECT password_hash FROM users WHERE email = ?");
if ($stmt) {
    $stmt->bind_param("s", $adminEmail);
    $stmt->execute();
} else {
    echo "<p style='color: red;'>✗ Failed to prepare statement for password check.</p>";
}
$result = $stmt->get_result();
$user = $result->fetch_assoc();

echo "<p>Password hash in database:</p>";
echo "<code style='background: #f0f0f0; padding: 10px; display: block;'>" . htmlspecialchars($user['password_hash']) . "</code>";

// Test 5: Verify password
echo "<h3>Test 5: Password Verification</h3>";
$testPassword = 'admin123';
if (password_verify($testPassword, $user['password_hash'])) {
    echo "<p style='color: green;'>✓ Password 'admin123' verified successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Password 'admin123' verification FAILED</p>";
    echo "<p>This means the password hash in the database doesn't match 'admin123'</p>";
    echo "<p><strong>Note:</strong> If you created your account via registration, use the password you set during registration.</p>";
}

// Test 6: List all users
echo "<h3>Test 6: All users in database</h3>";
$result = $conn->query("SELECT id, first_name, last_name, email, role FROM users");
if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No users found in database</p>";
}

// Test 7: PHP version and password functions
echo "<h3>Test 7: PHP Environment</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Password hashing algorithm available: " . (function_exists('password_hash') ? 'Yes' : 'No') . "</p>";

// Test 2FA Schema
echo "<h3>Test 8: 2FA Schema Check</h3>";
$columnsReq = ['two_factor_code', 'two_factor_expires_at', 'is_verified'];
$missing = [];
$resCols = $conn->query("DESCRIBE users");
$colsInDb = [];
while($c = $resCols->fetch_assoc()) $colsInDb[] = $c['Field'];

foreach($columnsReq as $cr) {
    if(!in_array($cr, $colsInDb)) $missing[] = $cr;
}

if(empty($missing)) {
    echo "<p style='color: green;'>✓ All 2FA columns are present in the `users` table.</p>";
} else {
    echo "<p style='color: red;'>✗ Missing 2FA columns: " . implode(', ', $missing) . "</p>";
    echo "<p>Please ensure your database migration includes these columns.</p>";
}

echo "<hr>";
echo "<h3>Summary</h3>";
echo "<p><strong>Recommended Steps:</strong></p>";
echo "<ol>";
echo "<li>Run <a href='setup.php'>setup.php</a> to create database tables (if not already done)</li>";
echo "<li>Go to <a href='register.php'>register.php</a> to create your admin account</li>";
echo "<li>Login with your credentials at <a href='login.php'>login.php</a></li>";
echo "</ol>";
echo "<p><a href='login.php'>Go to Login Page</a> | <a href='register.php'>Go to Registration</a></p>";

$conn->close();
?>
