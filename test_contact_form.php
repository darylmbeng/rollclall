<?php
/**
 * Test Contact Form Email Functionality
 * Visit: http://yoursite.com/test_contact_form.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Contact Form Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test { margin: 20px 0; padding: 15px; border: 1px solid #ccc; border-radius: 5px; }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .error { background: #f8d7da; border-color: #f5c6cb; }
        .info { background: #d1ecf1; border-color: #bee5eb; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <h2>🔍 Contact Form Diagnostics</h2>

    <?php
    // Test 1: PHP mail() function
    echo '<div class="test info">';
    echo '<h3>Test 1: PHP mail() Configuration</h3>';
    echo '<pre>';
    
    $ini_mail = ini_get('sendmail_path');
    echo "Sendmail path: " . ($ini_mail ?: 'Not configured (using local MTA)') . "\n";
    
    $ini_host = ini_get('SMTP');
    echo "SMTP host: " . ($ini_host ?: 'localhost (default)') . "\n";
    
    $ini_port = ini_get('smtp_port');
    echo "SMTP port: " . $ini_port . "\n";
    
    echo "\nmail() function: " . (function_exists('mail') ? 'AVAILABLE' : 'NOT AVAILABLE') . "\n";
    echo '</pre>';
    echo '</div>';

    // Test 2: Check file structure
    echo '<div class="test info">';
    echo '<h3>Test 2: File Structure</h3>';
    echo '<pre>';
    
    $files_to_check = [
        'send_contact_email.php',
        'landing.php',
        'vendor/autoload.php'
    ];
    
    foreach ($files_to_check as $file) {
        $exists = file_exists($file);
        echo $file . ": " . ($exists ? '✓ FOUND' : '✗ NOT FOUND') . "\n";
    }
    
    echo '</pre>';
    echo '</div>';

    // Test 3: Test email sending
    echo '<div class="test">';
    echo '<h3>Test 3: Send Test Email</h3>';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test'])) {
        echo '<pre>';
        
        // Simulate form submission by calling send_contact_email.php as if it were POST
        $_POST['institution_name'] = 'Test Institution';
        $_POST['email_address'] = 'test@example.com';
        $_POST['message'] = 'This is a test message from the contact form diagnostics. This message should be at least 10 characters long.';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        
        // Capture output from send_contact_email
        ob_start();
        include 'send_contact_email.php';
        $output = ob_get_clean();
        
        echo "Response from send_contact_email.php:\n";
        echo $output;
        
        echo '</pre>';
    } else {
        echo '<form method="POST">';
        echo '<button type="submit" name="send_test" value="1" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Send Test Email</button>';
        echo '</form>';
        echo '<p><small>Clicking this will send a test email to dascorey2@gmail.com</small></p>';
    }
    
    echo '</div>';

    // Test 4: Manual form test
    echo '<div class="test info">';
    echo '<h3>Test 4: Test the Actual Contact Form</h3>';
    echo '<p><a href="landing.php#contact" style="padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;">Fill out contact form on landing page</a></p>';
    echo '<p><small>This will test the actual form with your real data</small></p>';
    echo '</div>';

    ?>
</body>
</html>

