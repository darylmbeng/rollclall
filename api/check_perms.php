<?php
$dirs = [
    '../uploads',
    '../uploads/super_admin_photos',
    '../uploads/photos'
];

foreach ($dirs as $dir) {
    if (is_dir($dir)) {
        echo "$dir exists. Permissions: " . substr(sprintf('%o', fileperms($dir)), -4) . "\n";
    } else {
        echo "$dir does not exist.\n";
    }
}

echo "\nPHP User: " . get_current_user() . "\n";
?>
