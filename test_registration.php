<?php
// Test registration endpoint
$url = 'http://localhost/QRCODE_SYS/api/register.php';

$data = [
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

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);

$response = curl_exec($ch);
$header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$header = substr($response, 0, $header_size);
$body = substr($response, $header_size);

curl_close($ch);

echo "=== HEADERS ===\n";
echo $header . "\n";

echo "\n=== BODY ===\n";
echo $body . "\n";

echo "\n=== PARSED JSON ===\n";
$json = json_decode($body, true);
if ($json) {
    print_r($json);
} else {
    echo "Failed to parse JSON\n";
    echo "JSON Error: " . json_last_error_msg() . "\n";
}
