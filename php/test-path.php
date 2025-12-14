<?php
echo "<h1>File Path Test</h1>";
echo "<p>Current directory: " . __DIR__ . "</p>";
echo "<p>Request URL: " . $_SERVER['REQUEST_URI'] . "</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";

// Check if login.php exists
$possible_paths = [
    'login.php',
    'auth/login.php',
    '../auth/login.php',
    './auth/login.php'
];

echo "<h2>Checking login.php location:</h2>";
foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        echo "<p style='color: green;'>✓ Found at: $path</p>";
        echo "<p><a href='$path'>Go to Login</a></p>";
    } else {
        echo "<p style='color: red;'>✗ Not found at: $path</p>";
    }
}

// List files in current directory
echo "<h2>Files in current directory:</h2>";
$files = scandir(__DIR__);
echo "<ul>";
foreach ($files as $file) {
    if ($file != '.' && $file != '..') {
        $type = is_dir($file) ? '[DIR]' : '[FILE]';
        echo "<li>$type $file</li>";
    }
}
echo "</ul>";
?>