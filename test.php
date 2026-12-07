<?php
/**
 * Quick PHP & Mail Configuration Diagnostic Script
 * Access on your PHP server: http://localhost:8000/test.php or https://yourdomain/test.php
 */

echo "<!DOCTYPE html>";
echo "<html lang='en'><head><meta charset='UTF-8'><title>PHP & Mail Diagnostic - Om Sai Trade Concern</title>";
echo "<style>body{font-family:Arial,sans-serif;padding:24px;background:#f8fafc;color:#1e293b;max-width:760px;margin:0 auto;}";
echo ".success{color:#15803d;font-weight:bold;}";
echo ".error{color:#b91c1c;font-weight:bold;}";
echo ".info{background:white;padding:18px 20px;margin:14px 0;border-radius:10px;border:1px solid #e2e8f0;}</style>";
echo "</head><body>";

echo "<h1>PHP &amp; Email Diagnostic</h1>";

// PHP Version & Server
echo "<div class='info'>";
echo "<h2>PHP Environment</h2>";
echo "<p><strong>PHP Version:</strong> " . htmlspecialchars(phpversion(), ENT_QUOTES, 'UTF-8') . "</p>";
echo "<p><strong>Server Software:</strong> " . htmlspecialchars(isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : 'Unknown', ENT_QUOTES, 'UTF-8') . "</p>";
echo "<p><strong>sendmail_path:</strong> " . htmlspecialchars((string)ini_get('sendmail_path') ?: '(not set)', ENT_QUOTES, 'UTF-8') . "</p>";
echo "<p><strong>SMTP / smtp_port:</strong> " . htmlspecialchars((string)ini_get('SMTP') . ':' . (string)ini_get('smtp_port'), ENT_QUOTES, 'UTF-8') . "</p>";
echo "</div>";

// Check mail function
echo "<div class='info'>";
echo "<h2>Email Function Check</h2>";
if (function_exists('mail')) {
    echo "<p class='success'>&#10003; PHP mail() function is AVAILABLE</p>";
    echo "<p>Note: Local development servers (without local SMTP/sendmail) cannot deliver external emails, whereas cPanel hosting delivers via Exim.</p>";
} else {
    echo "<p class='error'>&#10007; PHP mail() function is NOT available</p>";
}
echo "</div>";

// Check required project files
echo "<div class='info'>";
echo "<h2>Project File Check</h2>";
$requiredFiles = array('send.php', 'contact-us.html', 'enquiry.html', 'index.html');
foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<p class='success'>&#10003; " . htmlspecialchars($file, ENT_QUOTES, 'UTF-8') . " exists</p>";
    } else {
        echo "<p class='error'>&#10007; " . htmlspecialchars($file, ENT_QUOTES, 'UTF-8') . " not found</p>";
    }
}
echo "</div>";

echo "<div class='info'>";
echo "<h2>Quick Links</h2>";
echo "<ol>";
echo "<li><a href='index.html'>Homepage (index.html)</a></li>";
echo "<li><a href='contact-us.html'>Contact Us Form (contact-us.html)</a></li>";
echo "<li><a href='enquiry.html'>Enquiry Form (enquiry.html)</a></li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>
