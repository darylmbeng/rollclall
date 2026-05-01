<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'email' => 'testadmin' . time() . '@test.com',
    'password' => 'password123',
    'role' => 'admin',
    'school_name' => 'Test School',
    'education_type' => 'Anglophone',
    'region' => 'Centre',
    'school_motto' => 'Excellence in Education',
    'school_address' => '123 Test Street',
    'school_phone' => '+237 600000000',
    'school_email' => 'school@test.com'
];

ob_start();
include 'api/register.php';
$output = ob_get_clean();

echo "=== OUTPUT ===\n";
echo $output . "\n";

echo "\n=== PARSED ===\n";
$json = json_decode($output, true);
if ($json) {
    print_r($json);
    
    if ($json['success']) {
        echo "\n✅ Registration successful!\n";
        echo "Status: " . $json['status'] . "\n";
        echo "Message: " . $json['message'] . "\n";
    } else {
        echo "\n❌ Registration failed!\n";
        echo "Error: " . $json['message'] . "\n";
    }
} else {
    echo "❌ Failed to parse JSON\n";
    echo "JSON Error: " . json_last_error_msg() . "\n";
}
