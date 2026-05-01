<?php
/**
 * Simple Login Test Script
 * Tests the login functionality directly without JavaScript
 */

echo "<h2>Login Test Script</h2>";
echo "<hr>";

// Test credentials
$email = 'admin@school.cm';
$password = 'admin123';

echo "<h3>Test Credentials:</h3>";
echo "<p>Email: <strong>$email</strong></p>";
echo "<p>Password: <strong>$password</strong></p>";
echo "<hr>";

// Load database connection
require_once 'config/database.php';

echo "<h3>Step 1: Check Database Connection</h3>";
if ($conn->connect_error) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✓ Database connection successful</p>";
}

echo "<h3>Step 2: Query User from Database</h3>";
$stmt = $conn->prepare("SELECT id, first_name, last_name, email, password_hash, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color: red;'>✗ User not found with email: $email</p>";
    echo "<p>Please run setup.php to create the admin user</p>";
    exit;
} else {
    echo "<p style='color: green;'>✓ User found</p>";
    $user = $result->fetch_assoc();
    echo "<ul>";
    echo "<li>ID: " . $user['id'] . "</li>";
    echo "<li>Name: " . $user['first_name'] . " " . $user['last_name'] . "</li>";
    echo "<li>Email: " . $user['email'] . "</li>";
    echo "<li>Role: " . $user['role'] . "</li>";
    echo "</ul>";
}

echo "<h3>Step 3: Verify Password</h3>";
if (password_verify($password, $user['password_hash'])) {
    echo "<p style='color: green;'>✓ Password verification successful!</p>";
    echo "<p><strong>Login would be successful!</strong></p>";
} else {
    echo "<p style='color: red;'>✗ Password verification failed</p>";
    echo "<p>The password '$password' does not match the hash in the database</p>";
    
    // Show what the hash looks like
    echo "<h4>Current hash in database:</h4>";
    echo "<code style='background: #f0f0f0; padding: 10px; display: block;'>" . htmlspecialchars($user['password_hash']) . "</code>";
    
    echo "<p><strong>Note:</strong> If you created your account via registration, use the password you set during registration.</p>";
    echo "<p>If you need to reset your password, you may need to delete the user and register again.</p>";
}

echo "<hr>";
echo "<h3>Step 4: Test API Endpoint</h3>";
echo "<p>Testing the actual API endpoint at <code>api/login.php</code>...</p>";

// Simulate a POST request to the API
$postData = http_build_query([
    'email' => $email,
    'password' => $password
]);

$options = [
    'http' => [
        'method' => 'POST',
        'header' => 'Content-type: application/x-www-form-urlencoded',
        'content' => $postData
    ]
];

$context = stream_context_create($options);
$result = @file_get_contents('http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/api/login.php', false, $context);

if ($result === false) {
    echo "<p style='color: red;'>✗ Failed to call API endpoint</p>";
    echo "<p>Error: " . error_get_last()['message'] . "</p>";
} else {
    echo "<p style='color: green;'>✓ API endpoint responded</p>";
    echo "<h4>API Response:</h4>";
    echo "<pre style='background: #f0f0f0; padding: 10px;'>" . htmlspecialchars($result) . "</pre>";
    
    $response = json_decode($result, true);
    if ($response && isset($response['success'])) {
        if ($response['success']) {
            echo "<p style='color: green;'><strong>API Login Successful!</strong></p>";
        } else {
            echo "<p style='color: red;'><strong>API Login Failed:</strong> " . ($response['message'] ?? 'Unknown error') . "</p>";
        }
    }
}

echo "<hr>";
echo "<h3>Summary</h3>";
echo "<p><strong>Recommended Steps:</strong></p>";
echo "<ol>";
echo "<li>Run <a href='setup.php'>setup.php</a> to create database tables (if not already done)</li>";
echo "<li>Go to <a href='register.php'>register.php</a> to create your admin account</li>";
echo "<li>Login with your credentials at <a href='login.php'>login.php</a></li>";
echo "</ol>";
echo "<p><a href='login.php'>Go to Login Page</a> | <a href='register.php'>Go to Registration</a> | <a href='diagnostic.php'>Run Full Diagnostic</a></p>";

$stmt->close();
$conn->close();
?>
