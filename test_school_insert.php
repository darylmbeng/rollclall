<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting test...\n";

try {
    require_once 'config/database.php';
    echo "Database connected\n";
    
    $schoolName = 'Test School';
    $schoolMotto = 'Excellence';
    $eduType = 'Anglophone';
    $regionVal = 'Centre';
    $schoolAddress = '123 Test';
    $schoolPhone = '+237 600000000';
    $schoolEmail = 'school@test.com';
    $logoPath = null;
    
    $stmt = $conn->prepare("INSERT INTO schools (name, motto, education_type, region, address, phone, email, logo_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("ssssssss", $schoolName, $schoolMotto, $eduType, $regionVal, $schoolAddress, $schoolPhone, $schoolEmail, $logoPath);
    
    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }
    
    echo "School created with ID: " . $conn->insert_id . "\n";
    $stmt->close();
    
    echo "✅ Test passed!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
